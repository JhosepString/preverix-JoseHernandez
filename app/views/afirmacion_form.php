<?php
/** @var bool $esCorreccion */
/** @var ?array $anterior */
/** @var ?array $sujetoActual */
/** @var array $valores */
/** @var array $errores */
/** @var array $cargos */
/** @var array $personas */
/** @var array $fuentes */

$errorDe = static function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? '<p class="mensaje-campo" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>'
        : '';
};
$aria = static function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? ' class="campo-error" aria-invalid="true" aria-describedby="error-' . e($campo) . '"'
        : '';
};
$sel = static fn (string $actual, string $opcion): string => $actual === $opcion ? ' selected' : '';

// Vigencia que se mostrará con la fuente seleccionada (se recalcula en el servidor al guardar).
$vigenciaElegida = null;
foreach ($fuentes as $f) {
    if ((string) $f['id'] === $valores['fuente_id']) {
        $vigenciaElegida = $f['vigencia_calculada'];
    }
}
?>
<h1>P4 · <?= $esCorreccion ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>

<?php if (isset($errores['_general'])): ?>
  <p class="aviso error" role="alert"><?= e($errores['_general']) ?></p>
<?php endif; ?>

<?php if ($esCorreccion): ?>
  <section class="ficha">
    <h2>Versión vigente que se corrige (v<?= e($anterior['version']) ?>)</h2>
    <p>Una corrección <strong>no sobrescribe</strong>: se guardará como versión <?= e((int) $anterior['version'] + 1) ?>
      y esta versión quedará como histórica.</p>
    <dl class="campos">
      <dt>Sujeto</dt>
      <dd><?= e($sujetoActual['tipo'] ?? $anterior['sujeto_tipo']) ?> <?= e($sujetoActual['codigo'] ?? '') ?>
        · <?= e($sujetoActual['nombre'] ?? '') ?> <?= etiquetaSiSimulado($sujetoActual['codigo'] ?? null) ?></dd>
      <dt>Atributo</dt><dd><?= e($anterior['atributo']) ?></dd>
      <dt>Valor</dt><dd><?= e($anterior['valor']) ?></dd>
      <dt>Cita textual</dt><dd>«<?= e($anterior['cita_textual']) ?>»</dd>
      <dt>Fuente</dt><dd><?= e($anterior['fuente_codigo'] ?? 'oficial') ?> · <?= e($anterior['enlace']) ?></dd>
      <dt>Evidencia</dt><dd><?= etiquetaEstado($anterior['estado_evidencia']) ?> <?= etiquetaVigencia($anterior['vigencia']) ?></dd>
    </dl>
  </section>
<?php endif; ?>

