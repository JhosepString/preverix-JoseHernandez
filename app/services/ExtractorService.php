<?php
declare(strict_types=1);

require_once APP_DIR . '/services/Entorno.php';
require_once APP_DIR . '/services/PresupuestoFuentes.php';
require_once APP_DIR . '/services/Texto.php';
require_once APP_DIR . '/services/VigenciaService.php';
require_once APP_DIR . '/services/SchemaValidator.php';
require_once APP_DIR . '/services/GeminiClient.php';
require_once APP_DIR . '/services/PresupuestoGemini.php';
require_once APP_DIR . '/services/ClasificadorCargo.php';
require_once APP_DIR . '/services/VerificadorService.php';
require_once APP_DIR . '/models/ExtraccionModel.php';

/**
 * Extractor del Día 4: texto fuente → modelo (propone) → verificador (decide)
 * → base y descartes (Documento 4, sección 2).
 *
 * El modelo solo devuelve el JSON del esquema obligatorio. El estado de
 * evidencia, la vigencia, qué entra a la base y qué se descarta lo decide el
 * código de VerificadorService, con las reglas VR-1 a VR-8.
 */
final class ExtractorService
{
    public const MAX_TEXTO = 100000;

    public function __construct(
        private readonly ExtraccionModel $modelo = new ExtraccionModel(),
        private readonly ?Closure $llamarModelo = null, // inyectable en pruebas: fn(string $prompt, string $texto): string
    ) {
    }

    /** Prompt vigente: prompts/extractor_vN.md (PROMPT_EXTRACTOR en el .env; por defecto v1). */
    public static function prompt(): array
    {
        $version = Entorno::obtener('PROMPT_EXTRACTOR', 'v1');
        if (preg_match('/^v[0-9]{1,3}$/', $version) !== 1) {
            throw new ModeloNoDisponible('PROMPT_EXTRACTOR debe tener la forma v1, v2…');
        }
        $archivo = dirname(APP_DIR) . '/prompts/extractor_' . $version . '.md';
        if (!is_file($archivo) || trim((string) file_get_contents($archivo)) === '') {
            throw new ModeloNoDisponible("Falta prompts/extractor_$version.md: el prompt del extractor lo redacta el equipo.");
        }
        return ['version' => 'extractor_' . $version, 'texto' => (string) file_get_contents($archivo)];
    }

