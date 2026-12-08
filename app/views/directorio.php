<?php
/** @var array $filtros */
/** @var bool $filtraEvidencia */
/** @var bool $filtraCargo */
/** @var ?array $organizacion */
/** @var array $afirmacionesOrganizacion */
/** @var array $cargos */
/** @var array $personas */
/** @var bool $soloBrechas */

$hayFiltro = $filtraEvidencia || $filtraCargo || $soloBrechas;
// Filtros rápidos: enlaces GET con los mismos parámetros que el formulario.
$urlBrechas = url('directorio', ['vista' => 'brechas']);
$urlHechoSugerido = url('directorio', ['estado' => ['confirmado_cliente', 'sugerido_preverix']]);
$esHechoSugerido = !$soloBrechas && !$filtraCargo && $filtros['vigencia'] === []
    && $filtros['estado'] === ['confirmado_cliente', 'sugerido_preverix'];
$sinRegistros = $filtraEvidencia ? 'Sin resultados bajo el filtro activo.' : 'Sin afirmaciones registradas.';

/** Casilla de filtro; marca las opciones activas. */
$casilla = static function (string $grupo, string $valor, string $texto) use ($filtros): string {
    $marcada = in_array($valor, $filtros[$grupo], true) ? ' checked' : '';
    return '<label class="opcion"><input type="checkbox" name="' . e($grupo) . '[]" value="' . e($valor) . '"'
        . $marcada . '> <span>' . e($texto) . '</span></label>';
};