<form method="post" action="<?= e(url('afirmacion')) ?>" novalidate>
  <?= campoCsrf() ?>
  <?php if ($esCorreccion): ?>
    <input type="hidden" name="corregir" value="<?= e($anterior['id']) ?>">
  <?php else: ?>
    <label for="sujeto">Sujeto (cargo o persona) *</label>
    <select id="sujeto" name="sujeto"<?= $aria('sujeto') ?>>
      <option value="">— Elija un cargo o una persona —</option>
      <optgroup label="Cargos">
        <?php foreach ($cargos as $c): ?>
          <?php $v = 'cargo:' . $c['id']; ?>
          <option value="<?= e($v) ?>"<?= $sel($valores['sujeto'], $v) ?>>
            <?= e($c['codigo'] ?? 'cargo #' . $c['id']) ?> · <?= e($c['titulo_original']) ?> (<?= e($c['familia']) ?> · <?= e($c['nivel']) ?>)<?= esCodigoDemo($c['codigo']) ? ' · Simulado' : '' ?>
          </option>
        <?php endforeach; ?>
      </optgroup>
      <optgroup label="Personas">
        <?php foreach ($personas as $p): ?>
          <?php $v = 'persona:' . $p['id']; ?>
          <option value="<?= e($v) ?>"<?= $sel($valores['sujeto'], $v) ?>>
            <?= e($p['identificador']) ?> · <?= e($p['nombre']) ?><?= esCodigoDemo($p['identificador']) ? ' · Simulado' : '' ?>
          </option>
        <?php endforeach; ?>
      </optgroup>
    </select>
    <?= $errorDe('sujeto') ?>
    <p><small>Un sujeto simulado (DEMO-) solo admite fuentes simuladas.</small></p>

    <label for="atributo">Atributo *</label>
    <input type="text" id="atributo" name="atributo" maxlength="<?= e(AfirmacionModel::MAX_ATRIBUTO) ?>"
           value="<?= e($valores['atributo']) ?>" placeholder="p. ej. funcion, area, reporta_a"<?= $aria('atributo') ?>>
    <?= $errorDe('atributo') ?>
  <?php endif; ?>

  <label for="valor">Valor *</label>
  <textarea id="valor" name="valor" rows="2"<?= $aria('valor') ?>><?= e($valores['valor']) ?></textarea>
  <?= $errorDe('valor') ?>

  <label for="cita_textual">Cita textual (tal como aparece en la fuente) *</label>
  <textarea id="cita_textual" name="cita_textual" rows="3"<?= $aria('cita_textual') ?>><?= e($valores['cita_textual']) ?></textarea>
  <?= $errorDe('cita_textual') ?>

  <label for="fuente_id">Fuente *</label>
  <select id="fuente_id" name="fuente_id"<?= $aria('fuente_id') ?>>
    <option value="" data-vigencia="">— Elija una fuente —</option>
    <?php foreach ($fuentes as $f): ?>
      <option value="<?= e($f['id']) ?>" data-vigencia="<?= e($f['vigencia_calculada']) ?>"<?= $sel($valores['fuente_id'], (string) $f['id']) ?>>
        <?= esCodigoDemo($f['codigo']) ? e($f['codigo']) . ' (simulada)' : 'oficial' ?>
        · <?= e($f['tipo']) ?> · <?= e($f['seccion'] ?? $f['enlace']) ?>
        · dato <?= e($f['fecha_dato'] ?? 'sin fecha') ?> · consulta <?= e($f['fecha_consulta']) ?>
        → <?= e(VIGENCIAS[$f['vigencia_calculada']]) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?= $errorDe('fuente_id') ?>

  <p>Vigencia calculada (no se elige; regla de 24 meses sobre las fechas de la fuente):
    <output id="vigencia-calculada" for="fuente_id"><?= $vigenciaElegida !== null
        ? etiquetaVigencia($vigenciaElegida)
        : '<span class="vacio">elija una fuente</span>' ?></output>
  </p>

  <label for="estado_evidencia">Estado de evidencia *</label>
  <select id="estado_evidencia" name="estado_evidencia"<?= $aria('estado_evidencia') ?>>
    <option value="">— Elija un estado —</option>
    <?php foreach (ESTADOS_EVIDENCIA as $valor => $texto): ?>
      <option value="<?= e($valor) ?>"<?= $sel($valores['estado_evidencia'], $valor) ?>><?= e($texto) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $errorDe('estado_evidencia') ?>
  <p><small>«Confirmado por el cliente» solo con una fuente oficial del cliente.</small></p>

  <button type="submit" class="boton"><?= $esCorreccion
      ? 'Guardar como versión ' . e((int) $anterior['version'] + 1)
      : 'Registrar afirmación' ?></button>
  <?php if ($esCorreccion): ?>
    <a class="boton secundario" href="<?= e(url('detalle', ['tipo' => $anterior['sujeto_tipo'], 'id' => $anterior['sujeto_id']])) ?>">Cancelar</a>
  <?php endif; ?>
</form>

<template id="etiquetas-vigencia">
  <?php foreach (array_keys(VIGENCIAS) as $vigencia): ?>
    <span data-vigencia="<?= e($vigencia) ?>"><?= etiquetaVigencia($vigencia) ?></span>
  <?php endforeach; ?>
</template>
<script src="<?= e(recurso('js/afirmacion.js')) ?>"></script>
