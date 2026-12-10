<?php
declare(strict_types=1);

// Solo para una copia desechable de la semilla. Las respuestas son fijas.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('APP_DIR', dirname(__DIR__) . '/app');
require APP_DIR . '/config.php';
if (!str_starts_with(DB_NAME, 'preverix_r03_')) {
    throw new RuntimeException('Se requiere una base de ensayo nueva llamada preverix_r03_<nombre>.');
}
require APP_DIR . '/models/Database.php';
require APP_DIR . '/views/helpers.php';
require APP_DIR . '/services/ExtractorService.php';
require APP_DIR . '/controllers/ReporteController.php';
$_SESSION = [];

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) {
        throw new RuntimeException($mensaje);
    }
    echo "OK · $mensaje\n";
}

function reporte(): string
{
    ob_start();
    (new ReporteController())->mostrar();
    return ob_get_clean();
}

$llamadas = 0;
$servicio = new ExtractorService(new ExtraccionModel(), static function () use (&$llamadas): string {
    $llamadas++;
    return '{"afirmaciones":[],"instrucciones_detectadas":[]}';
});
foreach ([4, 5, 6, 6] as $fuente) {
    $resultado = $servicio->procesar($fuente, 'Texto DEMO sin afirmaciones.', 1);
    comprobar(isset($resultado['extraccion_id']), "Fuente $fuente procesada");
}
$rechazo = $servicio->procesar(9, 'Cuarta fuente DEMO.', 1);
comprobar(str_contains($rechazo['error'] ?? '', '3 fuentes') && $llamadas === 4, 'Cuarta fuente rechazada antes de llamar al modelo');
$html = reporte();
comprobar(str_contains($html, 'Parcial: presupuesto agotado') && str_contains($html, '3 fuentes distintas') && str_contains($html, 'Celdas pendientes'), 'Reporte parcial por celda');
for ($i = 4; $i < 20; $i++) {
    $servicio->procesar(9, 'Texto general DEMO.');
}
$rechazo = $servicio->procesar(9, 'Intento 21.');
comprobar(str_contains($rechazo['error'] ?? '', '20 llamadas') && $llamadas === 20 && PresupuestoGemini::consumidas() === 20, 'Llamada 21 bloqueada');
comprobar(str_contains(reporte(), '20 llamadas al modelo'), 'Reporte parcial por sesión');
$_SESSION = [];
$fallo = new ExtractorService(new ExtraccionModel(), static function (): string {
    throw new ModeloNoDisponible('Tiempo agotado en la prueba.', CURLE_OPERATION_TIMEDOUT);
});
$fallo->procesar(9, 'Texto DEMO.');
comprobar(PresupuestoGemini::consumidas() === 2 && str_contains(reporte(), 'Tiempo agotado en la prueba.'), 'Un reintento por tiempo agotado y motivo en el reporte');
