<article class="reporte-r01">
  <header class="tarjeta-cabecera">
    <h1 class="pagina-titulo">Reporte R01</h1>
    <button class="boton" type="button" onclick="window.print()">Imprimir / Guardar como PDF</button>
  </header>

  <?php if ($limites || $falloModelo): ?>
    <section class="tarjeta">
      <h2 class="tarjeta-titulo"><?= $limites ? 'Parcial: presupuesto agotado' : 'Parcial: falta de acceso al modelo' ?></h2>
      <?php foreach ($limites as $motivo): ?><p><?= e($motivo) ?></p><?php endforeach; ?>
      <?php if ($falloModelo): ?><p><?= e($falloModelo) ?></p><?php endif; ?>
      <p>Celdas pendientes según el auditor (<?= e($auditoria['total_vacios']) ?>)</p>
      <ul>
        <?php foreach ($auditoria['vacios'] as $vacio): ?><li><?= e($vacio['identificador']) ?></li><?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <div class="reporte-contexto">
    <section class="tarjeta" aria-labelledby="ficha-reporte">
      <h2 class="tarjeta-titulo" id="ficha-reporte">Ficha del expediente</h2>
      <?php if ($expediente === null): ?>
        <p>El expediente todavía no está registrado.</p>
      <?php else: ?>
        <dl class="ficha-reporte">
          <?php foreach ([
              'cliente' => 'Cliente', 'pais' => 'País', 'oferta' => 'Oferta', 'ruta' => 'Ruta',
              'objetivo' => 'Objetivo', 'hito' => 'Hito', 'via_oficial_rfq' => 'Vía oficial de recepción de la RFQ',
          ] as $campo => $etiqueta): ?>
            <div>
              <dt><?= e($etiqueta) ?></dt>
              <dd><?= e($expediente[$campo]) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>
    </section>

    <section class="tarjeta" aria-labelledby="mapa-reporte">
      <h2 class="tarjeta-titulo" id="mapa-reporte">Mapa familia × nivel</h2>
      <?php require __DIR__ . '/mapa_matriz.php'; ?>
    </section>
  </div>
  <?php require __DIR__ . '/mapa_vacios.php'; ?>

  <section class="tarjeta" aria-labelledby="plan-reporte">
    <h2 class="tarjeta-titulo" id="plan-reporte">Último plan aceptado</h2>
    <?php if ($plan === null): ?>
      <p>Todavía no hay un plan R01 aceptado.</p>
    <?php else: ?>
      <p>Aceptado por <?= e($registro['aceptado_por']) ?> el <?= e($registro['fecha_hora']) ?>.</p>
      <?php require __DIR__ . '/plan_tabla.php'; ?>
    <?php endif; ?>
    <p><strong><?= e($advertencia) ?></strong></p>
  </section>
  <?php if ($referencias): ?>
    <section class="tarjeta">
      <h2 class="tarjeta-titulo">Evidencias del plan</h2>
      <ul class="referencias">
        <?php foreach ($referencias as $codigo => $fuente): ?>
          <li style="overflow-wrap:anywhere">
            <strong><?= e($codigo) ?></strong>
            <?php if ($fuente): ?>
              <?= e($fuente['valor']) ?> · <?= e($fuente['codigo'] ?? 'Fuente institucional') ?>
              · Consulta <?= e($fuente['fecha_consulta']) ?> · <?= e($fuente['enlace'] ?? '') ?>
            <?php else: ?>
              Referencia pendiente de verificación.
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</article>
