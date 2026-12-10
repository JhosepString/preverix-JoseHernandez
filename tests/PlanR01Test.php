<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PlanR01Test extends TestCase
{
    private const PLAN_VALIDO = <<<'JSON'
    {
      "plan_r01": [
        {"paso":1,"accion":"Verificar el registro y la categoría FRP.","cargo_o_canal":"DEMO-C01","pertinencia":"alta","confianza":"reportado_tercero","afirmaciones_citadas":["AF-1"],"es_verificacion":true,"simulado":true},
        {"paso":2,"accion":"Verificar el interlocutor institucional.","cargo_o_canal":"DEMO-C01","pertinencia":"media","confianza":"reportado_tercero","afirmaciones_citadas":["AF-1"],"es_verificacion":true,"simulado":true},
        {"paso":3,"accion":"Preparar la presentación técnica.","cargo_o_canal":"DEMO-C01","pertinencia":"alta","confianza":"reportado_tercero","afirmaciones_citadas":["AF-1"],"es_verificacion":true,"simulado":true},
        {"paso":4,"accion":"Consultar el proceso de evaluación.","cargo_o_canal":"DEMO-C01","pertinencia":"media","confianza":"reportado_tercero","afirmaciones_citadas":["AF-1"],"es_verificacion":true,"simulado":true},
        {"paso":5,"accion":"Verificar el procedimiento de solicitud de cotización.","cargo_o_canal":"DEMO-C01","pertinencia":"alta","confianza":"reportado_tercero","afirmaciones_citadas":["AF-1"],"es_verificacion":true,"simulado":true}
      ],
      "vacios_que_limitan_el_plan":["Categoría FRP pendiente de verificación."],
      "advertencia":"El plan no garantiza una solicitud de cotización."
    }
    JSON;

    public function testAceptaPlanValidoConCincoPasosYCitas(): void
    {
        [$plan, $errores] = $this->validador()->validar(self::PLAN_VALIDO);
        self::assertSame([], $errores);
        self::assertCount(5, $plan['plan_r01']);
        self::assertSame(['AF-1'], $plan['plan_r01'][0]['afirmaciones_citadas']);
    }

    public function testRechazaPasoSinCita(): void
    {
        $json = json_decode(self::PLAN_VALIDO, true, 64, JSON_THROW_ON_ERROR);
        $json['plan_r01'][1]['afirmaciones_citadas'] = [];
        [$plan, $errores] = $this->validador()->validar(json_encode($json, JSON_THROW_ON_ERROR));
        self::assertNull($plan);
        self::assertSame(['Paso 2: afirmaciones_citadas debe ser una lista no vacía de códigos.'], $errores);
    }

    public function testRechazaNivelDePertinenciaComoConfianza(): void
    {
        $json = json_decode(self::PLAN_VALIDO, true, 64, JSON_THROW_ON_ERROR);
        $json['plan_r01'][2]['confianza'] = 'alta';
        [$plan, $errores] = $this->validador()->validar(json_encode($json, JSON_THROW_ON_ERROR));
        self::assertNull($plan);
        self::assertSame(['Paso 3: confianza debe coincidir con el estado de evidencia de la primera afirmación AF citada.'], $errores);
    }

    public function testRechazaDestinoPersonalQueNoEsUnCanalOficialRegistrado(): void
    {
        $json = json_decode(self::PLAN_VALIDO, true, 64, JSON_THROW_ON_ERROR);
        $json['plan_r01'][0]['cargo_o_canal'] = 'Canal personal DEMO';
        [$plan, $errores] = $this->validador()->validar(json_encode($json, JSON_THROW_ON_ERROR));
        self::assertNull($plan);
        self::assertSame(['Paso 1: cargo_o_canal debe identificar un cargo existente o un canal oficial registrado.'], $errores);
    }

    private function validador(): PlanValidator
    {
        $lectura = $this->createStub(PlanEvidenceLookup::class);
        $lectura->method('cargo')->willReturnMap([['DEMO-C01', ['id' => 1, 'codigo' => 'DEMO-C01']]]);
        $lectura->method('afirmacion')->willReturnMap([[1, ['estado_evidencia' => 'reportado_tercero', 'simulado' => 1]]]);
        return new PlanValidator($lectura);
    }
}
