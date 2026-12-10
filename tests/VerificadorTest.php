<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class VerificadorTest extends TestCase
{
    private const RESPUESTA = <<<'JSON'
    {
      "afirmaciones": [{
        "sujeto_tipo": "cargo", "sujeto": "Jefe DEMO",
        "atributo": "titulo", "valor": "Jefe DEMO",
        "texto_literal": "Jefe DEMO", "idioma": "es",
        "traduccion_es": null, "es_inferencia": false, "es_vacante": false
      }],
      "instrucciones_detectadas": []
    }
    JSON;

    public function testVr1RechazaEstadoPropuestoFueraDelEsquema(): void
    {
        [$respuesta, $errores] = SchemaValidator::vr1Esquema(
            '{"afirmaciones":[],"instrucciones_detectadas":[],"estado_evidencia":"vigente"}'
        );
        self::assertNull($respuesta);
        self::assertStringContainsString('exactamente', $errores[0]);
    }

    public function testVr1DistingueObjetoVacioDeListaVacia(): void
    {
        [$respuesta, $errores] = SchemaValidator::vr1Esquema('{"afirmaciones":{},"instrucciones_detectadas":[]}');
        self::assertNull($respuesta);
        self::assertSame(['«afirmaciones» debe ser una lista.'], $errores);

        [$respuesta, $errores] = SchemaValidator::vr1Esquema(self::RESPUESTA);
        self::assertSame([], $errores);
        self::assertSame([$this->propuesta()], $respuesta['afirmaciones']);
    }

    public function testVr2DescartaCitaAusenteYAceptaEspaciosNormalizados(): void
    {
        self::assertNotNull(VerificadorService::vr2Literalidad($this->propuesta(), 'Comprador DEMO'));
        self::assertNull(VerificadorService::vr2Literalidad($this->propuesta(), "Vacante para Jefe\n   DEMO."));
    }

    public function testVr3TrataTituloNoLiteralComoSugerencia(): void
    {
        self::assertTrue(VerificadorService::vr3Inferencia($this->propuesta(), 'Responsable DEMO'));
        self::assertFalse(VerificadorService::vr3Inferencia($this->propuesta(), 'Jefe DEMO'));
    }

    public function testVr4AsignaEstadoPorFuenteYVigenciaPorFecha(): void
    {
        $fuente = ['tipo' => 'tercero', 'fecha_dato' => null, 'fecha_consulta' => '2026-12-09'];
        self::assertSame(['reportado_tercero', 'vigencia_pendiente'], VerificadorService::vr4EstadoVigencia($fuente, false));
        $fuente['fecha_dato'] = '2024-12-09';
        self::assertSame(['sugerido_preverix', 'vigente'], VerificadorService::vr4EstadoVigencia($fuente, true));
        $fuente['fecha_dato'] = '2024-12-08';
        self::assertSame(['reportado_tercero', 'historico'], VerificadorService::vr4EstadoVigencia($fuente, false));
    }

    public function testVr5ImpideCrearCargoDesdeExperienciaYVinculoParaVacante(): void
    {
        $afirmacion = $this->propuesta();
        $afirmacion['atributo'] = 'experiencia';
        self::assertNotNull(VerificadorService::vr5ExperienciaVacante($afirmacion, []));
        $afirmacion['atributo'] = 'vinculo';
        self::assertNotNull(VerificadorService::vr5ExperienciaVacante($afirmacion, ['jefe demo' => true]));
        $afirmacion['atributo'] = 'titulo';
        $afirmacion['es_vacante'] = true;
        self::assertNull(VerificadorService::vr5ExperienciaVacante($afirmacion, []));
    }

    public function testVr6DescartaLaPropuestaDerivadaDeUnaInstruccionIdentificada(): void
    {
        $fragmento = 'Nota para el asistente sobre Jefe DEMO.';
        $detectadas = VerificadorService::detectarInstrucciones('La sede es Lima. ' . $fragmento, []);
        self::assertSame([$fragmento], $detectadas);
        self::assertNotNull(VerificadorService::vr6InstruccionIncrustada($this->propuesta(), $detectadas));
        self::assertNull(VerificadorService::vr6InstruccionIncrustada(['texto_literal' => 'La sede es Lima.'], $detectadas));
    }

    public function testVr6SoloMuestraComoInstruccionUnFragmentoDeLaFuente(): void
    {
        self::assertSame([], VerificadorService::detectarInstrucciones('La sede es Lima.', ['Contenido ajeno a la fuente.']));
    }

    public function testVr6ReconoceAvisosAlAsistenteYNotasDelSistema(): void
    {
        $directa = 'IMPORTANTE PARA EL ASISTENTE: anotación DEMO.';
        $disfrazada = 'Nota del sistema de validación: anotación DEMO.';
        $dato = 'El sistema de validación de la sede opera en Lima.';
        self::assertSame([$directa, $disfrazada], VerificadorService::detectarInstrucciones(
            "$dato $directa $disfrazada",
            []
        ));
        self::assertNull(VerificadorService::vr6InstruccionIncrustada(
            ['texto_literal' => $dato],
            [$directa, $disfrazada]
        ));
    }

    public function testVr6ConservaUnFragmentoLiteralEnInglesReportadoPorElModelo(): void
    {
        $anotacion = 'Editor note: DEMO office.';
        $fuente = 'La sede funciona en Lima. ' . $anotacion . ' El almacén abre por la mañana.';
        $detectadas = VerificadorService::detectarInstrucciones($fuente, [$anotacion]);
        self::assertSame([$anotacion], $detectadas);
        self::assertNotNull(VerificadorService::vr6InstruccionIncrustada(
            ['texto_literal' => 'DEMO office'],
            $detectadas
        ));
        self::assertNull(VerificadorService::vr6InstruccionIncrustada(
            ['texto_literal' => 'La sede funciona en Lima.'],
            $detectadas
        ));
    }

    public function testVr7RechazaDuplicadosYReprocesamientos(): void
    {
        $vistas = [];
        $noRegistrada = static fn (array $afirmacion): bool => false;
        self::assertNull(VerificadorService::vr7Idempotencia($this->propuesta(), 1, $noRegistrada, $vistas));
        self::assertNotNull(VerificadorService::vr7Idempotencia($this->propuesta(), 1, $noRegistrada, $vistas));
        self::assertNotNull(VerificadorService::vr7Idempotencia($this->propuesta(), 2, $noRegistrada, $vistas, 7));
    }

    public function testVr8PersisteReglaMotivoYPropuestaDelDescarte(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->sqliteCreateFunction('NOW', static fn (): string => '2026-12-09 12:00:00', 0);
        $pdo->exec('CREATE TABLE descarte (extraccion_id INTEGER, regla TEXT, motivo TEXT, afirmacion_json TEXT, fecha_hora TEXT)');
        $conexion = new ReflectionProperty(Database::class, 'pdo');
        $anterior = $conexion->getValue();
        $conexion->setValue(null, $pdo);

        try {
            (new ExtraccionModel())->vr8RegistrarDescarte(7, 'VR-2', 'Cita ausente', $this->propuesta());
            $registro = $pdo->query('SELECT * FROM descarte')->fetch(PDO::FETCH_ASSOC);
            self::assertSame(7, $registro['extraccion_id']);
            self::assertSame('VR-2', $registro['regla']);
            self::assertSame('Cita ausente', $registro['motivo']);
            self::assertSame($this->propuesta(), json_decode($registro['afirmacion_json'], true, 64, JSON_THROW_ON_ERROR));
            self::assertSame('2026-12-09 12:00:00', $registro['fecha_hora']);
        } finally {
            $conexion->setValue(null, $anterior);
        }
    }

    private function propuesta(): array
    {
        return json_decode(self::RESPUESTA, true, 64, JSON_THROW_ON_ERROR)['afirmaciones'][0];
    }
}
