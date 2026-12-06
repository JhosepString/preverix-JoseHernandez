<?php
/** @var bool $esNuevo */
/** @var array $valores */
/** @var array $errores */
/** @var ?string $flash */
/** @var array $historial */

/** Atributos y mensaje de error de un campo. */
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
$etiqueta = static fn (string $campo): string => e(ExpedienteModel::CAMPOS[$campo][0]);
?>
<h1>P1 · Ficha de expediente</h1>
<p><?= $esNuevo ? 'Todavía no existe el expediente del caso: complete los datos para crearlo.'
                : 'Expediente único del caso. Cada cambio queda registrado en el historial.' ?></p>

<?php if ($flash): ?>
  <p class="aviso ok" role="status"><?= e($flash) ?></p>
<?php endif; ?>
<?php if (isset($errores['_general'])): ?>
  <p class="aviso error" role="alert"><?= e($errores['_general']) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('expediente')) ?>" novalidate>
  <?= campoCsrf() ?>

  <?php foreach (['cliente', 'pais'] as $campo): ?>
    <label for="<?= e($campo) ?>"><?= $etiqueta($campo) ?> *</label>
    <input type="text" id="<?= e($campo) ?>" name="<?= e($campo) ?>"
           maxlength="<?= e(ExpedienteModel::CAMPOS[$campo][1]) ?>"
           value="<?= e($valores[$campo]) ?>"<?= $aria($campo) ?>>
    <?= $errorDe($campo) ?>
  <?php endforeach; ?>

  <label for="oferta"><?= $etiqueta('oferta') ?> *</label>
  <textarea id="oferta" name="oferta" rows="2"<?= $aria('oferta') ?>><?= e($valores['oferta']) ?></textarea>
  <?= $errorDe('oferta') ?>

  <label for="objetivo"><?= $etiqueta('objetivo') ?> *</label>
  <textarea id="objetivo" name="objetivo" rows="2" maxlength="500"<?= $aria('objetivo') ?>><?= e($valores['objetivo']) ?></textarea>
  <?= $errorDe('objetivo') ?>

  <label for="hito"><?= $etiqueta('hito') ?> *</label>
  <textarea id="hito" name="hito" rows="2" maxlength="500"<?= $aria('hito') ?>><?= e($valores['hito']) ?></textarea>
  <?= $errorDe('hito') ?>

  <label for="via_oficial_rfq"><?= $etiqueta('via_oficial_rfq') ?> *</label>
  <input type="text" id="via_oficial_rfq" name="via_oficial_rfq" maxlength="255"
         value="<?= e($valores['via_oficial_rfq']) ?>"<?= $aria('via_oficial_rfq') ?>>
  <?= $errorDe('via_oficial_rfq') ?>

  <?php foreach (ExpedienteModel::OPCIONES as $campo => $opciones): ?>
    <label for="<?= e($campo) ?>"><?= $etiqueta($campo) ?></label>
    <select id="<?= e($campo) ?>" name="<?= e($campo) ?>"<?= $aria($campo) ?>>
      <?php foreach ($opciones as $valor => $texto): ?>
        <option value="<?= e($valor) ?>"<?= $valores[$campo] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
      <?php endforeach; ?>
    </select>
    <?= $errorDe($campo) ?>
  <?php endforeach; ?>

  <p><small>* Obligatorio. Un campo con solo espacios se considera vacío.</small></p>
  <button type="submit" class="boton"><?= $esNuevo ? 'Crear expediente' : 'Guardar cambios' ?></button>
</form>

<?php if (!$esNuevo): ?>
  <h2>Historial de modificaciones</h2>
  <?php if ($historial === []): ?>
    <p>Sin modificaciones registradas.</p>
  <?php else: ?>
    <table class="tabla">
      <thead><tr><th>Fecha y hora</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
      <tbody>
        <?php foreach ($historial as $fila): ?>
          <tr>
            <td><?= e($fila['fecha_hora']) ?></td>
            <td><?= e(ExpedienteModel::CAMPOS[$fila['campo']][0] ?? $fila['campo']) ?></td>
            <td><?= e($fila['valor_anterior']) ?></td>
            <td><?= e($fila['valor_nuevo']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
<?php endif; ?>
