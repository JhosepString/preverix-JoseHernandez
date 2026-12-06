<?php
/** @var string $mensaje */
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <h1 class="pagina-titulo">No se pudo completar la operación</h1>
    <p class="pagina-descripcion">Vuelva al directorio o a la pantalla anterior.</p>
  </header>
  <p class="aviso aviso-error" role="alert"><span><?= e($mensaje) ?></span></p>
  <p><a class="boton boton-secundario" href="<?= e(url('directorio')) ?>">Ir al directorio</a></p>
</div>
