<?php
declare(strict_types=1);

/**
 * P2 · Directorio: organización, cargos y personas con sus afirmaciones
 * vigentes (vista v_afirmacion_vigente, INV-6).
 *
 * Filtros: todo el SQL es constante. Los valores elegidos por el usuario
 * se validan contra listas blancas y viajan SOLO como parámetros, unidos
 * por comas y comparados con FIND_IN_SET(). Un filtro vacío ('') no filtra.
 * Con EMULATE_PREPARES desactivado, un mismo nombre de parámetro no puede
 * repetirse; por eso se usan sufijos _a, _b, _c con el mismo valor.
 */
final class DirectorioModel
{
    public const FAMILIAS = ['compras de bienes', 'materiales y almacenes', 'usuario técnico', 'contratos'];
    public const NIVELES  = ['gerencia', 'jefatura o superintendencia', 'profesional'];

    /** Lee los filtros de la URL y descarta todo valor que no esté en su lista blanca. */
    public static function filtrosDesde(array $get): array
    {
        return [
            'familia'  => self::lista($get['familia'] ?? [], self::FAMILIAS),
            'nivel'    => self::lista($get['nivel'] ?? [], self::NIVELES),
            'estado'   => self::lista($get['estado'] ?? [], array_keys(ESTADOS_EVIDENCIA)),
            'vigencia' => self::lista($get['vigencia'] ?? [], array_keys(VIGENCIAS)),
        ];
    }

    private static function lista(mixed $valor, array $permitidos): array
    {
        $valores = is_array($valor) ? $valor : [$valor];
        $limpios = array_filter($valores, static fn ($v) => is_string($v) && in_array($v, $permitidos, true));
        return array_values(array_unique($limpios));
    }

    /** Parámetros de estado y vigencia (lista separada por comas; '' = sin filtro). */
    private static function parametrosEvidencia(array $f): array
    {
        $estados = implode(',', $f['estado']);
        $vigencias = implode(',', $f['vigencia']);
        return [
            ':estados_a' => $estados, ':estados_b' => $estados,
            ':vigencias_a' => $vigencias, ':vigencias_b' => $vigencias,
        ];
    }

    public function organizacion(): ?array
    {
        return Database::consultarUno(
            'SELECT id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial
               FROM organizacion
              ORDER BY id
              LIMIT 1'
        );
    }

    /**
     * Afirmaciones vigentes (no históricas) de un tipo de sujeto, filtradas
     * por estado de evidencia y vigencia, agrupadas por sujeto_id.
     */
    public function afirmacionesPorSujeto(string $sujetoTipo, array $f): array
    {
        $filas = Database::consultar(
            "SELECT a.id, a.sujeto_id, a.atributo, a.valor, a.estado_evidencia, a.vigencia, a.version,
                    f.enlace, f.tipo AS fuente_tipo, f.codigo AS fuente_codigo
               FROM v_afirmacion_vigente a
               JOIN fuente f ON f.id = a.fuente_id
              WHERE a.sujeto_tipo = :sujeto_tipo
                AND (:estados_a = '' OR FIND_IN_SET(a.estado_evidencia, :estados_b) > 0)
                AND (:vigencias_a = '' OR FIND_IN_SET(a.vigencia, :vigencias_b) > 0)
              ORDER BY a.sujeto_id, a.atributo, a.id",
            [':sujeto_tipo' => $sujetoTipo] + self::parametrosEvidencia($f)
        );
        $agrupadas = [];
        foreach ($filas as $fila) {
            $agrupadas[(int) $fila['sujeto_id']][] = $fila;
        }
        return $agrupadas;
    }

    /** INV-3: los cargos se leen de su propia tabla, tengan o no titular. */
    public function cargos(array $f): array
    {
        $familias = implode(',', $f['familia']);
        $niveles = implode(',', $f['nivel']);
        return Database::consultar(
            "SELECT id, codigo, es_simulado, titulo_original, idioma_titulo, titulo_traducido, familia, nivel
               FROM cargo
              WHERE (:familias_a = '' OR FIND_IN_SET(familia, :familias_b) > 0)
                AND (:niveles_a = '' OR FIND_IN_SET(nivel, :niveles_b) > 0)
              ORDER BY familia, nivel, id",
            [':familias_a' => $familias, ':familias_b' => $familias,
             ':niveles_a' => $niveles, ':niveles_b' => $niveles]
        );
    }

    /**
     * INV-3: las personas se leen de su propia tabla, tengan o no cargo.
     * Con filtro de familia o nivel, solo aparecen las personas con un
     * vínculo abierto a un cargo de esa familia o nivel.
     */
    public function personas(array $f): array
    {
        $familias = implode(',', $f['familia']);
        $niveles = implode(',', $f['nivel']);
        return Database::consultar(
            "SELECT p.id, p.identificador, p.nombre, p.es_simulada
               FROM persona p
              WHERE (:familias_a = '' AND :niveles_a = '')
                 OR EXISTS (SELECT 1
                              FROM vinculo v
                              JOIN cargo c ON c.id = v.cargo_id
                             WHERE v.persona_id = p.id
                               AND v.cerrado = 0
                               AND (:familias_b = '' OR FIND_IN_SET(c.familia, :familias_c) > 0)
                               AND (:niveles_b = '' OR FIND_IN_SET(c.nivel, :niveles_c) > 0))
              ORDER BY p.identificador",
            [':familias_a' => $familias, ':familias_b' => $familias, ':familias_c' => $familias,
             ':niveles_a' => $niveles, ':niveles_b' => $niveles, ':niveles_c' => $niveles]
        );
    }

    /** INV-3: titulares de cada cargo a través de vinculo (cargo_id no nulo). */
    public function titularesPorCargo(): array
    {
        $filas = Database::consultar(
            'SELECT v.cargo_id, p.id, p.identificador, p.nombre
               FROM vinculo v
               JOIN persona p ON p.id = v.persona_id
              WHERE v.cargo_id IS NOT NULL AND v.cerrado = 0
              ORDER BY p.identificador'
        );
        $agrupados = [];
        foreach ($filas as $fila) {
            $agrupados[(int) $fila['cargo_id']][] = $fila;
        }
        return $agrupados;
    }

    /** INV-3: cargos de cada persona a través de vinculo; un vínculo con cargo_id NULL no aporta cargo. */
    public function cargosPorPersona(): array
    {
        $filas = Database::consultar(
            'SELECT v.persona_id, c.id, c.codigo, c.titulo_original
               FROM vinculo v
               JOIN cargo c ON c.id = v.cargo_id
              WHERE v.cerrado = 0
              ORDER BY c.id'
        );
        $agrupados = [];
        foreach ($filas as $fila) {
            $agrupados[(int) $fila['persona_id']][] = $fila;
        }
        return $agrupados;
    }
}
