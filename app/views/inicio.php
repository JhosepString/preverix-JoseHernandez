<?php
/** @var bool $conectado */
/** @var array $conteos */
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <h1 class="pagina-titulo">Aplicación núcleo</h1>
    <p class="pagina-descripcion">Expediente, base de evidencias y directorio del caso Minera Las Bambas.</p>
  </header>

  <?php if ($conectado): ?>
    <p class="aviso aviso-exito"><span>Conexión con MySQL correcta (base <strong><?= e(DB_NAME) ?></strong>).</span></p>
  <?php else: ?>
    <p class="aviso aviso-error"><span>No se pudo conectar con MySQL. Revise <code>app/config.php</code> y que la base
      <strong><?= e(DB_NAME) ?></strong> esté importada (<code>database/schema.sql</code> y <code>database/seed.sql</code>).</span></p>
  <?php endif; ?>

  <div class="rejilla-dos">
    <?php if ($conectado): ?>
      <section class="tarjeta">
        <div class="tarjeta-cabecera"><h2 class="tarjeta-titulo">Contenido de la base</h2></div>
        <div class="tabla-marco">
          <table class="tabla">
            <thead><tr><th>Tabla</th><th>Filas</th></tr></thead>
            <tbody>
              <?php foreach ($conteos as $tabla => $filas): ?>
                <tr><td><code><?= e($tabla) ?></code></td><td class="numero"><?= e($filas) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <section class="tarjeta">
      <div class="tarjeta-cabecera"><h2 class="tarjeta-titulo">Leyenda</h2></div>
      <div class="leyenda-grupo">
        <h3 class="tarjeta-subtitulo">Estado de evidencia <span class="nota-inv en-linea">INV-5 · siete valores</span></h3>
        <div class="leyenda">
          <?php foreach (array_keys(ESTADOS_EVIDENCIA) as $estado): ?>
            <?= etiquetaEstado($estado) ?>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="leyenda-grupo">
        <h3 class="tarjeta-subtitulo">Vigencia <span class="nota-inv en-linea">INV-5 · tres valores</span></h3>
        <div class="leyenda">
          <?php foreach (array_keys(VIGENCIAS) as $vigencia): ?>
            <?= etiquetaVigencia($vigencia) ?>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="leyenda-grupo">
        <h3 class="tarjeta-subtitulo">Otras marcas</h3>
        <div class="leyenda">
          <?= etiquetaSimulado() ?>
          <span class="chip-idioma">EN</span>
          <span class="etiqueta sin-vinculo">Sin titular</span>
          <span class="etiqueta marca-vigente">Versión vigente</span>
          <span class="etiqueta marca-historica">Versión histórica</span>
        </div>
      </div>
    </section>
  </div>
</div>
