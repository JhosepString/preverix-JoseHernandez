<?php
declare(strict_types=1);

/**
 * Regla de vigencia del PMV (reglas-preverix.md, R-06.1–R-06.3).
 * Función pura: se ancla SOLO en la fecha de consulta de la fuente, nunca
 * en la fecha del día.
 *   - sin fecha del dato                          → vigencia_pendiente
 *   - fecha_dato >= fecha_consulta − 24 meses     → vigente (límite inclusivo)
 *   - fecha_dato anterior a ese límite            → historico
 */
final class VigenciaService
{
    public const MESES = 24;

    public static function calcular(?string $fechaDato, string $fechaConsulta): string
    {
        if ($fechaDato === null || $fechaDato === '') {
            return 'vigencia_pendiente';
        }
        // Fechas ISO AAAA-MM-DD: la comparación de texto equivale a la cronológica.
        return $fechaDato >= self::restarMeses($fechaConsulta, self::MESES) ? 'vigente' : 'historico';
    }

    /**
     * Resta meses sin desbordar: si el día no existe en el mes de llegada
     * (p. ej. 29 de febrero), se usa el último día de ese mes.
     */
    public static function restarMeses(string $fecha, int $meses): string
    {
        [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));
        $total = $anio * 12 + ($mes - 1) - $meses;
        $anioNuevo = intdiv($total, 12);
        $mesNuevo = $total % 12 + 1;
        $diasDelMes = (int) date('t', mktime(0, 0, 0, $mesNuevo, 1, $anioNuevo));
        return sprintf('%04d-%02d-%02d', $anioNuevo, $mesNuevo, min($dia, $diasDelMes));
    }
}
