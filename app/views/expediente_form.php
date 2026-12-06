<?php
/** @var bool $esNuevo */
/** @var array $valores */
/** @var array $errores */
/** @var ?string $flash */
/** @var array $historial */
/** @var array $acciones  plan R01, solo lectura */

/** Mensaje de error de un campo. */
$errorDe = static function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? '<p class="mensaje-campo" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>'
        : '';
};
/** Atributos de un campo con error. */
$aria = static function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? ' class="campo-error" aria-invalid="true" aria-describedby="error-' . e($campo) . '"'
        : '';
};
$etiqueta = static fn (string $campo): string => e(ExpedienteModel::CAMPOS[$campo][0]);
$asterisco = '<span class="obligatorio" aria-hidden="true">*</span>';
$nota = '<span class="nota-inv">Obligatorio · validado en el servidor y con CHECK en la base</span>';
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <h1 class="pagina-titulo"><span class="pagina-codigo">P1</span>Ficha de expediente</h1>
    <p class="pagina-descripcion"><?= $esNuevo
        ? 'Crea el expediente único del caso: cliente, país, oferta, objetivo, hito y las tres decisiones.'
        : 'Edita el expediente único del caso Minera Las Bambas: cliente, país, oferta, objetivo, hito y las tres decisiones. Cada cambio queda en el historial.' ?></p>
  </header>

  <?php if ($flash): ?>
    <p class="aviso aviso-exito" role="status"><span><?= e($flash) ?></span></p>
  <?php endif; ?>
  <?php if (isset($errores['_general'])): ?>
    <p class="aviso aviso-error" role="alert"><span><?= e($errores['_general']) ?></span></p>
  <?php endif; ?>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo">Datos del caso</h2>
      <span class="nota-inv"><?= $asterisco ?> Obligatorio · un campo con solo espacios se considera vacío</span>
    </div>

    <form method="post" action="<?= e(url('expediente')) ?>" class="formulario" novalidate>
      <?= campoCsrf() ?>

      <div class="rejilla-campos dos-columnas">
        <?php foreach (['cliente', 'pais'] as $campo): ?>
          <div class="campo">
            <label for="<?= e($campo) ?>"><?= $etiqueta($campo) ?><?= $asterisco ?></label>
            <?= $nota ?>
            <input type="text" id="<?= e($campo) ?>" name="<?= e($campo) ?>"
                   maxlength="<?= e(ExpedienteModel::CAMPOS[$campo][1]) ?>"
                   value="<?= e($valores[$campo]) ?>"<?= $aria($campo) ?>>
            <?= $errorDe($campo) ?>
          </div>
        <?php endforeach; ?>

        <div class="campo campo-ancho">
          <label for="oferta"><?= $etiqueta('oferta') ?><?= $asterisco ?></label>
          <?= $nota ?>
          <textarea id="oferta" name="oferta" rows="2"<?= $aria('oferta') ?>><?= e($valores['oferta']) ?></textarea>
          <?= $errorDe('oferta') ?>
        </div>

        <div class="campo">
          <label for="objetivo"><?= $etiqueta('objetivo') ?><?= $asterisco ?></label>
          <?= $nota ?>
          <textarea id="objetivo" name="objetivo" rows="3" maxlength="500"<?= $aria('objetivo') ?>><?= e($valores['objetivo']) ?></textarea>
          <?= $errorDe('objetivo') ?>
        </div>

        <div class="campo">
          <label for="hito"><?= $etiqueta('hito') ?><?= $asterisco ?></label>
          <span class="nota-inv">Obligatorio · de 1 a 500 caracteres</span>
          <textarea id="hito" name="hito" rows="3" maxlength="500"<?= $aria('hito') ?>><?= e($valores['hito']) ?></textarea>
          <?= $errorDe('hito') ?>
        </div>

        <div class="campo campo-ancho">
          <label for="via_oficial_rfq"><?= $etiqueta('via_oficial_rfq') ?><?= $asterisco ?></label>
          <span class="nota-inv">Canal por el que debe llegar la RFQ real (R-21)</span>
          <input type="text" id="via_oficial_rfq" name="via_oficial_rfq" maxlength="255"
                 value="<?= e($valores['via_oficial_rfq']) ?>"<?= $aria('via_oficial_rfq') ?>>
          <?= $errorDe('via_oficial_rfq') ?>
        </div>

        <?php foreach (ExpedienteModel::OPCIONES as $campo => $opciones): ?>
          <div class="campo">
            <label for="<?= e($campo) ?>"><?= $etiqueta($campo) ?></label>
            <select id="<?= e($campo) ?>" name="<?= e($campo) ?>"<?= $aria($campo) ?>>
              <?php foreach ($opciones as $valor => $texto): ?>
                <option value="<?= e($valor) ?>"<?= $valores[$campo] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $errorDe($campo) ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="acciones">
        <button type="submit" class="boton"><?= $esNuevo ? 'Crear expediente' : 'Guardar cambios' ?></button>
      </div>
    </form>
  </section>

  <p class="linea-resumen">Ruta R00 → R01 · Profundidad estándar · Desde cero · Reporte PDF</p>

  <?php if (!$esNuevo): ?>
    <section class="tarjeta">
      <div class="tarjeta-cabecera">
        <h2 class="tarjeta-titulo">Plan R01</h2>
        <span class="nota-inv">Solo lectura · acciones del expediente (tabla accion) hasta la primera RFQ</span>
      </div>
      <?php if ($acciones === []): ?>
        <p class="vacio">Sin acciones registradas.</p>
      <?php else: ?>
        <div class="tabla-marco">
          <table class="tabla">
            <thead><tr><th>#</th><th>Paso</th><th>Responsable</th><th>Estado</th></tr></thead>
            <tbody>
              <?php foreach ($acciones as $n => $accion): ?>
                <tr>
                  <td class="numero"><?= e($n + 1) ?></td>
                  <td><strong><?= e($accion['paso']) ?></strong></td>
                  <td><?= e($accion['responsable']) ?></td>
                  <td><span class="etiqueta estado-accion estado-accion-<?= e($accion['estado_accion']) ?>"><?= e($accion['estado_accion']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if (!$esNuevo): ?>
    <section class="tarjeta">
      <div class="tarjeta-cabecera">
        <h2 class="tarjeta-titulo">Historial de modificaciones</h2>
        <span class="nota-inv">Campo, valor anterior, valor nuevo, fecha y hora (R-09.2)</span>
      </div>
      <?php if ($historial === []): ?>
        <p class="vacio">Sin modificaciones registradas.</p>
      <?php else: ?>
        <div class="tabla-marco">
          <table class="tabla">
            <thead><tr><th>Fecha y hora</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
            <tbody>
              <?php foreach ($historial as $fila): ?>
                <tr>
                  <td><?= e($fila['fecha_hora']) ?></td>
                  <td><strong><?= e(ExpedienteModel::CAMPOS[$fila['campo']][0] ?? $fila['campo']) ?></strong></td>
                  <td class="cita"><?= e($fila['valor_anterior']) ?></td>
                  <td><?= e($fila['valor_nuevo']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
