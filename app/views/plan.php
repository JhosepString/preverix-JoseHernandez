<section class="tarjeta plan-importacion">
  <h1 class="pagina-titulo">Importar plan</h1>
  <form class="formulario" method="post" action="<?= e(url('plan')) ?>">
    <?= campoCsrf() ?>
    <input type="hidden" name="operacion" value="validar">
    <div class="campo">
      <label for="json-plan">JSON del plan R01</label>
      <textarea id="json-plan" name="json" rows="12" spellcheck="false" required><?= e($json) ?></textarea>
    </div>
    <div><button class="boton" type="submit">Validar</button></div>
  </form>
</section>

<?php if ($errores !== []): ?>
  <section class="tarjeta" aria-labelledby="errores-plan" role="alert">
    <h2 class="tarjeta-titulo" id="errores-plan">Revise el plan</h2>
    <ul>
      <?php foreach ($errores as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if ($plan !== null): ?>
  <section class="tarjeta plan-importacion" aria-labelledby="plan-validado">
    <h2 class="tarjeta-titulo" id="plan-validado">Plan validado</h2>
    <?php require __DIR__ . '/plan_tabla.php'; ?>
    <p><?= e($plan['advertencia']) ?></p>
    <form class="formulario" method="post" action="<?= e(url('plan')) ?>">
      <?= campoCsrf() ?>
      <input type="hidden" name="operacion" value="aceptar">
      <input type="hidden" name="propuesta" value="<?= e($token) ?>">
      <div class="campo">
        <label for="aceptado-por">Nombre de quien acepta</label>
        <input type="text" id="aceptado-por" name="aceptado_por" maxlength="100" value="<?= e($aceptadoPor) ?>" required>
      </div>
      <div><button class="boton" type="submit">Aceptar plan</button></div>
    </form>
  </section>
<?php endif; ?>
