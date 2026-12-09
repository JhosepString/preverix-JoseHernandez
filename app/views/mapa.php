<div class="tarjeta">
  <div class="tarjeta-cabecera">
    <h1 class="pagina-titulo">Mapa familia × nivel</h1>
    <form method="get" action="<?= e(recurso('')) ?>">
      <input type="hidden" name="r" value="mapa">
      <button class="boton" type="submit">Ejecutar auditor</button>
    </form>
  </div>

  <?php require __DIR__ . '/mapa_matriz.php'; ?>
</div>

<?php require __DIR__ . '/mapa_vacios.php'; ?>
