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

// URL base de la aplicación (Laragon sirve Apache en el puerto 81)
define('BASE_URL', 'http://localhost:81/preverix-JoseHernandez/app/public/');

// Día 4 (enmienda E16): la clave de la API del modelo y las credenciales de
// solo lectura del servidor MCP NO van aquí: van en el archivo .env de la raíz
// (copiar .env.example como .env), como exige el Documento 4.
