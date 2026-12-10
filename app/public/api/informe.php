<?php
declare(strict_types=1);

ini_set('display_errors', '0');

define('APP_DIR', dirname(__DIR__, 2));
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function errorInforme(int $estado, string $mensaje): never
{
    http_response_code($estado);
    echo json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    errorInforme(405, 'Método no permitido.');
}

try {
    require APP_DIR . '/services/Entorno.php';
    $token = Entorno::obtener('N8N_TOKEN');
    if ($token === '') {
        errorInforme(503, 'La recepción de informes no está configurada.');
    }
    if (!hash_equals($token, $_SERVER['HTTP_X_PREVERIX_TOKEN'] ?? '')) {
        errorInforme(401, 'Token de informe ausente o inválido.');
    }

    $cuerpo = json_decode((string) file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    if (!$cuerpo instanceof stdClass) {
        errorInforme(400, 'El cuerpo debe ser un objeto JSON.');
    }

    require APP_DIR . '/views/helpers.php';
    $resumen = $cuerpo->resumen ?? null;
    if (!is_string($resumen) || limpiarTexto($resumen) === '' || mb_strlen($resumen, 'UTF-8') > 1000) {
        errorInforme(400, 'resumen debe ser un texto no vacío de hasta 1000 caracteres.');
    }
    $totalVacios = $cuerpo->total_vacios ?? null;
    if (!is_int($totalVacios) || $totalVacios < 0 || $totalVacios > 2147483647) {
        errorInforme(400, 'total_vacios debe ser un entero entre 0 y 2147483647.');
    }

    $archivoConfig = APP_DIR . '/config.php';
    if (!is_file($archivoConfig)) {
        throw new RuntimeException('Falta app/config.php.');
    }
    require $archivoConfig;
    require APP_DIR . '/models/Database.php';
    require APP_DIR . '/models/InformeAuditoriaModel.php';

    $id = (new InformeAuditoriaModel())->guardar($resumen, $totalVacios);
    echo json_encode(['ok' => true, 'id' => $id], JSON_THROW_ON_ERROR);
} catch (JsonException) {
    errorInforme(400, 'El cuerpo debe contener JSON válido.');
} catch (Throwable $error) {
    error_log('PREVERIX informe: ' . $error->getMessage());
    errorInforme(500, 'No se pudo guardar el informe.');
}
