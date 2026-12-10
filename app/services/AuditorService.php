<?php
declare(strict_types=1);

final class AuditorService
{
    public function auditar(): array
    {
        // Una lectura por auditoría. EXISTS evita contar dos veces una afirmación.
        $filas = Database::consultar(<<<'SQL'
            SELECT m.identificador, m.familia, m.nivel, m.aplica, m.consulta_es, m.consulta_en,
                   (SELECT COUNT(*) FROM cargo c
                    WHERE c.familia = m.familia AND c.nivel = m.nivel) AS n_cargos,
                   EXISTS (SELECT 1 FROM cargo c
                           WHERE c.familia = m.familia AND c.nivel = m.nivel
                             AND BINARY c.codigo LIKE 'DEMO-%') AS simulado,
                   COUNT(a.id) AS n_afirmaciones,
                   COUNT(CASE WHEN a.estado_evidencia IN ('confirmado_cliente', 'corroborado_independiente')
                                AND a.vigencia = 'vigente' THEN 1 END) AS n_confirmadas,
                   COUNT(CASE WHEN a.estado_evidencia IN ('reportado_tercero', 'declarado_profesional')
                              THEN 1 END) AS n_parciales,
                   COUNT(CASE WHEN a.estado_evidencia IN ('sugerido_preverix', 'pendiente_conflicto')
                              THEN 1 END) AS n_sugeridas
            FROM celda_matriz m
            LEFT JOIN afirmacion a ON a.es_historico = 0 AND (
                a.celda_id = m.id
                OR EXISTS (
                    SELECT 1 FROM cargo c
                    WHERE c.familia = m.familia AND c.nivel = m.nivel
                      AND (
                          (a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id)
                          OR EXISTS (
                              SELECT 1 FROM vinculo v
                              WHERE v.cargo_id = c.id
                                AND ((a.sujeto_tipo = 'persona' AND a.sujeto_id = v.persona_id)
                                  OR (a.sujeto_tipo = 'vinculo' AND a.sujeto_id = v.id))
                          )
                      )
                )
            )
            GROUP BY m.id, m.identificador, m.familia, m.nivel, m.aplica, m.consulta_es, m.consulta_en
            ORDER BY m.familia, m.nivel
            SQL);

        return $this->auditarFilas($filas);
    }

    /** Clasifica los conteos obtenidos de la consulta de auditoría. */
    public function auditarFilas(array $filas): array
    {
        $celdas = [];
        $vacios = [];
        foreach ($filas as $fila) {
            $estado = $this->estado($fila);
            $celda = [
                'identificador' => $fila['identificador'],
                'familia' => $fila['familia'],
                'nivel' => $fila['nivel'],
                'estado' => $estado,
                'n_cargos' => (int) $fila['n_cargos'],
                'n_afirmaciones' => (int) $fila['n_afirmaciones'],
                'simulado' => (bool) $fila['simulado'],
            ];

            $correccion = $this->correccion($estado, $fila);
            if ($correccion !== []) {
                $celda += $correccion;
                $vacios[] = $celda;
            }
            $celdas[] = $celda;
        }

        return [
            'fecha' => (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format(DATE_ATOM),
            'celdas' => $celdas,
            'vacios' => $vacios,
            'total_vacios' => count($vacios),
            'cierre' => $vacios === []
                ? 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.'
                : null,
        ];
    }

    private function estado(array $fila): string
    {
        $total = (int) $fila['n_afirmaciones'];
        return match (true) {
            !(bool) $fila['aplica'] => 'no_aplica',
            (int) $fila['n_confirmadas'] > 0 => 'con_evidencia_cliente',
            (int) $fila['n_parciales'] > 0 => 'evidencia_parcial',
            $total > 0 && $total === (int) $fila['n_sugeridas'] => 'solo_sugerida',
            default => 'sin_evidencia',
        };
    }

    private function correccion(string $estado, array $fila): array
    {
        [$motivo, $tarea] = match ($estado) {
            'sin_evidencia' => [
                'Las fuentes registradas no aportan evidencia válida para clasificar esta celda.',
                'Buscar en el portal de proveedores del cliente un documento vigente que identifique un cargo de esta familia y nivel.',
            ],
            'solo_sugerida' => [
                'Todas las afirmaciones registradas son sugerencias o están pendientes o en conflicto.',
                'Contrastar las afirmaciones con un organigrama o comunicado vigente del cliente y registrar la cita que las sustenta.',
            ],
            'evidencia_parcial' => [
                'Hay afirmaciones de terceros o de profesionales sin confirmación ni corroboración independiente vigente.',
                'Verificar las afirmaciones en un documento oficial reciente del cliente o corroborarlas con fuentes independientes.',
            ],
            default => [null, null],
        };
        if ($motivo === null) {
            return [];
        }

        foreach (['consulta_es' => 'español', 'consulta_en' => 'inglés'] as $campo => $idioma) {
            $consulta = trim($fila[$campo] ?? '');
            if ($consulta !== '') {
                $tarea .= " Usar la consulta en {$idioma} «{$consulta}».";
            }
        }

        return ['motivo' => $motivo, 'tarea_correctiva' => $tarea];
    }
}
