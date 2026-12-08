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
$asterisco = '<span class="obligatorio" aria-hidden="true">*</span>';

// Vigencia que se mostrará con la fuente seleccionada (se recalcula en el servidor al guardar).
$vigenciaElegida = null;
foreach ($fuentes as $f) {
    if ((string) $f['id'] === $valores['fuente_id']) {
        $vigenciaElegida = $f['vigencia_calculada'];
    }
}
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <h1 class="pagina-titulo"><span class="pagina-codigo">P4</span><?= $esCorreccion ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>
    <p class="pagina-descripcion"><?= $esCorreccion
        ? 'Corrige una afirmación vigente creando una versión nueva; la versión actual pasa al historial y nunca se sobrescribe.'
        : 'Registra una afirmación sobre un cargo o una persona, siempre con su fuente. La vigencia no se elige: se calcula con las fechas de la fuente.' ?></p>
  </header>

  <?php if (isset($errores['_general'])): ?>
    <p class="aviso aviso-error" role="alert"><span><?= e($errores['_general']) ?></span></p>
  <?php endif; ?>

  <?php if ($esCorreccion): ?>
    <section class="tarjeta">
      <div class="tarjeta-cabecera">
        <h2 class="tarjeta-titulo">Versión vigente que se corrige · v<?= e($anterior['version']) ?></h2>
        <span class="nota-inv">INV-6 · se guardará como v<?= e((int) $anterior['version'] + 1) ?> y esta quedará como histórica</span>
      </div>
      <dl class="pares">
        <div class="par">
          <dt>Sujeto</dt>
          <dd><?= e($sujetoActual['tipo'] ?? $anterior['sujeto_tipo']) ?> <?= e($sujetoActual['codigo'] ?? '') ?>
            · <?= e($sujetoActual['nombre'] ?? '') ?> <?= etiquetaSiSimulado($sujetoActual['codigo'] ?? null) ?></dd>
        </div>
        <div class="par">
          <dt>Atributo</dt>
          <dd><code><?= e($anterior['atributo']) ?></code></dd>
        </div>
        <div class="par">
          <dt>Evidencia</dt>
          <dd><?= etiquetaEstado($anterior['estado_evidencia']) ?> <?= etiquetaVigencia($anterior['vigencia']) ?></dd>
        </div>
        <div class="par">
          <dt>Valor actual</dt>
          <dd><span class="valor"><?= e($anterior['valor']) ?></span></dd>
        </div>
        <div class="par">
          <dt>Fragmento literal de la fuente (cita textual)</dt>
          <dd><span class="cita">«<?= e($anterior['cita_textual']) ?>»</span></dd>
        </div>
        <div class="par">
          <dt>Fuente</dt>
          <dd><span class="fuente-enlace"><?= e($anterior['fuente_codigo'] ?? 'oficial') ?> · <?= e($anterior['enlace']) ?></span></dd>
        </div>
      </dl>
    </section>
  <?php endif; ?>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo"><?= $esCorreccion ? 'Nueva versión' : 'Datos de la afirmación' ?></h2>
      <span class="nota-inv"><?= $asterisco ?> Obligatorio</span>
    </div>

    <form method="post" action="<?= e(url('afirmacion')) ?>" class="formulario" novalidate>
      <?= campoCsrf() ?>
      <div class="rejilla-campos dos-columnas">
        <?php if ($esCorreccion): ?>
          <input type="hidden" name="corregir" value="<?= e($anterior['id']) ?>">
        <?php else: ?>
          <div class="campo">
            <label for="sujeto">Sujeto (cargo o persona)<?= $asterisco ?></label>
            <span class="nota-inv">INV-3 · cargo y persona son entidades distintas</span>
            <select id="sujeto" name="sujeto"<?= $aria('sujeto') ?>>
              <option value="">— Elija un cargo o una persona —</option>
              <optgroup label="Cargos">
                <?php foreach ($cargos as $c): ?>
                  <?php $v = 'cargo:' . $c['id']; ?>
                  <option value="<?= e($v) ?>"<?= $sel($valores['sujeto'], $v) ?>>
                    <?= e($c['codigo'] ?? 'cargo #' . $c['id']) ?> · <?= e($c['titulo_original']) ?> (<?= e($c['familia'] ?? 'sin clasificar') ?> · <?= e($c['nivel'] ?? '—') ?>)<?= esCodigoDemo($c['codigo']) ? ' · Simulado' : '' ?>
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
            <p class="ayuda">Un sujeto simulado (DEMO-) solo admite fuentes simuladas.</p>
          </div>

          <div class="campo">
            <label for="atributo">Atributo<?= $asterisco ?></label>
            <span class="nota-inv">Nombre del dato, por ejemplo funcion, area o reporta_a</span>
            <input type="text" id="atributo" name="atributo" maxlength="<?= e(AfirmacionModel::MAX_ATRIBUTO) ?>"
                   value="<?= e($valores['atributo']) ?>" placeholder="p. ej. funcion"<?= $aria('atributo') ?>>
            <?= $errorDe('atributo') ?>
          </div>
        <?php endif; ?>

        <div class="campo">
          <label for="valor">Valor<?= $asterisco ?></label>
          <span class="nota-inv"><?= $esCorreccion ? 'INV-6 · nueva versión, nunca UPDATE del valor' : 'El dato que afirma la fuente' ?></span>
          <textarea id="valor" name="valor" rows="3"<?= $aria('valor') ?>><?= e($valores['valor']) ?></textarea>
          <?= $errorDe('valor') ?>
        </div>

        <div class="campo">
          <label for="cita_textual">Fragmento literal de la fuente (cita textual)<?= $asterisco ?></label>
          <span class="nota-inv">Copiado tal como aparece en la fuente</span>
          <textarea id="cita_textual" name="cita_textual" rows="3"<?= $aria('cita_textual') ?>><?= e($valores['cita_textual']) ?></textarea>
          <?= $errorDe('cita_textual') ?>
        </div>

        <div class="campo">
          <label for="fuente_id">Fuente<?= $asterisco ?></label>
          <span class="nota-inv"><strong>INV-1</strong> · obligatoria</span>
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
        </div>

        <div class="campo">
          <label for="estado_evidencia">Estado de evidencia<?= $asterisco ?></label>
          <span class="nota-inv"><strong>INV-5</strong> · uno de los siete estados</span>
          <select id="estado_evidencia" name="estado_evidencia"<?= $aria('estado_evidencia') ?>>
            <option value="">— Elija un estado —</option>
            <?php foreach (ESTADOS_EVIDENCIA as $valor => $texto): ?>
              <option value="<?= e($valor) ?>"<?= $sel($valores['estado_evidencia'], $valor) ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $errorDe('estado_evidencia') ?>
          <p class="ayuda">«Confirmado por el cliente» solo con una fuente oficial del cliente (R-04).</p>
        </div>

        <div class="campo campo-ancho">
          <div class="vigencia-previa">
            <span class="etiqueta-campo">Vigencia calculada</span>
            <output id="vigencia-calculada" for="fuente_id"><?= $vigenciaElegida !== null
                ? etiquetaVigencia($vigenciaElegida)
                : '<span class="vacio">elija una fuente</span>' ?></output>
            <span class="nota-inv"><strong>INV-4 · INV-5</strong> · no se elige: regla de 24 meses sobre la fecha del dato y la fecha de consulta</span>
          </div>
        </div>
      </div>

      <div class="acciones">
        <button type="submit" class="boton"><?= $esCorreccion
            ? 'Guardar como versión ' . e((int) $anterior['version'] + 1)
            : 'Registrar afirmación' ?></button>
        <?php if ($esCorreccion): ?>
          <a class="boton boton-secundario" href="<?= e(url('detalle', ['tipo' => $anterior['sujeto_tipo'], 'id' => $anterior['sujeto_id']])) ?>">Cancelar</a>
        <?php endif; ?>
      </div>
    </form>
  </section>
</div>

<template id="etiquetas-vigencia">
  <?php foreach (array_keys(VIGENCIAS) as $vigencia): ?>
    <span data-vigencia="<?= e($vigencia) ?>"><?= etiquetaVigencia($vigencia) ?></span>
  <?php endforeach; ?>
</template>
<script src="<?= e(recurso('js/afirmacion.js')) ?>"></script>
