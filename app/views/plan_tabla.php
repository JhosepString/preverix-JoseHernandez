<div class="tabla-marco">
  <table class="tabla tabla-plan">
    <thead>
      <tr>
        <th scope="col">Paso</th>
        <th scope="col">Acción</th>
        <th scope="col">Cargo o canal</th>
        <th scope="col">Pertinencia</th>
        <th scope="col">Confianza</th>
        <th scope="col">Citas</th>
        <th scope="col">Verificación</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($plan['plan_r01'] as $paso): ?>
        <tr>
          <td><?= e($paso['paso']) ?></td>
          <td>
            <?= etiquetaEstado('sugerido_preverix') ?><br>
            <?= e($paso['accion']) ?>
            <?php if ($paso['simulado']): ?>
              <?= etiquetaSimulado() ?>
            <?php endif; ?>
          </td>
          <td><?= e($paso['cargo_o_canal']) ?></td>
          <td><?= e(ucfirst($paso['pertinencia'])) ?></td>
          <td><?= etiquetaEstado($paso['confianza']) ?></td>
          <td><?= e(implode(', ', $paso['afirmaciones_citadas'])) ?></td>
          <td><?= e($paso['es_verificacion'] ? 'Sí' : 'No') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($plan['vacios_que_limitan_el_plan'] !== []): ?>
  <h3 class="tarjeta-subtitulo">Vacíos que limitan el plan</h3>
  <ul class="vacios-del-plan">
    <?php foreach ($plan['vacios_que_limitan_el_plan'] as $limitacion): ?>
      <li><?= e($limitacion) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
