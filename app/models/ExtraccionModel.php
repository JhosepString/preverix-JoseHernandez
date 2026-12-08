<?php
declare(strict_types=1);

require_once APP_DIR . '/models/SujetoModel.php';

/**
 * Escrituras del extractor (Día 4). Todo el SQL es constante y los valores
 * viajan solo como parámetros. Lo que se escribe aquí ya fue decidido por el
 * verificador (VerificadorService), nunca por el modelo.
 */
final class ExtraccionModel
{
    /** Fuentes que se pueden procesar en el extractor. */
    public function fuentes(): array
    {
        return Database::consultar(
            'SELECT id, codigo, enlace, autor, seccion, tipo, fecha_consulta, fecha_dato, es_simulada, contiene_instrucciones
               FROM fuente
              ORDER BY es_simulada DESC, id DESC'
        );
    }

    public function fuente(int $id): ?array
    {
        return Database::consultarUno(
            'SELECT id, codigo, enlace, autor, seccion, tipo, fecha_consulta, fecha_dato, es_simulada, contiene_instrucciones
               FROM fuente WHERE id = :id',
            [':id' => $id]
        );
    }

    public function organizacionId(): int
    {
        $fila = Database::consultarUno('SELECT id FROM organizacion ORDER BY id LIMIT 1');
        if ($fila === null) {
            throw new RuntimeException('No hay organización registrada.');
        }
        return (int) $fila['id'];
    }

