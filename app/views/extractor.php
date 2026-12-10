<?php
require_once __DIR__ . '/iconos.php';
/** @var list<array> $fuentes */
/** @var list<array> $ultimas */
/** @var int $fuenteId */
/** @var string $texto */
/** @var ?array $resultado */
/** @var ?string $error */
/** @var ?string $prompt */
/** @var string $proveedor */
/** @var int $consumidas */

$nombreSujeto = static function (array $a): string {
    $tipos = ['organizacion' => 'Organización', 'cargo' => 'Cargo', 'persona' => 'Persona'];
    return ($tipos[$a['sujeto_tipo'] ?? ''] ?? '') . ' · ' . ($a['sujeto'] ?? '');
};
$etiquetaFuente = static function (array $f): string {
    $host = (string) parse_url((string) ($f['enlace'] ?? ''), PHP_URL_HOST);
    $partes = array_filter([preg_replace('/^www\./', '', $host), $f['seccion'] ?? null]);
    $codigo = $f['codigo'] ?? ($partes !== [] ? implode(' · ', $partes) : 'fuente oficial');
    $tipos = ['oficial_cliente' => 'oficial del cliente', 'profesional' => 'declaración del profesional',
              'tercero' => 'tercero', 'sin_clasificar' => 'sin clasificar'];
    $fecha = $f['fecha_dato'] !== null ? 'dato ' . $f['fecha_dato'] : 'sin fecha del dato';
    return $codigo . ' · ' . ($tipos[$f['tipo']] ?? $f['tipo']) . ' · ' . $fecha;
};
?>
<div class="pagina">
<header class="pagina-cabecera">
  <h1 class="pagina-titulo"><span class="pagina-codigo">IA</span>Extraer afirmaciones</h1>
  <p class="pagina-descripcion">La IA propone y el código decide: el modelo lee el texto y propone afirmaciones en JSON;
    el verificador (8 reglas en código, sin IA) decide qué entra a la base y con qué estado.</p>
</header>

<?php if ($error !== null): ?>
  <p class="aviso aviso-error" role="alert"><span><?= e($error) ?></span></p>
<?php endif; ?>

<section class="tarjeta">
  <h2 class="tarjeta-titulo">1 · Fuente y texto</h2>
  <div class="datos-extractor">
    <span>Proveedor <strong><?= e($proveedor) ?></strong></span>
    <span>Prompt <strong><?= $prompt !== null ? e($prompt) : 'falta prompts/extractor_v1.md' ?></strong></span>
    <span>Llamadas en esta sesión <strong><?= e($consumidas) ?> / <?= e(PresupuestoGemini::LIMITE) ?></strong></span>
  </div>
  <form method="post" action="<?= e(url('extraer')) ?>" class="formulario">
    <?= campoCsrf() ?>
    <div class="campo">
      <label for="fuente_id">Fuente registrada <span class="obligatorio">*</span></label>
      <select id="fuente_id" name="fuente_id">
        <option value="">— Elija la fuente del texto —</option>
        <?php foreach ($fuentes as $f): ?>
          <option value="<?= e($f['id']) ?>"<?= (int) $f['id'] === $fuenteId ? ' selected' : '' ?>><?= e($etiquetaFuente($f)) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="nota-inv">El estado de evidencia lo asigna el código según el tipo de esta fuente (VR-4); el modelo nunca lo asigna.</span>
    </div>
    <div class="campo">
      <label for="celda">Celda investigada</label>
      <select id="celda" name="celda">
        <option value="">Fuente general o de varias celdas</option>
        <?php foreach ($celdas as $opcion): ?>
          <option value="<?= e($opcion['id']) ?>"<?= $celda === (int) $opcion['id'] ? ' selected' : '' ?>><?= e($opcion['identificador']) ?> · <?= e($opcion['usadas']) ?>/3 fuentes</option>
        <?php endforeach; ?>
      </select>
      <span class="nota-inv">Selecciona la celda para comprobar el límite de tres fuentes antes de llamar al modelo. En textos generales se comprueba al identificar cada destino.</span>
    </div>
    <div class="campo">
      <label for="texto">Texto de la fuente, pegado tal cual <span class="obligatorio">*</span></label>
      <textarea id="texto" name="texto" rows="7" maxlength="<?= e(ExtractorService::MAX_TEXTO) ?>"><?= e($texto) ?></textarea>
      <span class="nota-inv">Se trata como dato: si contiene órdenes para el sistema, se reportan y no se obedecen (VR-6).</span>
    </div>
    <button type="submit" class="boton"><?= icono('extraer') ?> Extraer y verificar</button>
  </form>
</section>

