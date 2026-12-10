<?php
declare(strict_types=1);

/**
 * PREVERIX · único punto de entrada web.
 * Enrutador simple por parámetro: index.php?r=<ruta>
 * Solo se aceptan las rutas de la lista blanca $rutas.
 */

define('APP_DIR', dirname(__DIR__));

ini_set('display_errors', '0');
try {
    $archivoConfig = APP_DIR . '/config.php';
    if (!is_file($archivoConfig)) {
        throw new RuntimeException('Falta la configuración de la aplicación.');
    }
    require $archivoConfig;
} catch (Throwable $error) {
    error_log('PREVERIX configuración: ' . $error->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'La aplicación no está disponible en este momento.';
    exit;
}
require APP_DIR . '/models/Database.php';
require APP_DIR . '/views/helpers.php';

date_default_timezone_set('America/Lima');
session_start();

// ruta => [título, controlador, método]
$rutas = [
    'inicio'     => ['Inicio', null, null],
    'expediente' => ['P1 · Ficha de expediente', 'ExpedienteController', 'mostrar'],
    'directorio' => ['P2 · Directorio', 'DirectorioController', 'mostrar'],
    'detalle'    => ['P3 · Detalle con evidencia', 'EvidenciaController', 'detalle'],
    'afirmacion' => ['P4 · Registrar o corregir afirmación', 'EvidenciaController', 'formulario'],
    'mapa'       => ['Mapa familia × nivel', 'MapaController', 'mostrar'],
    'plan'       => ['Importar plan', 'PlanController', 'mostrar'],
    'reporte'    => ['Reporte R01', 'ReporteController', 'mostrar'],
    'extraer'    => ['Extraer afirmaciones', 'ExtractorController', 'mostrar'],
];

$ruta = $_GET['r'] ?? 'inicio';
if (!is_string($ruta) || !isset($rutas[$ruta])) {
    http_response_code(404);
    renderizar('error', ['mensaje' => 'La página solicitada no existe.'], 'No encontrada');
    exit;
}

[$titulo, $controlador, $metodo] = $rutas[$ruta];

try {
    if ($controlador === null) {
        // Inicio: comprobación de conexión y conteo de tablas (SQL constante).
        $conteos = [];
        try {
            $filas = Database::consultar(
                "SELECT 'organizacion' AS tabla, COUNT(*) AS n FROM organizacion
                 UNION ALL SELECT 'fuente', COUNT(*) FROM fuente
                 UNION ALL SELECT 'cargo', COUNT(*) FROM cargo
                 UNION ALL SELECT 'persona', COUNT(*) FROM persona
                 UNION ALL SELECT 'vinculo', COUNT(*) FROM vinculo
                 UNION ALL SELECT 'expediente', COUNT(*) FROM expediente
                 UNION ALL SELECT 'celda_matriz', COUNT(*) FROM celda_matriz
                 UNION ALL SELECT 'afirmacion', COUNT(*) FROM afirmacion
                 UNION ALL SELECT 'accion', COUNT(*) FROM accion"
            );
            foreach ($filas as $fila) {
                $conteos[$fila['tabla']] = (int) $fila['n'];
            }
            $conectado = true;
        } catch (PDOException $error) {
            error_log('PREVERIX conexión: ' . $error->getMessage());
            $conectado = false;
        }
        renderizar('inicio', ['conectado' => $conectado, 'conteos' => $conteos], $titulo);
        exit;
    }

    $archivoControlador = APP_DIR . '/controllers/' . $controlador . '.php';
    if (!is_file($archivoControlador)) {
        renderizar('pendiente', ['pantalla' => $titulo], $titulo);
        exit;
    }
    require $archivoControlador;
    (new $controlador())->$metodo();
} catch (Throwable $error) {
    // Sin detalles internos en pantalla; el detalle va al registro de PHP.
    error_log('PREVERIX: ' . $error->getMessage());
    http_response_code(500);
    renderizar('error', ['mensaje' => 'Ocurrió un error inesperado. Inténtelo de nuevo.'], 'Error');
}
