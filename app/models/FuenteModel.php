<?php
declare(strict_types=1);

/**
 * Fuentes registradas (INV-4: fecha de consulta obligatoria, fecha del dato opcional).
 */
final class FuenteModel
{
    private const COLUMNAS = 'id, codigo, es_simulada, enlace, autor, seccion, tipo, fecha_consulta, fecha_dato';

    public function listar(): array
    {
        return Database::consultar(
            'SELECT ' . self::COLUMNAS . ' FROM fuente ORDER BY es_simulada, codigo, id'
        );
    }

    public function obtener(int $id): ?array
    {
        return Database::consultarUno(
            'SELECT ' . self::COLUMNAS . ' FROM fuente WHERE id = :id',
            [':id' => $id]
        );
    }
}
