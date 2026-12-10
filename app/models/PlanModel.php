<?php
declare(strict_types=1);

interface PlanEvidenceLookup
{
    public function cargo(string $codigo): ?array;
    public function canal(string $nombre): ?array;
    public function afirmacion(int $id): ?array;
}

final class PlanModel implements PlanEvidenceLookup
{
    public function cargo(string $codigo): ?array
    {
        return Database::consultarUno('SELECT id, codigo FROM cargo WHERE codigo = ?', [$codigo]);
    }

    public function canal(string $nombre): ?array
    {
        // La rama de afirmaciones conserva el origen y los estados admitidos por ver_expediente().
        return Database::consultarUno(
            "SELECT id FROM (
                 SELECT c.id, 0 AS prioridad
                 FROM canal c
                 WHERE c.origen = 'fuente'
                   AND c.nombre COLLATE utf8mb4_unicode_ci = ?
                 UNION ALL
                 SELECT c.id, 1 AS prioridad
                 FROM v_afirmacion_vigente a
                 JOIN fuente f ON f.id = a.fuente_id AND f.tipo = 'oficial_cliente'
                 LEFT JOIN canal c ON a.sujeto_tipo = 'canal' AND c.id = a.sujeto_id
                 WHERE a.atributo = 'canal' AND a.vigencia = 'vigente'
                   AND a.estado_evidencia NOT IN ('sugerido_preverix', 'pendiente_conflicto')
                   AND (a.sujeto_tipo <> 'canal' OR c.origen = 'fuente')
                   AND a.valor COLLATE utf8mb4_unicode_ci = ?
             ) AS coincidencias
             ORDER BY prioridad, id IS NULL, id
             LIMIT 1",
            [$nombre, $nombre]
        );
    }

    public function afirmacion(int $id): ?array
    {
        return Database::consultarUno(
            "SELECT a.estado_evidencia,
                    COALESCE(f.es_simulada = 1 OR BINARY f.codigo LIKE 'DEMO-%'
                          OR BINARY c.codigo LIKE 'DEMO-%'
                          OR BINARY p.identificador LIKE 'DEMO-%', 0) AS simulado
             FROM afirmacion a
             JOIN fuente f ON f.id = a.fuente_id
             LEFT JOIN vinculo v ON a.sujeto_tipo = 'vinculo' AND v.id = a.sujeto_id
             LEFT JOIN canal ca ON a.sujeto_tipo = 'canal' AND ca.id = a.sujeto_id
             LEFT JOIN cargo c ON c.id = CASE a.sujeto_tipo
                 WHEN 'cargo' THEN a.sujeto_id WHEN 'vinculo' THEN v.cargo_id ELSE ca.cargo_id END
             LEFT JOIN persona p ON p.id = CASE a.sujeto_tipo
                 WHEN 'persona' THEN a.sujeto_id WHEN 'vinculo' THEN v.persona_id ELSE ca.persona_id END
             WHERE a.id = ?",
            [$id]
        );
    }

    /** Se invoca en la transacción que revalida el plan y confirma el expediente. */
    public function guardar(int $expedienteId, array $plan, string $aceptadoPor): void
    {
        $fechaHora = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
        Database::ejecutar(
            'INSERT INTO plan_r01 (expediente_id, json, fecha_hora, aceptado_por) VALUES (?, ?, ?, ?)',
            [
                $expedienteId,
                json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $fechaHora->format('Y-m-d H:i:s'),
                $aceptadoPor,
            ]
        );
        $planId = Database::ultimoId();
        $insertar = Database::conexion()->prepare(
            "INSERT INTO accion (expediente_id, plan_id, paso, responsable, cargo_id, canal_id, pertinencia,
                                 confianza_evidencia, citas, estado_accion, fecha_registro, es_sugerido_preverix)
             VALUES (?, ?, ?, 'Ejecutivo comercial', ?, ?, ?, ?, ?, 'pendiente', ?, ?)"
        );
        foreach ($plan['plan_r01'] as $paso) {
            $destino = trim($paso['cargo_o_canal']);
            $cargo = $this->cargo($destino);
            $canal = $cargo === null ? $this->canal($destino) : null;
            $insertar->execute([
                $expedienteId,
                $planId,
                $paso['accion'],
                $cargo['id'] ?? null,
                $canal['id'] ?? null,
                ucfirst($paso['pertinencia']),
                $paso['confianza'],
                implode(', ', $paso['afirmaciones_citadas']),
                $fechaHora->format('Y-m-d'),
                1, // Toda acción del plan es una propuesta, incluso con evidencia confirmada.
            ]);
        }
    }

    public function ultimo(int $expedienteId): ?array
    {
        return Database::consultarUno(
            'SELECT json, fecha_hora, aceptado_por FROM plan_r01
             WHERE expediente_id = ? ORDER BY fecha_hora DESC, id DESC LIMIT 1',
            [$expedienteId]
        );
    }
}
