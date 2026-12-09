<?php
$estados = [
    'no_aplica' => 'No aplica',
    'sin_evidencia' => 'Sin evidencia',
    'solo_sugerida' => 'Solo sugerida',
    'evidencia_parcial' => 'Evidencia parcial',
    'con_evidencia_cliente' => 'Con evidencia del cliente',
];
?>
<div class="tarjeta">
  <div class="tarjeta-cabecera">
    <h1 class="pagina-titulo">Mapa familia × nivel</h1>
    <form method="get" action="<?= e(recurso('')) ?>">
      <input type="hidden" name="r" value="mapa">
      <button class="boton" type="submit">Ejecutar auditor</button>
    </form>
  </div>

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
</div>

<section class="tarjeta" aria-labelledby="titulo-vacios">
  <h2 id="titulo-vacios" class="tarjeta-titulo">Vacíos detectados (<?= e($auditoria['total_vacios']) ?>)</h2>
  <?php if ($auditoria['cierre'] !== null): ?>
    <p><?= e($auditoria['cierre']) ?></p>
  <?php else: ?>
    <ul>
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
