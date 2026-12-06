<?php
/** @var array $filtros */
/** @var bool $filtraEvidencia */
/** @var bool $filtraCargo */
/** @var ?array $organizacion */
/** @var array $afirmacionesOrganizacion */
/** @var array $cargos */
/** @var array $personas */

$hayFiltro = $filtraEvidencia || $filtraCargo;
$sinRegistros = $filtraEvidencia ? 'Sin resultados bajo el filtro activo.' : 'Sin afirmaciones registradas.';

/** Casilla de filtro; marca las opciones activas. */
$casilla = static function (string $grupo, string $valor, string $texto) use ($filtros): string {
    $marcada = in_array($valor, $filtros[$grupo], true) ? ' checked' : '';
    return '<label class="opcion"><input type="checkbox" name="' . e($grupo) . '[]" value="' . e($valor) . '"'
        . $marcada . '> ' . e($texto) . '</label>';
};

/**
 * Lista de afirmaciones vigentes. Cada una muestra su estado de evidencia y su
 * vigencia (INV-5). Lo sugerido lleva la clase dato-sugerido (borde punteado
 * y fondo propio); los demás estados, dato-hecho.
 */
$listaAfirmaciones = static function (array $afirmaciones) use ($sinRegistros): string {
    if ($afirmaciones === []) {
        return '<p class="vacio">' . e($sinRegistros) . '</p>';
    }
    $html = '<ul class="afirmaciones">';
    foreach ($afirmaciones as $a) {
        $clase = $a['estado_evidencia'] === 'sugerido_preverix' ? 'dato-sugerido' : 'dato-hecho';
        $fuente = esCodigoDemo($a['fuente_codigo'])
            ? 'Fuente ' . e($a['fuente_codigo']) . ' ' . etiquetaSimulado()
            : '<a href="' . e($a['enlace']) . '" target="_blank" rel="noopener noreferrer">Fuente oficial</a>';
        $html .= '<li class="afirmacion ' . $clase . '">'
            . '<span class="atributo">' . e($a['atributo']) . ':</span> ' . e($a['valor']) . '<br>'
            . etiquetaEstado($a['estado_evidencia']) . etiquetaVigencia($a['vigencia'])
            . ((int) $a['version'] > 1 ? '<span class="etiqueta">v' . e($a['version']) . '</span>' : '')
            . ' <small>' . $fuente . '</small>'
            . '</li>';
    }
    return $html . '</ul>';
};
?>
<h1>P2 · Directorio</h1>

<form method="get" action="<?= e(recurso('')) ?>" class="filtros">
  <input type="hidden" name="r" value="directorio">
  <fieldset>
    <legend>Familia</legend>
    <?php foreach (DirectorioModel::FAMILIAS as $valor): ?><?= $casilla('familia', $valor, $valor) ?><?php endforeach; ?>
  </fieldset>
  <fieldset>
    <legend>Nivel</legend>
    <?php foreach (DirectorioModel::NIVELES as $valor): ?><?= $casilla('nivel', $valor, $valor) ?><?php endforeach; ?>
  </fieldset>
  <fieldset>
    <legend>Estado de evidencia</legend>
    <?php foreach (ESTADOS_EVIDENCIA as $valor => $texto): ?><?= $casilla('estado', $valor, $texto) ?><?php endforeach; ?>
  </fieldset>
  <fieldset>
    <legend>Vigencia</legend>
    <?php foreach (VIGENCIAS as $valor => $texto): ?><?= $casilla('vigencia', $valor, $texto) ?><?php endforeach; ?>
  </fieldset>
  <button type="submit" class="boton">Filtrar</button>
  <?php if ($hayFiltro): ?><a class="boton secundario" href="<?= e(url('directorio')) ?>">Quitar filtros</a><?php endif; ?>
</form>

<p class="resumen">
  <?= $hayFiltro ? 'Filtro activo. ' : '' ?>
  Mostrando <?= e(count($cargos)) ?> cargo(s) y <?= e(count($personas)) ?> persona(s).
  Solo se muestran las versiones vigentes de cada afirmación; el historial está en el detalle (P3).
</p>

<?php if ($organizacion !== null): ?>
  <section>
    <h2>Organización</h2>
    <p>
      <strong><?= e($organizacion['razon_social']) ?></strong>
      (<?= e($organizacion['nombre_comercial']) ?>) · dominio oficial <?= e($organizacion['dominio_oficial']) ?>
    </p>
    <?= $listaAfirmaciones($afirmacionesOrganizacion) ?>
  </section>
<?php endif; ?>

<section>
  <h2>Cargos</h2>
  <?php if ($cargos === []): ?>
    <p class="vacio">Sin resultados bajo el filtro activo.</p>
  <?php else: ?>
    <table class="tabla">
      <thead>
        <tr><th>Cargo</th><th>Familia · nivel</th><th>Titular</th><th>Afirmaciones vigentes</th></tr>
      </thead>
      <tbody>
        <?php foreach ($cargos as $cargo): ?>
          <tr>
            <td>
              <a href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>"><?= e($cargo['titulo_original']) ?></a>
              <?= etiquetaSiSimulado($cargo['codigo']) ?><br>
              <small><?= e($cargo['codigo']) ?> · idioma <?= e($cargo['idioma_titulo']) ?>
                <?php if ($cargo['titulo_traducido'] !== null): ?> · traducción: <?= e($cargo['titulo_traducido']) ?><?php endif; ?>
              </small>
            </td>
            <td><?= e($cargo['familia']) ?> · <?= e($cargo['nivel']) ?></td>
            <td>
              <?php if ($cargo['titulares'] === []): ?>
                <span class="etiqueta sin-vinculo">Sin titular</span>
              <?php else: ?>
                <?php foreach ($cargo['titulares'] as $titular): ?>
                  <a href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $titular['id']])) ?>"><?= e($titular['identificador']) ?></a>
                  <?= etiquetaSiSimulado($titular['identificador']) ?><br>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
            <td><?= $listaAfirmaciones($cargo['afirmaciones']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<section>
  <h2>Personas</h2>
  <?php if ($personas === []): ?>
    <p class="vacio">Sin resultados bajo el filtro activo.</p>
  <?php else: ?>
    <table class="tabla">
      <thead>
        <tr><th>Persona</th><th>Cargo</th><th>Afirmaciones vigentes</th></tr>
      </thead>
      <tbody>
        <?php foreach ($personas as $persona): ?>
          <tr>
            <td>
              <a href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $persona['id']])) ?>"><?= e($persona['identificador']) ?></a>
              <?= etiquetaSiSimulado($persona['identificador']) ?><br>
              <small><?= e($persona['nombre']) ?></small>
            </td>
            <td>
              <?php if ($persona['cargos'] === []): ?>
                <span class="etiqueta sin-vinculo">Sin cargo conocido</span>
              <?php else: ?>
                <?php foreach ($persona['cargos'] as $cargo): ?>
                  <a href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>"><?= e($cargo['titulo_original']) ?></a>
                  <?= etiquetaSiSimulado($cargo['codigo']) ?><br>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
            <td><?= $listaAfirmaciones($persona['afirmaciones']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
