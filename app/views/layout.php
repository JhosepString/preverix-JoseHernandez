<?php
/** @var string $contenido  HTML ya generado (y escapado) por la vista */
/** @var string $titulo */
$rutaActual = $_GET['r'] ?? 'inicio';
$menu = [
    'expediente' => ['P1', 'Expediente'],
    'directorio' => ['P2', 'Directorio'],
    'detalle'    => ['P3', 'Detalle con evidencia'],
    'afirmacion' => ['P4', 'Registrar / corregir'],
    'mapa'       => ['Mapa', 'Mapa familia × nivel'],
    'plan'       => ['R01', 'Importar plan'],
    'reporte'    => ['R01', 'Reporte R01'],
    'extraer'    => ['IA', 'Extraer afirmaciones'],
];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · PREVERIX</title>
  <link rel="stylesheet" href="<?= e(recurso('css/estilos.css?v=6.1')) ?>">
</head>
<body>
  <header class="cabecera">
    <div class="cabecera-interior">
      <a class="marca" href="<?= e(url()) ?>">
        <span class="marca-nombre">PREVERIX</span>
        <span class="marca-lema">Mejor prever que corregir</span>
      </a>
      <nav class="pestanas" aria-label="Pantallas">
        <?php foreach ($menu as $ruta => [$codigo, $texto]): ?>
          <a href="<?= e(url($ruta)) ?>" class="pestana<?= $rutaActual === $ruta ? ' activa" aria-current="page' : '' ?>">
            <span class="pestana-codigo"><?= e($codigo) ?></span><span class="pestana-texto"><?= e($texto) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </header>
  <main class="contenedor">
    <?= $contenido ?>
  </main>
  <footer class="pie">
    PREVERIX · PMV · caso único Minera Las Bambas · Día 4: la IA propone y el código decide. Los registros con código DEMO- son simulados.
  </footer>
</body>
</html>
