<?php
require_once __DIR__ . '/iconos.php';
$indicadores = [
    'fuente' => ['Fuentes', 'fuente'],
    'cargo' => ['Cargos', 'cargo'],
    'persona' => ['Personas', 'directorio'],
    'afirmacion' => ['Afirmaciones', 'evidencia'],
];
$resumen = [
    'organizacion' => 'Organizaciones',
    'expediente' => 'Expedientes',
    'vinculo' => 'Vínculos',
    'celda_matriz' => 'Celdas del mapa',
    'accion' => 'Acciones',
];
?>
<div class="pagina portada">
  <header class="panorama">
    <p class="sobrelinea">Expediente comercial</p>
    <h1>Minera Las Bambas</h1>
    <p>Consulta las evidencias del caso, identifica vacíos de información y prepara el plan comercial R01.</p>
    <div class="acciones">
      <a class="boton" href="<?= e(url('expediente')) ?>">Abrir expediente <?= icono('flecha') ?></a>
      <a class="boton boton-mapa" href="<?= e(url('mapa')) ?>"><?= icono('mapa') ?> Ver mapa</a>
    </div>
  </header>
  <?php if ($conectado): ?>
    <section>
      <div class="titulo-resumen">
        <h2>Resumen del expediente</h2>
        <span class="conexion">Base conectada</span>
      </div>
      <dl class="indicadores">
        <?php foreach ($indicadores as $tabla => [$nombre, $icono]): ?>
          <div class="tarjeta indicador">
            <dt><?= icono($icono) ?><?= e($nombre) ?></dt>
            <dd><?= e($conteos[$tabla]) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
      <dl class="tarjeta cifras">
        <?php foreach ($resumen as $tabla => $nombre): ?>
          <div><dt><?= e($nombre) ?></dt><dd><?= e($conteos[$tabla]) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </section>
  <?php else: ?>
    <p class="aviso aviso-error">No se pudo conectar con la base de datos. Inténtelo de nuevo más tarde.</p>
  <?php endif; ?>
  <section class="tarjeta guia-estados">
      <div class="tarjeta-cabecera"><h2 class="tarjeta-titulo">Guía de evidencias</h2></div>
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
