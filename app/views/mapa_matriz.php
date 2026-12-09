<?php
$matriz = [];
$niveles = [];
foreach ($auditoria['celdas'] as $celda) {
    $matriz[$celda['familia']][$celda['nivel']] = $celda;
    $niveles[$celda['nivel']] = $celda['nivel'];
}
$estados = [
    'no_aplica' => 'No aplica',
    'sin_evidencia' => 'Sin evidencia',
    'solo_sugerida' => 'Solo sugerida',
    'evidencia_parcial' => 'Evidencia parcial',
    'con_evidencia_cliente' => 'Con evidencia del cliente',
];
?>
<div class="tabla-marco">
  <table class="tabla tabla-mapa">
    <thead>
      <tr>
        <th scope="col">Familia / nivel</th>
        <?php foreach ($niveles as $nivel): ?>
          <th scope="col"><?= e($nivel) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($matriz as $familia => $porNivel): ?>
        <tr>
          <th scope="row"><?= e($familia) ?></th>
          <?php foreach ($niveles as $nivel): ?>
            <?php $celda = $porNivel[$nivel]; ?>
            <td class="mapa-<?= e($celda['estado']) ?>">
              <a class="mapa-celda" href="<?= e(url('directorio', ['familia' => $familia, 'nivel' => $nivel])) ?>">
                <strong><?= e($estados[$celda['estado']]) ?></strong>
                <span>Cargos <?= e($celda['n_cargos']) ?> · Afirmaciones <?= e($celda['n_afirmaciones']) ?></span>
                <?php if ($celda['simulado']): ?>
                  <?= etiquetaSimulado() ?>
                <?php endif; ?>
              </a>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<ul class="mapa-leyenda" aria-label="Leyenda de estados">
  <?php foreach ($estados as $estado => $etiqueta): ?>
    <li class="etiqueta mapa-<?= e($estado) ?>"><?= e($etiqueta) ?></li>
  <?php endforeach; ?>
</ul>
