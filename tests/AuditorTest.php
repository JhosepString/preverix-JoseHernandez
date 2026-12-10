<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuditorTest extends TestCase
{
    public function testCeldaSinEvidenciaGeneraVacioConTarea(): void
    {
        $resultado = (new AuditorService())->auditarFilas([$this->fila('DEMO-M1')]);
        self::assertSame('sin_evidencia', $resultado['celdas'][0]['estado']);
        self::assertSame(1, $resultado['total_vacios']);
        self::assertStringContainsString('consulta en español', $resultado['vacios'][0]['tarea_correctiva']);
        self::assertNull($resultado['cierre']);
    }

    public function testCeldaSoloSugeridaConservaElVacio(): void
    {
        $resultado = (new AuditorService())->auditarFilas([$this->fila('DEMO-M1', sugeridas: 1)]);
        self::assertSame('solo_sugerida', $resultado['celdas'][0]['estado']);
        self::assertSame(1, $resultado['total_vacios']);
    }

    public function testCeldaConEvidenciaDelClienteQuedaCubierta(): void
    {
        $resultado = (new AuditorService())->auditarFilas([
            $this->fila('DEMO-M1', confirmadas: 1),
            $this->fila('DEMO-M2', parciales: 1),
        ]);
        self::assertSame('con_evidencia_cliente', $resultado['celdas'][0]['estado']);
        self::assertSame('evidencia_parcial', $resultado['celdas'][1]['estado']);
        self::assertSame(['DEMO-M2'], array_column($resultado['vacios'], 'identificador'));
    }

    public function testTodasLasCeldasCubiertasDevuelvenLaFraseTextual(): void
    {
        $resultado = (new AuditorService())->auditarFilas([
            $this->fila('DEMO-M1', confirmadas: 1),
            $this->fila('DEMO-M2', confirmadas: 1),
        ]);
        self::assertSame(0, $resultado['total_vacios']);
        self::assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.',
            $resultado['cierre']
        );
    }

    private function fila(string $id, int $confirmadas = 0, int $parciales = 0, int $sugeridas = 0): array
    {
        return [
            'identificador' => $id, 'familia' => 'contratos', 'nivel' => 'gerencia',
            'aplica' => 1, 'consulta_es' => 'organigrama DEMO', 'consulta_en' => '',
            'n_cargos' => 1, 'simulado' => 1,
            'n_afirmaciones' => $confirmadas + $parciales + $sugeridas,
            'n_confirmadas' => $confirmadas, 'n_parciales' => $parciales, 'n_sugeridas' => $sugeridas,
        ];
    }
}