/**
 * Lista de afirmaciones vigentes. Cada una muestra su estado de evidencia y su
 * vigencia (INV-5). Lo sugerido lleva la clase dato-sugerido (borde punteado
 * ámbar); los demás estados, dato-hecho.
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
            : '<a href="' . e($a['enlace']) . '" target="_blank" rel="noopener noreferrer">Fuente oficial ↗</a>';
        $html .= '<li class="afirmacion ' . $clase . '">'
            . '<div class="afirmacion-texto"><span class="atributo">' . e($a['atributo']) . '</span> · ' . e($a['valor']) . '</div>'
            . etiquetaEstado($a['estado_evidencia']) . etiquetaVigencia($a['vigencia'])
            . ((int) $a['version'] > 1 ? '<span class="etiqueta">v' . e($a['version']) . '</span>' : '')
            . '<small class="afirmacion-fuente">' . $fuente . '</small>'
            . '</li>';
    }
    return $html . '</ul>';
};
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <h1 class="pagina-titulo"><span class="pagina-codigo">P2</span>Directorio</h1>
    <p class="pagina-descripcion">Lista los cargos y las personas de Minera Las Bambas con el estado de evidencia y la vigencia de cada dato, y permite filtrarlos. Solo muestra versiones vigentes; el historial está en el detalle (P3).</p>
  </header>

  <nav class="filtros-rapidos" aria-label="Filtros rápidos">
    <span class="etiqueta-campo">Filtros rápidos</span>
    <a class="boton boton-pequeno<?= $soloBrechas ? '' : ' boton-secundario' ?>" href="<?= e($urlBrechas) ?>"<?= $soloBrechas ? ' aria-current="true"' : '' ?>>Brechas: sin titular / sin cargo (V3)</a>
    <a class="boton boton-pequeno<?= $esHechoSugerido ? '' : ' boton-secundario' ?>" href="<?= e($urlHechoSugerido) ?>"<?= $esHechoSugerido ? ' aria-current="true"' : '' ?>>Hecho vs. sugerido (V5)</a>
    <?php if ($hayFiltro): ?><a class="filtros-rapidos-quitar" href="<?= e(url('directorio')) ?>">Quitar filtros</a><?php endif; ?>
  </nav>

  <?php if ($soloBrechas): ?>
    <p class="aviso aviso-info"><span><strong>Vista de brechas.</strong> Solo se muestran los cargos sin titular y las personas sin cargo conocido (INV-3). Un vacío no demuestra que el dato no exista.</span></p>
  <?php endif; ?>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo">Filtros</h2>
      <span class="nota-inv">Combinables · INV-5: siete estados de evidencia y tres valores de vigencia del dato</span>
    </div>
    <form method="get" action="<?= e(recurso('')) ?>">
      <input type="hidden" name="r" value="directorio">
      <div class="filtros-rejilla">
        <fieldset class="filtro-grupo">
          <legend>Familia</legend>
          <?php foreach (DirectorioModel::FAMILIAS as $valor): ?><?= $casilla('familia', $valor, $valor) ?><?php endforeach; ?>
        </fieldset>
        <fieldset class="filtro-grupo">
          <legend>Nivel</legend>
          <?php foreach (DirectorioModel::NIVELES as $valor): ?><?= $casilla('nivel', $valor, $valor) ?><?php endforeach; ?>
        </fieldset>
        <fieldset class="filtro-grupo">
          <legend>Estado de evidencia</legend>
          <?php foreach (ESTADOS_EVIDENCIA as $valor => $texto): ?><?= $casilla('estado', $valor, $texto) ?><?php endforeach; ?>
        </fieldset>
        <fieldset class="filtro-grupo">
          <legend>Vigencia del dato</legend>
          <?php foreach (VIGENCIAS as $valor => $texto): ?><?= $casilla('vigencia', $valor, $texto) ?><?php endforeach; ?>
        </fieldset>
      </div>
      <div class="filtros-acciones">
        <button type="submit" class="boton">Aplicar filtros</button>
        <?php if ($hayFiltro): ?><a class="boton boton-secundario" href="<?= e(url('directorio')) ?>">Quitar filtros</a><?php endif; ?>
        <?php if ($hayFiltro): ?><p class="resumen"><strong>Filtro activo.</strong></p><?php endif; ?>
      </div>
    </form>
  </section>

  <?php if ($organizacion !== null): ?>
    <section class="tarjeta">
      <div class="tarjeta-cabecera">
        <h2 class="tarjeta-titulo">Organización</h2>
        <span class="nota-inv">Única organización real · fuentes oficiales de lasbambas.com</span>
      </div>
      <p class="organizacion-datos">
        <strong><?= e($organizacion['razon_social']) ?></strong>
        (<?= e($organizacion['nombre_comercial']) ?>) · dominio oficial <?= e($organizacion['dominio_oficial']) ?>
      </p>
      <?= $listaAfirmaciones($afirmacionesOrganizacion) ?>
    </section>
  <?php endif; ?>

  <p class="leyenda-conteo">
    <strong><?= e(count($cargos)) ?> cargos</strong> · <strong><?= e(count($personas)) ?> personas</strong> ·
    <span class="etiqueta estado estado-sugerido_preverix">Sugerido por PREVERIX</span> indica una inferencia, no un hecho
  </p>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo">Cargos (<?= e(count($cargos)) ?>)</h2>
      <span class="nota-inv">INV-2 · título original y traducción separados · INV-3 · un cargo puede existir sin titular</span>
    </div>
    <?php if ($cargos === []): ?>
      <p class="vacio">Sin resultados bajo el filtro activo.</p>
    <?php else: ?>
      <div class="tabla-marco">
        <table class="tabla">
          <thead>
            <tr><th>Cargo</th><th>Familia · nivel</th><th>Titular</th><th>Afirmaciones vigentes</th></tr>
          </thead>
          <tbody>
            <?php foreach ($cargos as $cargo): ?>
              <tr>
                <td>
                  <a class="cargo-titulo" href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>"><?= e($cargo['titulo_original']) ?></a><span class="chip-idioma" title="Idioma del título original"><?= e(mb_strtoupper($cargo['idioma_titulo'])) ?></span>
                  <span class="traduccion"><?= $cargo['titulo_traducido'] !== null
                      ? 'Traducción: ' . e($cargo['titulo_traducido'])
                      : 'Sin traducción' ?></span>
                  <span class="codigo"><?= e($cargo['codigo']) ?> <?= etiquetaSiSimulado($cargo['codigo']) ?></span>
                </td>
                <td><?= e($cargo['familia'] ?? 'Sin clasificar') ?><br><span class="traduccion"><?= e($cargo['nivel'] ?? '—') ?></span></td>
                <td>
                  <?php if ($cargo['titulares'] === []): ?>
                    <span class="etiqueta sin-vinculo">Sin titular</span>
                    <span class="nota-inv">INV-3</span>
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
      </div>
    <?php endif; ?>
  </section>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo">Personas (<?= e(count($personas)) ?>) · sin datos de contacto (INV-8)</h2>
      <span class="nota-inv">INV-3 · una persona puede existir sin cargo · INV-8 · código DEMO-</span>
    </div>
    <?php if ($personas === []): ?>
      <p class="vacio">Sin resultados bajo el filtro activo.</p>
    <?php else: ?>
      <div class="tabla-marco">
        <table class="tabla">
          <thead>
            <tr><th>Persona</th><th>Cargo</th><th>Afirmaciones vigentes</th></tr>
          </thead>
          <tbody>
            <?php foreach ($personas as $persona): ?>
              <tr>
                <td>
                  <a class="cargo-titulo" href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $persona['id']])) ?>"><?= e($persona['identificador']) ?></a>
                  <?= etiquetaSiSimulado($persona['identificador']) ?>
                  <span class="traduccion"><?= e($persona['nombre']) ?></span>
                </td>
                <td>
                  <?php if ($persona['cargos'] === []): ?>
                    <span class="etiqueta sin-vinculo">Sin cargo conocido</span>
                    <span class="nota-inv">INV-3</span>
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
      </div>
    <?php endif; ?>
  </section>
</div>
