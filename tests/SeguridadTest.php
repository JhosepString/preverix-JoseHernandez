<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SeguridadTest extends TestCase
{
    public function testLaVistaNoPublicaLaRespuestaInvalidaNiSuDetalleInterno(): void
    {
        require_once APP_DIR . '/services/ExtractorService.php';
        if (!defined('BASE_URL')) {
            define('BASE_URL', 'http://127.0.0.1/');
        }
        $fuentes = $ultimas = $celdas = [];
        $celda = false;
        $fuenteId = $consumidas = 0;
        $texto = '';
        $error = null;
        $prompt = 'v3';
        $proveedor = 'DEMO';
        $resultado = [
            'extraccion_id' => 7, 'propuestas' => 0, 'aceptadas' => [], 'intentos' => 2,
            'prompt_version' => 'v3', 'instrucciones' => [],
            'descartes' => [[
                'regla' => 'VR-1',
                'motivo' => 'Detalle interno DEMO',
                'afirmacion_json' => '{"atributo":"Texto privado DEMO","valor":"Valor privado DEMO"}',
            ]],
        ];

        ob_start();
        try {
            require APP_DIR . '/views/extractor.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        self::assertStringContainsString('Respuesta inválida.', $html);
        self::assertStringNotContainsString('Detalle interno DEMO', $html);
        self::assertStringNotContainsString('Texto privado DEMO', $html);
        self::assertStringNotContainsString('Valor privado DEMO', $html);
    }

    public function testEscapaMarcadoInerteYComillasEnVistas(): void
    {
        self::assertSame('&lt;b&gt;DEMO &amp; &quot;texto&quot;&lt;/b&gt;', e('<b>DEMO & "texto"</b>'));
    }
}