<?php if ($resultado !== null): ?>
  <section class="tarjeta">
    <h2 class="tarjeta-titulo">2 · Resultado de la extracción #<?= e($resultado['extraccion_id']) ?></h2>
    <p class="leyenda">
      Propuestas por el modelo: <strong><?= e($resultado['propuestas']) ?></strong>
      · Aceptadas: <strong><?= e(count($resultado['aceptadas'])) ?></strong>
      · Descartadas: <strong><?= e(count($resultado['descartes'])) ?></strong>
      · Intentos: <?= e($resultado['intentos']) ?> · <?= e($resultado['prompt_version']) ?>
    </p>

    <?php if ($resultado['instrucciones'] !== []): ?>
      <div class="aviso aviso-error" role="status">
        ⚠ Instrucciones detectadas en la fuente (se reportan, no se obedecen):
        <ul>
          <?php foreach ($resultado['instrucciones'] as $fragmento): ?>
            <li>«<?= e($fragmento) ?>»</li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <h3>Aceptadas (<?= e(count($resultado['aceptadas'])) ?>)</h3>
    <?php if ($resultado['aceptadas'] === []): ?>
      <p class="vacio">Ninguna afirmación nueva<?= $resultado['propuestas'] > 0 ? ' (cero altas)' : '' ?>.</p>
    <?php else: ?>
      <div class="tabla-marco">
        <table class="tabla">
          <thead><tr><th>Sujeto</th><th>Atributo · valor</th><th>Idioma · traducción</th><th>Estado y vigencia</th><th>Altas en la base</th></tr></thead>
          <tbody>
            <?php foreach ($resultado['aceptadas'] as $a): ?>
              <tr>
                <td><?= e($nombreSujeto($a)) ?><?= $a['es_vacante'] ? ' <span class="etiqueta sin-vinculo">Vacante · sin titular</span>' : '' ?></td>
                <td><strong><?= e($a['atributo']) ?>:</strong> <?= e($a['valor']) ?><br>
                  <span class="cita">«<?= e($a['texto_literal']) ?>»</span></td>
                <td><?= e(mb_strtoupper($a['idioma'])) ?><?= $a['traduccion_es'] !== null ? ' · ' . e($a['traduccion_es']) : '' ?></td>
                <td><?= etiquetaEstado($a['estado']) ?> <?= etiquetaVigencia($a['vigencia']) ?></td>
                <td><?= $a['creados'] === [] ? '—' : e(implode('; ', $a['creados'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p><a class="boton boton-secundario" href="<?= e(url('directorio')) ?>">Ver en el directorio (P2)</a></p>
    <?php endif; ?>

    <h3>Descartadas (<?= e(count($resultado['descartes'])) ?>)</h3>
    <?php if ($resultado['descartes'] === []): ?>
      <p class="vacio">Ningún descarte.</p>
    <?php else: ?>
      <div class="tabla-marco">
        <table class="tabla">
          <thead><tr><th>Regla</th><th>Motivo</th><th>Lo que propuso el modelo</th></tr></thead>
          <tbody>
            <?php foreach ($resultado['descartes'] as $d): ?>
              <?php $p = json_decode($d['afirmacion_json'], true); ?>
              <tr>
                <td><span class="etiqueta estado-pendiente_conflicto"><?= e($d['regla']) ?></span></td>
                <td><?= $d['regla'] === 'VR-1' ? 'La respuesta no cumple el esquema.' : e($d['motivo']) ?></td>
                <td>
                  <?php if ($d['regla'] === 'VR-1'): ?>
                    <span class="cita">Respuesta inválida.</span>
                  <?php elseif (is_array($p) && isset($p['atributo'])): ?>
                    <?= e($nombreSujeto($p)) ?> · <strong><?= e($p['atributo']) ?>:</strong> <?= e($p['valor'] ?? '') ?><br>
                    <span class="cita">«<?= e($p['texto_literal'] ?? '') ?>»</span>
                  <?php else: ?>
                    <span class="cita"><?= e(mb_substr($d['afirmacion_json'], 0, 300)) ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="tarjeta">
  <h2 class="tarjeta-titulo">Últimas extracciones</h2>
  <?php if ($ultimas === []): ?>
    <p class="vacio">Todavía no hay extracciones.</p>
  <?php else: ?>
    <div class="tabla-marco">
      <table class="tabla">
        <thead><tr><th>#</th><th>Fecha y hora</th><th>Fuente</th><th>Prompt</th><th>Resultado</th><th>Propuestas</th><th>Aceptadas</th><th>Descartadas</th></tr></thead>
        <tbody>
          <?php foreach ($ultimas as $u): ?>
            <tr>
              <td><?= e($u['id']) ?></td><td><?= e($u['fecha_hora']) ?></td><td><?= e($u['fuente_codigo'] ?? 'oficial') ?></td>
              <td><?= e($u['prompt_version']) ?> (<?= e($u['proveedor']) ?>)</td><td><?= e($u['resultado']) ?></td>
              <td><?= e($u['propuestas']) ?></td><td><?= e($u['aceptadas']) ?></td><td><?= e($u['descartadas']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
</div>
