<?php
require_once __DIR__ . '/iconos.php';
$rutaActual = $_GET['r'] ?? 'inicio';
$grupos = [
    'Espacio de trabajo' => [
        'inicio' => 'Vista general',
        'expediente' => 'Expediente',
        'directorio' => 'Directorio',
    ],
    'Evidencias' => [
        'detalle' => 'Consultar evidencias',
        'afirmacion' => 'Registrar o corregir',
        'extraer' => 'Extraer afirmaciones',
    ],
    'Análisis y estrategia' => [
        'mapa' => 'Mapa de investigación',
        'plan' => 'Importar plan',
        'reporte' => 'Reporte R01',
    ],
];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · PREVERIX</title>
  <link rel="stylesheet" href="<?= e(recurso('css/estilos.css?v=7.1')) ?>">
</head>
<body>
  <header class="cabecera">
    <div class="identidad">
      <a class="marca" href="<?= e(url()) ?>">
        <svg aria-hidden="true" viewBox="0 0 40 40" width="40" height="40">
          <path fill="#ffb15f" d="M1 28 17 5h10L11 28z"/>
          <path fill="#ffd19a" d="m22 16 5-8 12 20H29z"/>
          <path fill="#f28b45" d="M14 28l6-9 6 9zM1 32h38v3H1z"/>
        </svg>
        <span>PREVERIX<small>Mejor prever que corregir</small></span>
      </a>
      <button type="button" class="abrir-menu" aria-label="Menú de navegación" aria-controls="navegacion" aria-expanded="false"
              onclick="this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') !== 'true')"><?= icono('menu') ?></button>
    </div>
    <nav id="navegacion" aria-label="Pantallas">
      <?php foreach ($grupos as $grupo => $enlaces): ?>
        <div class="grupo-menu">
          <p><?= e($grupo) ?></p>
          <?php foreach ($enlaces as $ruta => $texto): ?>
            <a href="<?= e(url($ruta)) ?>"<?= $rutaActual === $ruta ? ' aria-current="page"' : '' ?>>
              <?= icono($ruta) ?><?= e($texto) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="caso-lateral"><?= icono('capas') ?><span>Minera Las Bambas<small>Investigación comercial</small></span></div>
  </header>
  <div class="espacio">
    <div class="barra-contexto">
      <span><?= icono('capas') ?> Investigación comercial</span>
      <span class="entorno-demo">Entorno DEMO</span>
    </div>
    <main class="contenedor"><?= $contenido ?></main>
    <footer class="pie">PREVERIX · Los registros con código DEMO- son simulados.</footer>
  </div>
</body>
</html>
