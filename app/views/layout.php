<?php
/** @var string $contenido  HTML ya generado (y escapado) por la vista */
/** @var string $titulo */
$rutaActual = $_GET['r'] ?? 'inicio';
$menu = [
    'expediente' => 'P1 · Ficha de expediente',
    'directorio' => 'P2 · Directorio',
    'detalle'    => 'P3 · Detalle con evidencia',
    'afirmacion' => 'P4 · Registrar o corregir afirmación',
];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · PREVERIX</title>
  <link rel="stylesheet" href="<?= e(recurso('css/estilos.css')) ?>">
</head>
<body>
  <header class="cabecera">
    <a class="marca" href="<?= e(url()) ?>">PREVERIX <small>Mejor prever que corregir</small></a>
    <nav class="menu" aria-label="Pantallas">
      <?php foreach ($menu as $ruta => $texto): ?>
        <a href="<?= e(url($ruta)) ?>"<?= $rutaActual === $ruta ? ' class="activo" aria-current="page"' : '' ?>><?= e($texto) ?></a>
      <?php endforeach; ?>
    </nav>
  </header>
  <main class="contenido">
    <?= $contenido ?>
  </main>
  <footer class="pie">
    PMV · caso único Minera Las Bambas · Día 3 (sin IA en el producto). Los registros con código DEMO- son simulados.
  </footer>
</body>
</html>
