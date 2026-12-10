<?php
declare(strict_types=1);

/**
 * Lee las variables del archivo .env de la raíz del repositorio (Documento 4,
 * sección 3.3; enmienda E16). El .env NUNCA se sube a Git: se versiona solo
 * .env.example, sin claves reales.
 *
 * Formato: una variable por línea, CLAVE=valor. Se ignoran las líneas vacías
 * y las que empiezan con #. Las comillas que rodean el valor se quitan.
 */
final class Entorno
{
    /** @var array<string, string>|null */
    private static ?array $valores = null;

    public static function obtener(string $clave, string $porDefecto = ''): string
    {
        if (self::$valores === null) {
            $rutaExterna = getenv('PREVERIX_ENV_FILE');
            $archivo = $rutaExterna !== false && $rutaExterna !== ''
                ? $rutaExterna
                : dirname(APP_DIR) . '/.env';
            self::$valores = self::leer($archivo);
        }
        $valor = self::$valores[$clave] ?? '';
        return $valor !== '' ? $valor : $porDefecto;
    }

    /** @return array<string, string> */
    private static function leer(string $archivo): array
    {
        if (!is_file($archivo) || !is_readable($archivo)) {
            return [];
        }
        $valores = [];
        foreach (file($archivo, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = array_map('trim', explode('=', $linea, 2));
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $clave) !== 1) {
                continue;
            }
            if (strlen($valor) >= 2 && ($valor[0] === '"' || $valor[0] === "'") && $valor[-1] === $valor[0]) {
                $valor = substr($valor, 1, -1);
            }
            $valores[$clave] = $valor;
        }
        return $valores;
    }
}
