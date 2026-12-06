<?php
declare(strict_types=1);

require_once APP_DIR . '/models/SujetoModel.php';
require_once APP_DIR . '/models/AfirmacionModel.php';
require_once APP_DIR . '/models/FuenteModel.php';
require_once APP_DIR . '/services/VigenciaService.php';

/**
 * P3 · Detalle con evidencia y P4 · Registrar o corregir afirmación.
 */
final class EvidenciaController
{
    private const TIPOS = ['cargo', 'persona'];

    /** Formato «cargo:N» o «persona:N» del selector de sujeto (P3 y P4). */
    private const PATRON_SUJETO = '/^(cargo|persona):([1-9][0-9]{0,9})$/';

    /** P3: afirmaciones de un cargo o una persona, atributo por atributo, con historial. */
    public function detalle(): void
    {
        $sujetos = new SujetoModel();
        $listas = ['cargos' => $sujetos->listarCargos(), 'personas' => $sujetos->listarPersonas()];

        // Sin parámetros (p. ej. desde el menú): solo el selector, con código 200.
        if (!isset($_GET['tipo']) && !isset($_GET['id']) && !isset($_GET['sujeto'])) {
            renderizar('afirmacion_detalle', $listas + ['sujeto' => null, 'seleccion' => ''], 'P3 · Detalle con evidencia');
            return;
        }

        // El selector sin JS envía «sujeto=cargo:N»: se valida y se redirige a ?tipo=…&id=…
        if (isset($_GET['sujeto']) && !isset($_GET['tipo']) && !isset($_GET['id'])) {
            $valor = $_GET['sujeto'];
            if (!is_string($valor) || !preg_match(self::PATRON_SUJETO, $valor, $m)) {
                $this->noEncontrado('Indique un cargo o una persona válidos desde el directorio.');
                return;
            }
            header('Location: ' . url('detalle', ['tipo' => $m[1], 'id' => (int) $m[2]]));
            exit;
        }

        $tipo = $_GET['tipo'] ?? '';
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_string($tipo) || !in_array($tipo, self::TIPOS, true) || $id === false) {
            $this->noEncontrado('Indique un cargo o una persona válidos desde el directorio.');
            return;
        }

        if ($tipo === 'cargo') {
            $sujeto = $sujetos->cargo($id);
            $relacionados = $sujeto !== null ? $sujetos->titularesDeCargo($id) : [];
        } else {
            $sujeto = $sujetos->persona($id);
            $relacionados = $sujeto !== null ? $sujetos->cargosDePersona($id) : [];
        }
        if ($sujeto === null) {
            $this->noEncontrado('El ' . $tipo . ' solicitado no existe.');
            return;
        }