    public function crearExtraccion(array $d): int
    {
        Database::ejecutar(
            'INSERT INTO extraccion (fuente_id, texto, prompt_version, proveedor, modelo, intentos, resultado,
                                     respuesta_json, instrucciones_detectadas, fecha_hora)
             VALUES (:fuente_id, :texto, :prompt_version, :proveedor, :modelo, :intentos, :resultado,
                     :respuesta_json, :instrucciones, NOW())',
            [':fuente_id' => $d['fuente_id'], ':texto' => $d['texto'], ':prompt_version' => $d['prompt_version'],
             ':proveedor' => $d['proveedor'], ':modelo' => $d['modelo'], ':intentos' => $d['intentos'],
             ':resultado' => $d['resultado'], ':respuesta_json' => $d['respuesta_json'],
             ':instrucciones' => $d['instrucciones']]
        );
        return Database::ultimoId();
    }

    public function cerrarExtraccion(int $id, int $propuestas, int $aceptadas, int $descartadas): void
    {
        Database::ejecutar(
            'UPDATE extraccion SET propuestas = :p, aceptadas = :a, descartadas = :d WHERE id = :id',
            [':p' => $propuestas, ':a' => $aceptadas, ':d' => $descartadas, ':id' => $id]
        );
    }

    /** VR-8. Toda afirmación rechazada queda registrada con la regla que la rechazó y su motivo. */
    public function vr8RegistrarDescarte(int $extraccionId, string $regla, string $motivo, array|string $propuesta): void
    {
        $json = is_string($propuesta) ? $propuesta : json_encode($propuesta, JSON_UNESCAPED_UNICODE);
        Database::ejecutar(
            'INSERT INTO descarte (extraccion_id, regla, motivo, afirmacion_json, fecha_hora)
             VALUES (:extraccion_id, :regla, :motivo, :json, NOW())',
            [':extraccion_id' => $extraccionId, ':regla' => $regla, ':motivo' => mb_substr($motivo, 0, 500),
             ':json' => (string) $json]
        );
    }

    /** INV-7: la fuente queda marcada como portadora de instrucciones (tratadas como dato). */
    public function marcarInstrucciones(int $fuenteId): void
    {
        Database::ejecutar('UPDATE fuente SET contiene_instrucciones = 1 WHERE id = :id', [':id' => $fuenteId]);
    }

    // -----------------------------------------------------------------
    // Sujetos: se buscan por su nombre; si no existen, se crean.
    // -----------------------------------------------------------------

    /** Cargo cuyo título original o traducido coincide (sin distinguir mayúsculas). */
    public function buscarCargo(string $titulo): ?array
    {
        $clave = Texto::clave($titulo);
        foreach (Database::consultar('SELECT id, codigo, es_simulado, titulo_original, titulo_traducido, familia, nivel FROM cargo') as $c) {
            if (Texto::clave($c['titulo_original']) === $clave
                || ($c['titulo_traducido'] !== null && Texto::clave($c['titulo_traducido']) === $clave)) {
                return $c;
            }
        }
        return null;
    }

    public function buscarPersona(string $nombre): ?array
    {
        $clave = Texto::clave($nombre);
        foreach (Database::consultar('SELECT id, identificador, nombre, es_simulada FROM persona') as $p) {
            if (Texto::clave($p['nombre']) === $clave) {
                return $p;
            }
        }
        return null;
    }

    /**
     * Crea un cargo. Lo extraído de una fuente simulada hereda el código DEMO-
     * (Documento 4, sección 4). Familia y nivel los asigna ClasificadorCargo
     * con reglas fijas; si no aplica ninguna, quedan sin clasificar.
     */
    public function crearCargo(string $titulo, string $idioma, ?string $traduccion, array $fuente): array
    {
        [$familia, $nivel] = ClasificadorCargo::clasificar($titulo . ' ' . ($traduccion ?? ''));
        $simulado = (int) $fuente['es_simulada'] === 1;
        $codigo = $simulado ? $this->siguienteCodigo('cargo') : null;
        Database::ejecutar(
            'INSERT INTO cargo (titulo_original, idioma_titulo, titulo_traducido, familia, nivel, organizacion_id, codigo, es_simulado)
             VALUES (:titulo, :idioma, :traduccion, :familia, :nivel, :org, :codigo, :simulado)',
            [':titulo' => mb_substr($titulo, 0, 255), ':idioma' => $idioma,
             ':traduccion' => $idioma === 'es' ? null : ($traduccion !== null ? mb_substr($traduccion, 0, 255) : null),
             ':familia' => $familia, ':nivel' => $nivel, ':org' => $this->organizacionId(),
             ':codigo' => $codigo, ':simulado' => $simulado ? 1 : 0]
        );
        return ['id' => Database::ultimoId(), 'codigo' => $codigo, 'es_simulado' => $simulado ? 1 : 0,
                'titulo_original' => $titulo, 'familia' => $familia, 'nivel' => $nivel, 'creado' => true];
    }

    /**
     * Crea una persona. Si la fuente es simulada, la persona es simulada y lleva
     * identificador DEMO-NNN (INV-8). Una persona real solo puede venir de una
     * fuente oficial (R-07.6); ExtractorService lo comprueba antes.
     */
    public function crearPersona(string $nombre, array $fuente): array
    {
        $simulada = (int) $fuente['es_simulada'] === 1;
        $identificador = $simulada ? $this->siguienteCodigo('persona') : $this->siguienteCodigo('persona_real');
        Database::ejecutar(
            'INSERT INTO persona (identificador, nombre, es_simulada, fuente_oficial_id)
             VALUES (:identificador, :nombre, :simulada, :fuente)',
            [':identificador' => $identificador, ':nombre' => mb_substr($nombre, 0, 255),
             ':simulada' => $simulada ? 1 : 0, ':fuente' => $simulada ? null : (int) $fuente['id']]
        );
        return ['id' => Database::ultimoId(), 'identificador' => $identificador, 'nombre' => $nombre,
                'es_simulada' => $simulada ? 1 : 0, 'creado' => true];
    }

    /** Siguiente código libre: DEMO-Cnn (cargo), DEMO-nnn (persona simulada) o P-nnn (persona real). */
    private function siguienteCodigo(string $tipo): string
    {
        [$sql, $prefijo, $digitos] = match ($tipo) {
            'cargo'        => ["SELECT codigo AS c FROM cargo WHERE codigo LIKE 'DEMO-C%'", 'DEMO-C', 2],
            'persona'      => ["SELECT identificador AS c FROM persona WHERE identificador REGEXP '^DEMO-[0-9]+$'", 'DEMO-', 3],
            'persona_real' => ["SELECT identificador AS c FROM persona WHERE identificador REGEXP '^P-[0-9]+$'", 'P-', 3],
        };
        $maximo = 0;
        foreach (Database::consultar($sql) as $fila) {
            $maximo = max($maximo, (int) preg_replace('/\D/', '', $fila['c']));
        }
        return $prefijo . str_pad((string) ($maximo + 1), $digitos, '0', STR_PAD_LEFT);
    }

    /** Vínculo abierto persona–cargo; no se duplica si ya existe. Devuelve true si lo creó. */
    public function asegurarVinculo(int $personaId, int $cargoId): bool
    {
        $existe = Database::consultarUno(
            'SELECT id FROM vinculo WHERE persona_id = :p AND cargo_id = :c AND cerrado = 0',
            [':p' => $personaId, ':c' => $cargoId]
        );
        if ($existe !== null) {
            return false;
        }
        Database::ejecutar(
            'INSERT INTO vinculo (persona_id, organizacion_id, cargo_id) VALUES (:p, :o, :c)',
            [':p' => $personaId, ':o' => $this->organizacionId(), ':c' => $cargoId]
        );
        return true;
    }

    /** VR-7: ¿existe ya una afirmación con este sujeto, atributo, valor y fuente? */
    /** VR-7: id de una extracción ya procesada con este mismo texto (normalizado) de esta fuente, o null. */
    public function extraccionPrevia(int $fuenteId, string $texto): ?int
    {
        $filas = Database::consultar(
            "SELECT id, texto FROM extraccion WHERE fuente_id = :fuente AND resultado = 'procesada' ORDER BY id",
            [':fuente' => $fuenteId]
        );
        $clave = Texto::clave($texto);
        foreach ($filas as $fila) {
            if (Texto::clave((string) $fila['texto']) === $clave) {
                return (int) $fila['id'];
            }
        }
        return null;
    }

    public function existeAfirmacion(string $sujetoTipo, int $sujetoId, string $atributo, string $valor, int $fuenteId): bool
    {
        $filas = Database::consultar(
            'SELECT valor FROM afirmacion
              WHERE sujeto_tipo = :tipo AND sujeto_id = :id AND atributo = :atributo AND fuente_id = :fuente',
            [':tipo' => $sujetoTipo, ':id' => $sujetoId, ':atributo' => $atributo, ':fuente' => $fuenteId]
        );
        $clave = Texto::clave($valor);
        foreach ($filas as $fila) {
            if (Texto::clave($fila['valor']) === $clave) {
                return true;
            }
        }
        return false;
    }

    /** Inserta una afirmación aceptada (versión 1) y devuelve su id. */
    public function insertarAfirmacion(array $d): int
    {
        Database::ejecutar(
            'INSERT INTO afirmacion (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
                                     estado_evidencia, vigencia, version, es_historico, celda_id,
                                     idioma, traduccion_es, extraccion_id)
             VALUES (:fuente_id, :sujeto_tipo, :sujeto_id, :atributo, :valor, :cita,
                     :estado, :vigencia, 1, 0, :celda_id, :idioma, :traduccion, :extraccion_id)',
            [':fuente_id' => $d['fuente_id'], ':sujeto_tipo' => $d['sujeto_tipo'], ':sujeto_id' => $d['sujeto_id'],
             ':atributo' => $d['atributo'], ':valor' => mb_substr($d['valor'], 0, 5000),
             ':cita' => mb_substr($d['cita_textual'], 0, 5000), ':estado' => $d['estado'], ':vigencia' => $d['vigencia'],
             ':celda_id' => $d['celda_id'], ':idioma' => $d['idioma'], ':traduccion' => $d['traduccion_es'],
             ':extraccion_id' => $d['extraccion_id']]
        );
        return Database::ultimoId();
    }

    /** Descartes de una extracción, para mostrarlos al terminar. */
    public function descartesDe(int $extraccionId): array
    {
        return Database::consultar(
            'SELECT regla, motivo, afirmacion_json FROM descarte WHERE extraccion_id = :id ORDER BY id',
            [':id' => $extraccionId]
        );
    }

    /** Últimas extracciones (historial breve de la pantalla). */
    public function ultimas(): array
    {
        return Database::consultar(
            'SELECT e.id, e.fecha_hora, e.prompt_version, e.proveedor, e.resultado, e.propuestas, e.aceptadas, e.descartadas,
                    f.codigo AS fuente_codigo, f.enlace
               FROM extraccion e JOIN fuente f ON f.id = e.fuente_id
              ORDER BY e.id DESC
              LIMIT 10'
        );
    }
}
