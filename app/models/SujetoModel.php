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
