<?php
/** @var string $tipo  'cargo' | 'persona' */
/** @var array $sujeto */
/** @var array $relacionados */
/** @var array $atributos  [atributo => [cadena de versiones, más reciente primero]] */

$esCargo = $tipo === 'cargo';
$codigo = $esCargo ? $sujeto['codigo'] : $sujeto['identificador'];

/** Enlace clicable solo para http(s); cualquier otro esquema se muestra como texto. */
$enlaceFuente = static function (string $enlace): string {
    return preg_match('#^https?://#i', $enlace)
        ? '<a href="' . e($enlace) . '" target="_blank" rel="noopener noreferrer">' . e($enlace) . '</a>'
        : e($enlace);
};
?>
<p><a href="<?= e(url('directorio')) ?>">← Volver al directorio</a></p>

<h1>P3 · Detalle con evidencia</h1>

<?php if (!empty($flash)): ?>
  <p class="aviso ok" role="status"><?= e($flash) ?></p>
<?php endif; ?>

<section class="ficha">
  <?php if ($esCargo): ?>
    <h2>Cargo <?= e($sujeto['codigo']) ?> <?= etiquetaSiSimulado($sujeto['codigo']) ?></h2>
    <!-- INV-2: título original, idioma y traducción en campos separados -->
    <dl class="campos">
      <dt>Título original (tal como en la fuente)</dt>
      <dd lang="<?= e($sujeto['idioma_titulo']) ?>"><strong><?= e($sujeto['titulo_original']) ?></strong></dd>
      <dt>Idioma del título original</dt>
      <dd><?= e($sujeto['idioma_titulo']) ?></dd>
      <dt>Traducción</dt>
      <dd><?= $sujeto['titulo_traducido'] !== null ? e($sujeto['titulo_traducido']) : '<span class="vacio">Sin traducción</span>' ?></dd>
      <dt>Familia · nivel</dt>
      <dd><?= e($sujeto['familia']) ?> · <?= e($sujeto['nivel']) ?></dd>
      <dt>Titular</dt>
      <dd>
        <?php if ($relacionados === []): ?>
          <span class="etiqueta sin-vinculo">Sin titular</span>
        <?php else: ?>
          <?php foreach ($relacionados as $persona): ?>
            <a href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $persona['id']])) ?>"><?= e($persona['identificador']) ?></a>
            <?= etiquetaSiSimulado($persona['identificador']) ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </dd>
    </dl>
  <?php else: ?>
    <h2>Persona <?= e($sujeto['identificador']) ?> <?= etiquetaSiSimulado($sujeto['identificador']) ?></h2>
    <dl class="campos">
      <dt>Nombre</dt>
      <dd><?= e($sujeto['nombre']) ?></dd>
      <dt>Cargo</dt>
      <dd>
        <?php if ($relacionados === []): ?>
          <span class="etiqueta sin-vinculo">Sin cargo conocido</span>
        <?php else: ?>
          <?php foreach ($relacionados as $cargo): ?>
            <a href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>"><?= e($cargo['titulo_original']) ?></a>
            <?= etiquetaSiSimulado($cargo['codigo']) ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </dd>
    </dl>
  <?php endif; ?>
</section>

<h2>Afirmaciones, atributo por atributo</h2>

<?php if ($atributos === []): ?>
  <p class="vacio">Sin afirmaciones registradas. Un resultado vacío no demuestra que el dato no exista.</p>
<?php endif; ?>

<?php foreach ($atributos as $atributo => $cadenas): ?>
  <?php $vigentes = array_filter($cadenas, static fn (array $c): bool => (int) $c[0]['es_historico'] === 0); ?>
  <section class="atributo-bloque">
    <h3><?= e($atributo) ?></h3>
    <?php if (count($vigentes) > 1): ?>
      <p class="aviso error"><?= etiquetaEstado('pendiente_conflicto') ?>
        Este atributo tiene <?= e(count($vigentes)) ?> valores vigentes de fuentes distintas.</p>
    <?php endif; ?>

    <?php foreach ($cadenas as $cadena): ?>
      <table class="tabla historial">
        <thead>
          <tr>
            <th>Versión</th><th>Valor y cita</th><th>Evidencia</th>
            <th>Fuente</th><th>Fecha del dato</th><th>Fecha de consulta</th><th></th>
          </tr>
        </thead>
        <tbody>
          <!-- INV-6: versiones de la más reciente a la más antigua -->
          <?php foreach ($cadena as $v): ?>
            <?php
              $esVigente = (int) $v['es_historico'] === 0;
              $clases = ($esVigente ? 'version-vigente' : 'version-historica')
                  . ($v['estado_evidencia'] === 'sugerido_preverix' ? ' dato-sugerido' : '');
            ?>
            <tr class="<?= e($clases) ?>">
              <td>
                v<?= e($v['version']) ?><br>
                <?= $esVigente
                    ? '<span class="etiqueta marca-vigente">Versión vigente</span>'
                    : '<span class="etiqueta marca-historica">Versión histórica</span>' ?>
                <?php if ($v['reemplaza_a_id'] !== null): ?>
                  <br><small>reemplaza a la afirmación #<?= e($v['reemplaza_a_id']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= e($v['valor']) ?></strong><br>
                <small class="cita">«<?= e($v['cita_textual']) ?>»</small>
              </td>
              <td>
                <?= etiquetaEstado($v['estado_evidencia']) ?><br>
                <?= etiquetaVigencia($v['vigencia']) ?>
                <?php if ($v['fecha_validacion'] !== null): ?>
                  <br><small>validada el <?= e($v['fecha_validacion']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <?= $enlaceFuente($v['enlace']) ?> <?= etiquetaSiSimulado($v['fuente_codigo']) ?><br>
                <small>
                  Autor: <?= $v['autor'] !== null ? e($v['autor']) : 'no indicado' ?>
                  <?php if ($v['seccion'] !== null): ?> · Sección: <?= e($v['seccion']) ?><?php endif; ?>
                  · Tipo: <?= e($v['fuente_tipo']) ?>
                </small>
              </td>
              <!-- INV-4: fecha del dato (puede faltar) y fecha de consulta (siempre) por separado -->
              <td><?= $v['fecha_dato'] !== null ? e($v['fecha_dato']) : '<span class="vacio">Sin fecha del dato</span>' ?></td>
              <td><?= e($v['fecha_consulta']) ?></td>
              <td>
                <?php if ($esVigente): ?>
                  <a class="boton pequeno" href="<?= e(url('afirmacion', ['corregir' => $v['id']])) ?>">Corregir</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
