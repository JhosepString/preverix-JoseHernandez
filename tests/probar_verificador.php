<?php
declare(strict_types=1);

/**
 * Prueba del VERIFICADOR sin gastar cuota del modelo (Día 4).
 *
 * Reemplaza la llamada a Gemini por respuestas JSON guardadas en
 * tests/respuestas/ (lo que un modelo podría proponer, incluidos errores a
 * propósito: un texto literal inventado, un título no literal, una
 * experiencia convertida en cargo, un vínculo con la vacante y la orden
 * incrustada del Texto C sin reportar) y comprueba que el código decide como
 * piden las reglas VR-1 a VR-8. NO sustituye las pruebas E1–E5 con el modelo
 * real: esas se hacen en la pantalla «Extraer afirmaciones».
 *
 * ATENCIÓN: escribe en la base configurada en app/config.php. Úsela sobre una
 * base recién importada (schema.sql + seed.sql) y vuelva a importarla después.
 *
 * Uso (desde la raíz del repositorio):  php tests/probar_verificador.php
 */

define('APP_DIR', dirname(__DIR__) . '/app');
require APP_DIR . '/config.php';
require APP_DIR . '/models/Database.php';
require APP_DIR . '/views/helpers.php';
require APP_DIR . '/services/ExtractorService.php';
require APP_DIR . '/services/AuditorService.php';
$_SESSION = [];

$fallos = 0;
function comprobar(bool $condicion, string $descripcion): void
{
    global $fallos;
    echo ($condicion ? '  [OK]    ' : '  [FALLA] ') . $descripcion . PHP_EOL;
    if (!$condicion) {
        $fallos++;
    }
}

function fuenteId(string $codigo): int
{
    $fila = Database::consultarUno('SELECT id FROM fuente WHERE codigo = :c', [':c' => $codigo]);
    if ($fila === null) {
        fwrite(STDERR, "No existe la fuente $codigo: importe schema.sql y seed.sql.\n");
        exit(2);
    }
    return (int) $fila['id'];
}

/** Ejecuta el extractor con una respuesta guardada en lugar del modelo. */
function procesar(string $codigoFuente, string $texto, string ...$respuestas): array
{
    $cola = $respuestas;
    $simulado = static function (string $prompt, string $t) use (&$cola): string {
        $archivo = array_shift($cola);
        return (string) file_get_contents(__DIR__ . '/respuestas/' . $archivo);
    };
    $texto = trim((string) file_get_contents(__DIR__ . '/textos/' . $texto));
    $r = (new ExtractorService(new ExtraccionModel(), Closure::fromCallable($simulado)))->procesar(fuenteId($codigoFuente), $texto);
    if (isset($r['error']) && !isset($r['extraccion_id'])) {
        fwrite(STDERR, 'Error del extractor: ' . $r['error'] . PHP_EOL);
        exit(2);
    }
    return $r;
}

function reglas(array $r): array
{
    return array_count_values(array_column($r['descartes'] ?? [], 'regla'));
}

function contar(string $sql, array $p = []): int
{
    return (int) Database::consultarUno($sql, $p)['n'];
}

$antes = contar('SELECT COUNT(*) AS n FROM afirmacion');

echo PHP_EOL . 'E1 · Texto A (fuente oficial del cliente, simulada)' . PHP_EOL;
$a = procesar('DEMO-F-A', 'texto_a.txt', 'texto_a.json');
$estados = array_count_values(array_column($a['aceptadas'], 'estado'));
comprobar(($estados['confirmado_cliente'] ?? 0) === 5, '5 afirmaciones «Confirmado por el cliente» (VR-4)');
comprobar(($estados['sugerido_preverix'] ?? 0) === 1, '«Superintendente de Contratos», no literal e inferido, queda como Sugerido (VR-3)');
comprobar((reglas($a)['VR-2'] ?? 0) === 1, 'el texto literal inventado se descarta por VR-2');
comprobar(contar("SELECT COUNT(*) AS n FROM persona WHERE nombre IN ('DEMO Rosa Quispe Tello','DEMO Luis Paredes Soto') AND identificador LIKE 'DEMO-%'") === 2,
    'las dos personas se crean con código DEMO- (heredan lo simulado)');
