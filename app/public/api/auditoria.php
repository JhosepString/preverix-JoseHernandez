<?php
declare(strict_types=1);

ini_set('display_errors', '0');

define('APP_DIR', dirname(__DIR__, 2));
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo '{"error":"Método no permitido."}';
    exit;
}

try {
    $archivoConfig = APP_DIR . '/config.php';
    if (!is_file($archivoConfig)) {
        throw new RuntimeException('Falta app/config.php.');
    }
    require $archivoConfig;
    require APP_DIR . '/models/Database.php';
    require APP_DIR . '/services/AuditorService.php';

    echo json_encode((new AuditorService())->auditar(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('PREVERIX auditoría: ' . $error->getMessage());
    http_response_code(500);
    echo '{"error":"No se pudo ejecutar la auditoría."}';
}
