<?php
declare(strict_types=1);

final class InformeAuditoriaModel
{
    public function guardar(string $resumen, int $totalVacios): int
    {
        $fechaHora = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
        Database::ejecutar(
            'INSERT INTO informe_auditoria (fecha_hora, total_vacios, resumen) VALUES (?, ?, ?)',
            [$fechaHora->format('Y-m-d H:i:s'), $totalVacios, $resumen]
        );
        return Database::ultimoId();
    }

    public function ultimos(): array
    {
        return Database::consultar(
            'SELECT fecha_hora, total_vacios, resumen FROM informe_auditoria
             WHERE origen = ? ORDER BY fecha_hora DESC, id DESC LIMIT 5',
            ['n8n']
        );
    }
}
