<?php
declare(strict_types=1);

/**
 * Lectura de los sujetos de las afirmaciones: cargo y persona (INV-3:
 * tablas distintas, unidas solo por vinculo). SQL constante y parámetros.
 */
final class SujetoModel
{
    /** INV-2: título original, idioma y traducción se leen como campos separados. */
    public function cargo(int $id): ?array
    {
        return Database::consultarUno(
            'SELECT id, codigo, es_simulado, titulo_original, idioma_titulo, titulo_traducido, familia, nivel
               FROM cargo
              WHERE id = :id',
            [':id' => $id]
        );
    }

    public function persona(int $id): ?array
    {
        return Database::consultarUno(
            'SELECT id, identificador, nombre, es_simulada
               FROM persona
              WHERE id = :id',
            [':id' => $id]
        );
    }

    /** Cargos para la lista de P4. */
    public function listarCargos(): array
    {
        return Database::consultar(
            'SELECT id, codigo, es_simulado, titulo_original, familia, nivel
               FROM cargo
              ORDER BY familia, nivel, id'
        );
    }

    /** Personas para la lista de P4. */
    public function listarPersonas(): array
    {
        return Database::consultar(
            'SELECT id, identificador, nombre, es_simulada
               FROM persona
              ORDER BY identificador'
        );
    }

    /** Celda de la matriz que corresponde a la familia y el nivel de un cargo. */
    public function celdaDe(?string $familia, ?string $nivel): ?int
    {
        // E12: un cargo sin clasificar (o de la familia «contratos», que no está
        // en la matriz 3 × 3 del D0) no pertenece a ninguna celda.
        if ($familia === null || $nivel === null) {
            return null;
        }
        $fila = Database::consultarUno(
            'SELECT id FROM celda_matriz WHERE familia = :familia AND nivel = :nivel ORDER BY id LIMIT 1',
            [':familia' => $familia, ':nivel' => $nivel]
        );
        return $fila !== null ? (int) $fila['id'] : null;
    }

    /**
     * Carga un sujeto (cargo o persona) con un formato común para P4.
     * 'simulado' es verdadero si el registro está marcado como simulado o
     * si su código empieza por DEMO- (INV-8).
     */
    public function sujeto(string $tipo, int $id): ?array
    {
        if ($tipo === 'cargo') {
            $cargo = $this->cargo($id);
            if ($cargo === null) {
                return null;
            }
            return [
                'tipo' => 'cargo', 'id' => (int) $cargo['id'], 'codigo' => $cargo['codigo'],
                'nombre' => $cargo['titulo_original'],
                'simulado' => (int) $cargo['es_simulado'] === 1 || esCodigoDemo($cargo['codigo']),
                'celda_id' => $this->celdaDe($cargo['familia'], $cargo['nivel']),
            ];
        }
        if ($tipo === 'persona') {
            $persona = $this->persona($id);
            if ($persona === null) {
                return null;
            }
            return [
                'tipo' => 'persona', 'id' => (int) $persona['id'], 'codigo' => $persona['identificador'],
                'nombre' => $persona['nombre'],
                'simulado' => (int) $persona['es_simulada'] === 1 || esCodigoDemo($persona['identificador']),
                'celda_id' => null,
            ];
        }
        return null;
    }

    /** Personas con vínculo abierto al cargo (vacío = cargo sin titular). */
    public function titularesDeCargo(int $cargoId): array
    {
        return Database::consultar(
            'SELECT p.id, p.identificador, p.nombre
               FROM vinculo v
               JOIN persona p ON p.id = v.persona_id
              WHERE v.cargo_id = :cargo_id AND v.cerrado = 0
              ORDER BY p.identificador',
            [':cargo_id' => $cargoId]
        );
    }

    /** Cargos con vínculo abierto de la persona (vacío = sin cargo conocido). */
    public function cargosDePersona(int $personaId): array
    {
        return Database::consultar(
            'SELECT c.id, c.codigo, c.titulo_original
               FROM vinculo v
               JOIN cargo c ON c.id = v.cargo_id
              WHERE v.persona_id = :persona_id AND v.cerrado = 0
              ORDER BY c.id',
            [':persona_id' => $personaId]
        );
    }
}
