<?php
/** @var bool $conectado */
/** @var array $conteos */
?>
<h1>PREVERIX · aplicación núcleo</h1>

<?php if ($conectado): ?>
  <p class="aviso ok">Conexión con MySQL correcta (base <strong><?= e(DB_NAME) ?></strong>).</p>
  <table class="tabla">
    <thead><tr><th>Tabla</th><th>Filas</th></tr></thead>
    <tbody>
      <?php foreach ($conteos as $tabla => $filas): ?>
        <tr><td><?= e($tabla) ?></td><td><?= e($filas) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <p class="aviso error">No se pudo conectar con MySQL. Revise <code>app/config.php</code> y que la base
    <strong><?= e(DB_NAME) ?></strong> esté importada (<code>database/schema.sql</code> y <code>database/seed.sql</code>).</p>
<?php endif; ?>

<h2>Leyenda de estados</h2>
<p>
  <?php foreach (array_keys(ESTADOS_EVIDENCIA) as $estado): ?>
    <?= etiquetaEstado($estado) ?>
  <?php endforeach; ?>
</p>
<p>
  <?php foreach (array_keys(VIGENCIAS) as $vigencia): ?>
    <?= etiquetaVigencia($vigencia) ?>
  <?php endforeach; ?>
  <?= etiquetaSimulado() ?>
</p>