        $atributos = AfirmacionModel::agruparEnCadenas((new AfirmacionModel())->deSujeto($tipo, $id));
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        renderizar('afirmacion_detalle', $listas + [
            'tipo'         => $tipo,
            'sujeto'       => $sujeto,
            'seleccion'    => $tipo . ':' . $id,
            'relacionados' => $relacionados,
            'atributos'    => $atributos,
            'flash'        => $flash,
        ], 'P3 · Detalle con evidencia');
    }

    /** P4: registrar una afirmación (sin parámetros) o corregir una vigente (?corregir=<id>). */
    public function formulario(): void
    {
        $esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        $afirmaciones = new AfirmacionModel();
        $sujetos = new SujetoModel();
        $fuentes = new FuenteModel();

        // ----- Modo: corregir si llega el id de la afirmación (GET o POST) -----
        $idCorregir = $esPost ? ($_POST['corregir'] ?? null) : ($_GET['corregir'] ?? null);
        $anterior = null;
        if ($idCorregir !== null && $idCorregir !== '') {
            $idCorregir = filter_var($idCorregir, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $anterior = $idCorregir !== false ? $afirmaciones->obtener($idCorregir) : null;
            if ($anterior === null) {
                $this->noEncontrado('La afirmación que intenta corregir no existe. No se guardó nada.');
                return;
            }
            if (!in_array($anterior['sujeto_tipo'], self::TIPOS, true)) {
                $this->noEncontrado('Desde P4 solo se corrigen afirmaciones de cargos o personas. No se guardó nada.');
                return;
            }
            if ((int) $anterior['es_historico'] === 1) {
                $this->noEncontrado('La afirmación #' . $anterior['id'] . ' ya es histórica: solo se corrige '
                    . 'la versión vigente. No se guardó nada.');
                return;
            }
        }
        $esCorreccion = $anterior !== null;

        // ----- Valores del formulario -----
        if ($esPost) {
            $d = [
                'sujeto'           => limpiarTexto($_POST['sujeto'] ?? ''),
                'atributo'         => limpiarTexto($_POST['atributo'] ?? ''),
                'valor'            => limpiarTexto($_POST['valor'] ?? ''),
                'cita_textual'     => limpiarTexto($_POST['cita_textual'] ?? ''),
                'fuente_id'        => limpiarTexto($_POST['fuente_id'] ?? ''),
                'estado_evidencia' => limpiarTexto($_POST['estado_evidencia'] ?? ''),
            ];
        } elseif ($esCorreccion) {
            $d = [
                'sujeto'           => $anterior['sujeto_tipo'] . ':' . $anterior['sujeto_id'],
                'atributo'         => $anterior['atributo'],
                'valor'            => $anterior['valor'],
                'cita_textual'     => $anterior['cita_textual'],
                'fuente_id'        => (string) $anterior['fuente_id'],
                'estado_evidencia' => $anterior['estado_evidencia'],
            ];
        } else {
            $d = ['sujeto' => '', 'atributo' => '', 'valor' => '', 'cita_textual' => '',
                  'fuente_id' => '', 'estado_evidencia' => ''];
            // Solo en GET y en modo registrar: precarga el sujeto que llega desde P3
            // (?sujeto=cargo:N). Si no es válido o no existe, se ignora.
            $propuesto = $_GET['sujeto'] ?? null;
            if (is_string($propuesto) && preg_match(self::PATRON_SUJETO, $propuesto, $m)
                && $sujetos->sujeto($m[1], (int) $m[2]) !== null) {
                $d['sujeto'] = $propuesto;
            }
        }
        if ($esCorreccion) {
            // En una corrección el sujeto y el atributo no se cambian: salen de la base.
            $d['sujeto'] = $anterior['sujeto_tipo'] . ':' . $anterior['sujeto_id'];
            $d['atributo'] = $anterior['atributo'];
        }

        $errores = [];
        if ($esPost) {
            $errores = $this->guardar($d, $anterior, $afirmaciones, $sujetos, $fuentes);
            // guardar() redirige y termina si todo salió bien.
        }

        $listaFuentes = $fuentes->listar();
        foreach ($listaFuentes as &$fuente) {
            $fuente['vigencia_calculada'] = VigenciaService::calcular($fuente['fecha_dato'], $fuente['fecha_consulta']);
        }
        unset($fuente);

        renderizar('afirmacion_form', [
            'esCorreccion' => $esCorreccion,
            'anterior'     => $anterior,
            'sujetoActual' => $esCorreccion ? $sujetos->sujeto($anterior['sujeto_tipo'], (int) $anterior['sujeto_id']) : null,
            'valores'      => $d,
            'errores'      => $errores,
            'cargos'       => $sujetos->listarCargos(),
            'personas'     => $sujetos->listarPersonas(),
            'fuentes'      => $listaFuentes,
        ], 'P4 · Registrar o corregir afirmación');
    }

    /**
     * Valida y guarda. Si todo es válido, redirige a P3 y termina.
     * Si no, devuelve los errores y no escribe nada en afirmacion.
     */
    private function guardar(array $d, ?array $anterior, AfirmacionModel $afirmaciones,
                             SujetoModel $sujetos, FuenteModel $fuentes): array
    {
        if (!csrfValido()) {
            return ['_general' => 'El formulario expiró. Revise los datos y vuelva a guardar.'];
        }
        $esCorreccion = $anterior !== null;

        // Sujeto: «cargo:N» o «persona:N», y que exista en la base.
        $sujeto = null;
        if (preg_match('/^(cargo|persona):([1-9][0-9]{0,9})$/', $d['sujeto'], $m)) {
            $sujeto = $sujetos->sujeto($m[1], (int) $m[2]);
        }
        $errores = [];
        if ($sujeto === null) {
            $errores['sujeto'] = 'Elija un cargo o una persona de la lista.';
            $sujeto = ['simulado' => false]; // para continuar validando el resto de campos
        }

        // Fuente: debe existir en la base (INV-1).
        $fuenteId = filter_var($d['fuente_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $fuente = $fuenteId !== false ? $fuentes->obtener($fuenteId) : null;

        $errores += AfirmacionModel::validar($d, $fuente, $sujeto, $esCorreccion);

        // INV-1 / R-01.2: el intento sin fuente se registra en registro_rechazo.
        if ($fuente === null) {
            $afirmaciones->registrarRechazoSinFuente([
                'modo' => $esCorreccion ? 'corregir' : 'registrar',
                'corrige_a' => $esCorreccion ? (int) $anterior['id'] : null,
                'sujeto' => $d['sujeto'], 'atributo' => $d['atributo'], 'valor' => $d['valor'],
                'cita_textual' => $d['cita_textual'], 'estado_evidencia' => $d['estado_evidencia'],
                'fuente_id_enviado' => $d['fuente_id'],
            ]);
        }

        if ($esCorreccion && $errores === []
            && $d['valor'] === $anterior['valor'] && $d['cita_textual'] === $anterior['cita_textual']
            && (int) $d['fuente_id'] === (int) $anterior['fuente_id']
            && $d['estado_evidencia'] === $anterior['estado_evidencia']) {
            $errores['_general'] = 'La corrección no cambia nada respecto de la versión vigente. No se guardó nada.';
        }

        if ($errores !== []) {
            $errores['_general'] ??= 'No se guardó nada: corrija los campos marcados.';
            return $errores;
        }

        // La vigencia no la elige el usuario: se calcula con la regla de 24 meses (R-06).
        $datos = [
            'fuente_id'        => (int) $fuente['id'],
            'valor'            => $d['valor'],
            'cita_textual'     => $d['cita_textual'],
            'estado_evidencia' => $d['estado_evidencia'],
            'vigencia'         => VigenciaService::calcular($fuente['fecha_dato'], $fuente['fecha_consulta']),
        ];

        try {
            if ($esCorreccion) {
                $afirmaciones->corregir((int) $anterior['id'], $datos);
                $tipo = $anterior['sujeto_tipo'];
                $id = (int) $anterior['sujeto_id'];
                $_SESSION['flash'] = 'Corrección guardada como versión ' . ((int) $anterior['version'] + 1)
                    . ' de «' . $anterior['atributo'] . '». La versión ' . $anterior['version'] . ' quedó como histórica.';
            } else {
                $afirmaciones->registrar($datos + [
                    'sujeto_tipo' => $sujeto['tipo'], 'sujeto_id' => $sujeto['id'],
                    'atributo' => $d['atributo'], 'celda_id' => $sujeto['celda_id'],
                ]);
                $tipo = $sujeto['tipo'];
                $id = $sujeto['id'];
                $_SESSION['flash'] = 'Afirmación «' . $d['atributo'] . '» registrada (versión 1).';
            }
        } catch (DomainException $error) {
            return ['_general' => $error->getMessage() . ' No se guardó nada.'];
        } catch (PDOException $error) {
            error_log('PREVERIX afirmacion: ' . $error->getMessage());
            return ['_general' => $this->mensajeBase($error)];
        }

        header('Location: ' . url('detalle', ['tipo' => $tipo, 'id' => $id]));
        exit;
    }

    /** Traduce el rechazo de la base a un mensaje claro, sin detalles internos. */
    private function mensajeBase(PDOException $error): string
    {
        $codigo = (int) ($error->errorInfo[1] ?? 0);
        return match ($codigo) {
            1048, 1452 => 'La base de datos rechazó la afirmación porque su fuente no existe (INV-1). No se guardó nada.',
            1062       => 'Esa versión ya fue corregida por otra operación. Recargue el detalle. No se guardó nada.',
            1644       => 'La base de datos impidió sobrescribir la afirmación (INV-6). No se guardó nada.',
            3819, 1265 => 'La base de datos rechazó un valor no permitido. No se guardó nada.',
            default    => 'La base de datos rechazó el guardado. No se guardó nada.',
        };
    }

    private function noEncontrado(string $mensaje): void
    {
        http_response_code(404);
        renderizar('error', ['mensaje' => $mensaje], 'No encontrado');
    }
}
