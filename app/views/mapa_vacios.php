<section class="tarjeta" aria-labelledby="titulo-vacios">
  <h2 id="titulo-vacios" class="tarjeta-titulo">Vacíos detectados (<?= e($auditoria['total_vacios']) ?>)</h2>
  <?php if ($auditoria['cierre'] !== null): ?>
    <p><?= e($auditoria['cierre']) ?></p>
  <?php else: ?>
    <ul class="lista-vacios">
      <?php foreach ($auditoria['vacios'] as $vacio): ?>
        <li>
          <h3 class="tarjeta-subtitulo"><?= e($vacio['identificador']) ?></h3>
          <p><?= e($vacio['motivo']) ?></p>
          <p><strong>Tarea correctiva.</strong> <?= e($vacio['tarea_correctiva']) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
