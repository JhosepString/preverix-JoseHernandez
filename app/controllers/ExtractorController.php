<?php
declare(strict_types=1);

require_once APP_DIR . '/services/ExtractorService.php';

/**
 * Pantalla «Extraer afirmaciones» (Documento 4, sección 2): el usuario elige
 * una fuente ya registrada, pega su texto y ve dos listas: lo aceptado, con
 * su estado, y lo descartado, con la regla que lo rechazó.
 */
final class ExtractorController
{
    public function mostrar(): void
    {
        $modelo = new ExtraccionModel();
        $datos = ['fuenteId' => 0, 'texto' => '', 'resultado' => null, 'error' => null];

        $celda = filter_var($_POST['celda'] ?? '', FILTER_VALIDATE_INT);
        $datos['celda'] = $celda;
        $datos['celdas'] = PresupuestoFuentes::celdas();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValido()) {
                http_response_code(400);
                $datos['error'] = 'La sesión expiró. Vuelva a enviar el formulario.';
            } else {
                $fuenteId = filter_var($_POST['fuente_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $texto = is_string($_POST['texto'] ?? null) ? $_POST['texto'] : '';
                $datos['fuenteId'] = $fuenteId === false ? 0 : $fuenteId;
                $datos['texto'] = $texto;
                $resultado = (new ExtractorService($modelo))->procesar($datos['fuenteId'], $texto, $celda === false ? null : $celda);
                $datos['error'] = $resultado['error'] ?? null;
                $datos['resultado'] = isset($resultado['extraccion_id']) ? $resultado : null;
            }
        }

        try {
            $prompt = ExtractorService::prompt()['version'];
        } catch (ModeloNoDisponible $e) {
            $prompt = null;
        }

        renderizar('extractor', $datos + [
            'fuentes'    => $modelo->fuentes(),
            'ultimas'    => $modelo->ultimas(),
            'prompt'     => $prompt,
            'proveedor'  => (new GeminiClient())->proveedor(),
            'consumidas' => PresupuestoGemini::consumidas(),
        ], 'Extraer afirmaciones');
    }
}
