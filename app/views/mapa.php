<div class="tarjeta">
  <div class="tarjeta-cabecera">
    <h1 class="pagina-titulo">Mapa familia × nivel</h1>
    <form method="get" action="<?= e(recurso('')) ?>">
      <input type="hidden" name="r" value="mapa">
      <button class="boton" type="submit">Ejecutar auditor</button>
    </form>
  </div>

  <?php require __DIR__ . '/mapa_matriz.php'; ?>
</div>

<?php require __DIR__ . '/mapa_vacios.php'; ?>

<section class="tarjeta" aria-labelledby="titulo-informes-n8n">
  <h2 class="tarjeta-titulo" id="titulo-informes-n8n">Informes de n8n</h2>
  <?php if ($informes === []): ?>
    <p>Aún no se han recibido informes de n8n.</p>
  <?php else: ?>
    <div class="tabla-marco">
      <table class="tabla">
        <thead>
          <tr>
            <th scope="col">Fecha y hora (Lima)</th>
            <th scope="col">Total de vacíos</th>
            <th scope="col">Resumen</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($informes as $informe): ?>
            <tr>
              <td><?= e($informe['fecha_hora']) ?></td>
              <td><?= e($informe['total_vacios']) ?></td>
              <td class="resumen-informe"><?= e($informe['resumen']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
