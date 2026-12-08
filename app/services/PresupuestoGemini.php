<?php
declare(strict_types=1);

/**
 * Presupuesto determinista de llamadas al modelo (R-03, AD-8): 20 llamadas por
 * sesión, contadas en la tabla sesion_gemini. Se consume ANTES de enviar: todo
 * intento iniciado cuenta, incluido el reintento de VR-1 y los que fallan.
 */
final class PresupuestoGemini
{
    public const LIMITE = 20;

    /** Consume una llamada o lanza ModeloNoDisponible si ya se usaron las 20. */
    public static function consumir(string $promptVersion): void
    {
        $id = self::sesionId($promptVersion);
        $fila = Database::consultarUno('SELECT llamadas_consumidas FROM sesion_gemini WHERE id = :id', [':id' => $id]);
        if ($fila === null || (int) $fila['llamadas_consumidas'] >= self::LIMITE) {
            throw new ModeloNoDisponible('Presupuesto de ' . self::LIMITE . ' llamadas agotado en esta sesión.');
        }
        Database::ejecutar(
            'UPDATE sesion_gemini SET llamadas_consumidas = llamadas_consumidas + 1 WHERE id = :id',
            [':id' => $id]
        );
    }

    /** Llamadas consumidas en la sesión actual (consultable, R-03.7). */
    public static function consumidas(): int
    {
        $id = $_SESSION['sesion_gemini_id'] ?? null;
        if (!is_int($id)) {
            return 0;
        }
        $fila = Database::consultarUno('SELECT llamadas_consumidas FROM sesion_gemini WHERE id = :id', [':id' => $id]);
        return $fila !== null ? (int) $fila['llamadas_consumidas'] : 0;
    }

    private static function sesionId(string $promptVersion): int
    {
        $id = $_SESSION['sesion_gemini_id'] ?? null;
        if (is_int($id) && Database::consultarUno('SELECT id FROM sesion_gemini WHERE id = :id', [':id' => $id]) !== null) {
            return $id;
        }
        Database::ejecutar(
            'INSERT INTO sesion_gemini (fecha_hora_inicio, llamadas_consumidas, prompt_version) VALUES (NOW(), 0, :v)',
            [':v' => mb_substr($promptVersion, 0, 20)]
        );
        $_SESSION['sesion_gemini_id'] = Database::ultimoId();
        return $_SESSION['sesion_gemini_id'];
    }
}