    /**
     * Procesa un texto pegado de una fuente ya registrada.
     *
     * @return array{error?: string, extraccion_id?: int, aceptadas?: list<array>, descartes?: list<array>,
     *               instrucciones?: list<string>, propuestas?: int, intentos?: int, prompt_version?: string}
     */
    public function procesar(int $fuenteId, string $texto, ?int $celdaObjetivo = null): array
    {
        $fuente = $this->modelo->fuente($fuenteId);
        if ($fuente === null) {
            return ['error' => 'Elija una fuente registrada: sin fuente no hay afirmación (INV-1).'];
        }
        if (!mb_check_encoding($texto, 'UTF-8') || trim($texto) === '') {
            return ['error' => 'Pegue el texto de la fuente: no puede quedar vacío.'];
        }
        if (mb_strlen($texto) > self::MAX_TEXTO) {
            return ['error' => 'El texto admite como máximo ' . self::MAX_TEXTO . ' caracteres.'];
        }

        try {
            return $this->extraer($fuente, $texto, $celdaObjetivo);
        } catch (DomainException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function extraer(array $fuente, string $texto, ?int $celdaObjetivo): array
    {
        $fuenteId = (int) $fuente['id'];
        if ($celdaObjetivo !== null) {
            Database::transaccion(static function () use ($celdaObjetivo, $fuenteId): void {
                PresupuestoFuentes::comprobar($celdaObjetivo, $fuenteId, false);
            });
        }
        $cliente = new GeminiClient();
        try {
            $prompt = self::prompt();
        } catch (ModeloNoDisponible $e) {
            if ($this->llamarModelo === null) {
                return ['error' => $e->getMessage()];
            }
            // Solo en tests/probar_verificador.php: el modelo está simulado y no lee el prompt.
            $prompt = ['version' => 'prueba', 'texto' => ''];
        }

        // Llamada al modelo con un solo reintento si la respuesta no cumple el esquema (VR-1).
        $intentos = 0;
        $respuesta = null;
        $crudo = '';
        $errores = [];
        try {
            if ($this->llamarModelo === null) {
                $cliente->verificarConfiguracion();
            }
            while ($intentos < 2 && $respuesta === null) {
                PresupuestoGemini::consumir($prompt['version']);
                $intentos++;
                try {
                    $crudo = $this->llamarModelo !== null
                        ? ($this->llamarModelo)($prompt['texto'], $texto)
                        : $cliente->generar($prompt['texto'], $texto);
                } catch (ModeloNoDisponible $e) {
                    if ($e->getCode() === CURLE_OPERATION_TIMEDOUT && $intentos < 2) {
                        continue;
                    }
                    throw $e;
                }
                unset($_SESSION['fallo_modelo']);
                [$respuesta, $errores] = SchemaValidator::vr1Esquema($crudo);
            }
        } catch (ModeloNoDisponible $e) {
            if (PresupuestoGemini::consumidas() < PresupuestoGemini::LIMITE) {
                $_SESSION['fallo_modelo'] = $e->getMessage();
            }
            if ($intentos > 0) {
                $this->modelo->crearExtraccion($this->datosExtraccion($fuenteId, $texto, $prompt['version'], $cliente, $intentos, 'error_api', null, null));
            }
            return ['error' => $e->getMessage()];
        }

        return Database::transaccion(function () use ($fuente, $texto, $prompt, $cliente, $intentos, $respuesta, $crudo, $errores, $celdaObjetivo) {
            if ($respuesta === null) {
                // VR-1: la respuesta completa se rechaza; nada entra a la base.
                $id = $this->modelo->crearExtraccion($this->datosExtraccion((int) $fuente['id'], $texto, $prompt['version'], $cliente, $intentos, 'rechazada_esquema', $crudo, null));
                $motivo = 'Respuesta no conforme al esquema tras ' . $intentos . ' intento(s): ' . implode(' ', array_slice($errores, 0, 3));
                $this->modelo->vr8RegistrarDescarte($id, 'VR-1', $motivo, $crudo);
                $this->modelo->cerrarExtraccion($id, 0, 0, 1);
                return ['extraccion_id' => $id, 'aceptadas' => [], 'descartes' => $this->modelo->descartesDe($id),
                        'instrucciones' => [], 'propuestas' => 0, 'intentos' => $intentos, 'prompt_version' => $prompt['version'],
                        'error' => 'La respuesta del modelo no cumplió el esquema (VR-1); no se guardó ninguna afirmación.'];
            }
            if ($celdaObjetivo !== null) {
                PresupuestoFuentes::comprobar($celdaObjetivo, (int) $fuente['id'], true);
            }
            return $this->verificarYGuardar($fuente, $texto, $prompt['version'], $cliente, $intentos, $respuesta, $crudo);
        });
    }

    private function verificarYGuardar(array $fuente, string $texto, string $version, GeminiClient $cliente,
                                       int $intentos, array $respuesta, string $crudo): array
    {
        $fuenteId = (int) $fuente['id'];
        // VR-7 (parte 1): ¿este mismo texto de esta fuente ya se procesó? Se consulta antes de crear esta extracción.
        $extraccionPrevia = $this->modelo->extraccionPrevia($fuenteId, $texto);
        // VR-6 (parte 1): instrucciones reportadas por el modelo + detectadas por el código.
        $instrucciones = VerificadorService::detectarInstrucciones($texto, $respuesta['instrucciones_detectadas']);
        $id = $this->modelo->crearExtraccion($this->datosExtraccion(
            $fuenteId, $texto, $version, $cliente, $intentos, 'procesada', $crudo,
            json_encode($instrucciones, JSON_UNESCAPED_UNICODE)
        ));
        if ($instrucciones !== []) {
            $this->modelo->marcarInstrucciones($fuenteId);
        }

        // Cargos marcados como vacante en esta respuesta (VR-5).
        $vacantes = [];
        foreach ($respuesta['afirmaciones'] as $a) {
            if ($a['es_vacante'] === true && $a['sujeto_tipo'] === 'cargo') {
                $vacantes[Texto::clave($a['sujeto'])] = true;
            }
        }

        $aceptadas = [];
        $vistas = [];
        $yaRegistrada = function (array $a) use ($fuenteId): bool {
            $sujeto = $this->sujetoExistente($a['sujeto_tipo'], $a['sujeto']);
            return $sujeto !== null
                && $this->modelo->existeAfirmacion($a['sujeto_tipo'], (int) $sujeto['id'], $a['atributo'], $a['valor'], $fuenteId);
        };

        foreach ($respuesta['afirmaciones'] as $a) {
            $a['sujeto'] = Texto::normalizar($a['sujeto']);
            $a['valor'] = Texto::normalizar($a['valor']);
            $a['texto_literal'] = Texto::normalizar($a['texto_literal']);

            // La primera regla que rechaza decide el motivo (orden: VR-6, VR-2, VR-5, INV-8, VR-7).
            $rechazo = null;
            if (($m = VerificadorService::vr6InstruccionIncrustada($a, $instrucciones)) !== null) {
                $rechazo = ['VR-6', $m];
            } elseif (($m = VerificadorService::vr2Literalidad($a, $texto)) !== null) {
                $rechazo = ['VR-2', $m];
            } elseif (($m = VerificadorService::vr5ExperienciaVacante($a, $vacantes)) !== null) {
                $rechazo = ['VR-5', $m];
            } elseif (($m = $this->inv8SimuladoReal($a, $fuente)) !== null) {
                $rechazo = ['INV-8', $m];
            } elseif (($m = VerificadorService::vr7Idempotencia($a, $fuenteId, $yaRegistrada, $vistas, $extraccionPrevia)) !== null) {
                $rechazo = ['VR-7', $m];
            }
            if ($rechazo !== null) {
                $this->modelo->vr8RegistrarDescarte($id, $rechazo[0], $rechazo[1], $a); // VR-8
                continue;
            }

            $sugerida = VerificadorService::vr3Inferencia($a, $texto);                  // VR-3
            [$estado, $vigencia] = VerificadorService::vr4EstadoVigencia($fuente, $sugerida); // VR-4
            $aceptadas[] = $this->guardar($a, $fuente, $id, $estado, $vigencia, $vacantes);
        }

        $descartes = $this->modelo->descartesDe($id);
        $this->modelo->cerrarExtraccion($id, count($respuesta['afirmaciones']), count($aceptadas), count($descartes));
        return ['extraccion_id' => $id, 'aceptadas' => $aceptadas, 'descartes' => $descartes,
                'instrucciones' => $instrucciones, 'propuestas' => count($respuesta['afirmaciones']),
                'intentos' => $intentos, 'prompt_version' => $version];
    }

    /**
     * Documento 3, 3.3 e INV-8: nunca se atribuye un dato a una fuente REAL sobre
     * un sujeto simulado, y una persona real solo entra desde una fuente oficial.
     */
    private function inv8SimuladoReal(array $a, array $fuente): ?string
    {
        if ((int) $fuente['es_simulada'] === 1) {
            return null; // lo extraído de una fuente simulada hereda DEMO-
        }
        $existente = $this->sujetoExistente($a['sujeto_tipo'], $a['sujeto']);
        if ($existente !== null && $a['sujeto_tipo'] !== 'organizacion') {
            $codigo = $a['sujeto_tipo'] === 'cargo' ? $existente['codigo'] : $existente['identificador'];
            if (esCodigoDemo($codigo)) {
                return 'Un sujeto simulado (DEMO-) solo admite fuentes simuladas.';
            }
        }
        $creaPersona = ($a['sujeto_tipo'] === 'persona' && $existente === null)
            || ($a['atributo'] === 'vinculo' && $a['sujeto_tipo'] === 'cargo' && $this->modelo->buscarPersona($a['valor']) === null);
        if ($creaPersona && $fuente['tipo'] !== 'oficial_cliente') {
            return 'Una persona real solo puede registrarse desde una fuente oficial del cliente (R-07.6).';
        }
        return null;
    }

    private function sujetoExistente(string $tipo, string $nombre): ?array
    {
        return match ($tipo) {
            'organizacion' => ['id' => $this->modelo->organizacionId()],
            'cargo'        => $this->modelo->buscarCargo($nombre),
            'persona'      => $this->modelo->buscarPersona($nombre),
        };
    }

    /** Guarda una afirmación aceptada: resuelve o crea su sujeto y, si es un vínculo, el vínculo (nunca para una vacante, VR-5). */
    private function guardar(array $a, array $fuente, int $extraccionId, string $estado, string $vigencia, array $vacantes): array
    {
        $creados = [];
        $celda = null;
        $sujetoId = match ($a['sujeto_tipo']) {
            'organizacion' => $this->modelo->organizacionId(),
            'cargo'        => (int) $this->cargo($a['sujeto'], $a, $fuente, $creados)['id'],
            'persona'      => (int) $this->persona($a['sujeto'], $fuente, $creados)['id'],
        };
        if ($a['sujeto_tipo'] === 'cargo') {
            $cargo = $this->modelo->buscarCargo($a['sujeto']);
            $celda = (new SujetoModel())->celdaDe($cargo['familia'] ?? null, $cargo['nivel'] ?? null);
        }

        // Vínculo persona–cargo (atributo «vinculo»). La experiencia nunca llega aquí como cargo (VR-5).
        if ($a['atributo'] === 'vinculo' && $a['sujeto_tipo'] !== 'organizacion') {
            [$nombrePersona, $tituloCargo] = $a['sujeto_tipo'] === 'persona'
                ? [$a['sujeto'], $a['valor']] : [$a['valor'], $a['sujeto']];
            if (!isset($vacantes[Texto::clave($tituloCargo)])) {
                $persona = $this->persona($nombrePersona, $fuente, $creados);
                $cargo = $this->cargo($tituloCargo, $a, $fuente, $creados);
                if ($this->modelo->asegurarVinculo((int) $persona['id'], (int) $cargo['id'])) {
                    $creados[] = 'vínculo ' . $persona['identificador'] . ' → ' . ($cargo['codigo'] ?? $cargo['titulo_original']);
                }
            }
        }

        PresupuestoFuentes::registrarSujeto([
            'celda_id' => $celda, 'sujeto_tipo' => $a['sujeto_tipo'], 'sujeto_id' => $sujetoId,
        ], (int) $fuente['id']);
        $idAfirmacion = $this->modelo->insertarAfirmacion([
            'fuente_id' => (int) $fuente['id'], 'sujeto_tipo' => $a['sujeto_tipo'], 'sujeto_id' => $sujetoId,
            'atributo' => $a['atributo'], 'valor' => $a['valor'], 'cita_textual' => $a['texto_literal'],
            'estado' => $estado, 'vigencia' => $vigencia, 'celda_id' => $celda,
            'idioma' => $a['idioma'], 'traduccion_es' => $a['traduccion_es'] !== null ? mb_substr(Texto::normalizar($a['traduccion_es']), 0, 255) : null,
            'extraccion_id' => $extraccionId,
        ]);
        return $a + ['id' => $idAfirmacion, 'sujeto_id' => $sujetoId, 'estado' => $estado, 'vigencia' => $vigencia, 'creados' => $creados];
    }

    private function cargo(string $titulo, array $a, array $fuente, array &$creados): array
    {
        $cargo = $this->modelo->buscarCargo($titulo);
        if ($cargo === null) {
            // Si la afirmación es el título del cargo, su idioma y traducción describen ese título (INV-2).
            $esTitulo = $a['atributo'] === 'titulo' && $a['sujeto_tipo'] === 'cargo';
            $cargo = $this->modelo->crearCargo($titulo, $esTitulo ? $a['idioma'] : 'es',
                $esTitulo ? $a['traduccion_es'] : null, $fuente);
            $creados[] = 'cargo ' . ($cargo['codigo'] ?? $titulo) . ($cargo['familia'] === null ? ' (sin clasificar)' : '');
        }
        return $cargo;
    }

    private function persona(string $nombre, array $fuente, array &$creados): array
    {
        $persona = $this->modelo->buscarPersona($nombre);
        if ($persona === null) {
            $persona = $this->modelo->crearPersona($nombre, $fuente);
            $creados[] = 'persona ' . $persona['identificador'];
        }
        return $persona;
    }

    private function datosExtraccion(int $fuenteId, string $texto, string $version, GeminiClient $cliente,
                                     int $intentos, string $resultado, ?string $crudo, ?string $instrucciones): array
    {
        return [
            'fuente_id' => $fuenteId, 'texto' => $texto, 'prompt_version' => $version,
            'proveedor' => $this->llamarModelo !== null ? 'gemini' : $cliente->proveedor(),
            'modelo' => $this->llamarModelo !== null ? 'simulado-pruebas' : $cliente->modelo(),
            'intentos' => max(1, $intentos), 'resultado' => $resultado,
            'respuesta_json' => $crudo, 'instrucciones' => $instrucciones,
        ];
    }
}