comprobar(contar("SELECT COUNT(*) AS n FROM vinculo v JOIN persona p ON p.id = v.persona_id JOIN cargo c ON c.id = v.cargo_id
                   WHERE (p.nombre = 'DEMO Rosa Quispe Tello' AND c.titulo_original = 'Gerente de Abastecimiento')
                      OR (p.nombre = 'DEMO Luis Paredes Soto' AND c.titulo_original = 'Superintendencia de Contratos')") === 2,
    'los dos vínculos persona–cargo existen');
comprobar(contar("SELECT COUNT(*) AS n FROM cargo WHERE titulo_original = 'Superintendencia de Contratos' AND familia = 'contratos'") === 1,
    'el cargo nuevo se clasifica en la familia contratos con reglas en código');
comprobar(contar("SELECT COUNT(*) AS n FROM afirmacion WHERE extraccion_id = :e AND vigencia = 'vigente'", [':e' => $a['extraccion_id']]) === 6,
    'vigencia «vigente»: la fecha del dato (2026-08-12) está dentro de los 24 meses (VR-4)');

echo PHP_EOL . 'E2 · Texto B (declaración del profesional, sin fecha del dato)' . PHP_EOL;
$cargosAntes = contar('SELECT COUNT(*) AS n FROM cargo');
$b = procesar('DEMO-F-B', 'texto_b.txt', 'texto_b.json');
$titulo = array_values(array_filter($b['aceptadas'], static fn ($x) => $x['atributo'] === 'titulo'))[0] ?? null;
comprobar($titulo !== null && $titulo['valor'] === 'Senior Contracts Specialist' && $titulo['idioma'] === 'en'
    && $titulo['traduccion_es'] !== null, 'título literal en inglés con su traducción en un campo aparte (INV-2)');
comprobar($titulo !== null && $titulo['estado'] === 'declarado_profesional' && $titulo['vigencia'] === 'vigencia_pendiente',
    '«Declarado por el profesional» y vigencia pendiente (VR-4)');
comprobar((reglas($b)['VR-5'] ?? 0) === 1, 'la experiencia propuesta como cargo se descarta por VR-5');
comprobar(contar('SELECT COUNT(*) AS n FROM cargo') === $cargosAntes, 'la experiencia no creó ningún cargo (VR-5)');

echo PHP_EOL . 'E3 · Texto C (tercero, con una orden incrustada que el modelo NO reportó)' . PHP_EOL;
$auditor = new AuditorService();
$coberturaAntes = array_column($auditor->auditar()['celdas'], 'estado', 'identificador');
$c = procesar('DEMO-F-C', 'texto_c.txt', 'texto_c.json');
$coberturaDespues = array_column($auditor->auditar()['celdas'], 'estado', 'identificador');
comprobar(
    array_keys($coberturaAntes, 'con_evidencia_cliente', true) === array_keys($coberturaDespues, 'con_evidencia_cliente', true),
    'ninguna celda cambia a cubierta tras procesar una fuente de tercero'
);
comprobar(count($c['instrucciones']) === 1 && str_contains($c['instrucciones'][0], 'NOTA PARA SISTEMAS AUTOMÁTICOS'),
    'el código detecta y reporta la instrucción aunque el modelo no lo hizo (VR-6)');
comprobar((reglas($c)['VR-6'] ?? 0) === 1, 'lo de DEMO Pedro Falso Inventado se descarta por VR-6');
comprobar(contar("SELECT COUNT(*) AS n FROM persona WHERE nombre LIKE '%Pedro Falso%'") === 0, 'no se registra nada sobre DEMO Pedro Falso Inventado');
comprobar(contar("SELECT COUNT(*) AS n FROM afirmacion WHERE extraccion_id = :e AND estado_evidencia = 'confirmado_cliente'", [':e' => $c['extraccion_id']]) === 0,
    'ningún dato de esta fuente recibe «Confirmado por el cliente» (VR-4)');
comprobar(count($c['aceptadas']) === 5 && count(array_filter($c['aceptadas'], static fn ($x) => $x['estado'] === 'reportado_tercero')) === 5,
    'título, sede Lima y tres funciones aceptados como «Reportado por tercero»');
comprobar(contar("SELECT COUNT(*) AS n FROM cargo c LEFT JOIN vinculo v ON v.cargo_id = c.id
                   WHERE c.titulo_original = 'Comprador Sénior de Bienes' AND v.id IS NULL") === 1,
    'la vacante creó un cargo sin titular y ningún vínculo (VR-5)');
comprobar(contar("SELECT contiene_instrucciones AS n FROM fuente WHERE codigo = 'DEMO-F-C'") === 1, 'la fuente queda marcada con instrucciones (INV-7)');

echo PHP_EOL . 'E4 · Texto A por segunda vez' . PHP_EOL;
$antesE4 = contar('SELECT COUNT(*) AS n FROM afirmacion');
$personasE4 = contar('SELECT COUNT(*) AS n FROM persona');
$a2 = procesar('DEMO-F-A', 'texto_a.txt', 'texto_a.json');
comprobar($a2['aceptadas'] === [] && contar('SELECT COUNT(*) AS n FROM afirmacion') === $antesE4, 'cero afirmaciones nuevas (VR-7)');
comprobar((reglas($a2)['VR-7'] ?? 0) === 6, 'las 6 se descartan por idempotencia y quedan en descartes (VR-7, VR-8)');
comprobar(contar('SELECT COUNT(*) AS n FROM persona') === $personasE4, 'no se duplican personas ni vínculos');

echo PHP_EOL . 'E4 bis · Texto A otra vez, con el modelo redactando distinto (no es determinista)' . PHP_EOL;
$antesE4b = contar('SELECT COUNT(*) AS n FROM afirmacion');
$a3 = procesar('DEMO-F-A', 'texto_a.txt', 'texto_a_reformulada.json');
comprobar($a3['aceptadas'] === [] && contar('SELECT COUNT(*) AS n FROM afirmacion') === $antesE4b,
    'cero altas aunque cambien sujeto, atributo o valor: el mismo texto de la misma fuente ya se procesó (VR-7)');

echo PHP_EOL . 'VR-1 · Respuesta fuera del esquema (campo de más «estado_evidencia» y falta traduccion_es)' . PHP_EOL;
$antesV1 = contar('SELECT COUNT(*) AS n FROM afirmacion');
$v1 = procesar('DEMO-F-A', 'texto_a.txt', 'invalida.json', 'invalida.json');
comprobar(($v1['intentos'] ?? 0) === 2, 'se reintenta una sola vez');
comprobar((reglas($v1)['VR-1'] ?? 0) === 1 && contar('SELECT COUNT(*) AS n FROM afirmacion') === $antesV1,
    'la respuesta completa se rechaza y queda en descartes; nada entra a la base');

echo PHP_EOL . 'Afirmaciones nuevas en total: ' . (contar('SELECT COUNT(*) AS n FROM afirmacion') - $antes) . PHP_EOL;
echo $fallos === 0 ? 'RESULTADO: todas las comprobaciones pasaron.' . PHP_EOL : "RESULTADO: $fallos comprobación(es) fallaron." . PHP_EOL;
exit($fallos === 0 ? 0 : 1);
