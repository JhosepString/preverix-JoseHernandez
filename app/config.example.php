<?php
/**
 * PREVERIX · plantilla de configuración (versionada, SIN valores reales).
 *
 * Uso: copiar este archivo como app/config.php (ignorado por Git) y
 * completar los valores de su entorno. Nunca suba app/config.php.
 */

// MySQL (aplicación PHP: lectura y escritura)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3307);
define('DB_NAME', 'preverix');
define('DB_USER', '');
define('DB_PASS', '');

// MySQL de solo lectura (servidor MCP, Día 4)
define('DB_USER_LECTURA', '');
define('DB_PASS_LECTURA', '');

// URL base de la aplicación (Laragon sirve Apache en el puerto 81)
define('BASE_URL', 'http://localhost:81/preverix-JoseHernandez/app/public/');

// Clave de la API de Gemini (desde el Día 4)
define('GEMINI_API_KEY', '');
