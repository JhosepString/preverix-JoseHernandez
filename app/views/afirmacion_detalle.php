<?php
/** @var array $cargos     lista para el selector */
/** @var array $personas   lista para el selector */
/** @var string $seleccion  «cargo:N», «persona:N» o '' */
/** @var ?array $sujeto     null si todavía no se eligió ningún registro */
/** @var string $tipo  'cargo' | 'persona' (solo con sujeto) */
/** @var array $relacionados */
/** @var array $atributos  [atributo => [cadena de versiones, más reciente primero]] */

$haySujeto = $sujeto !== null;
$esCargo = $haySujeto && $tipo === 'cargo';
$codigo = $haySujeto ? ($esCargo ? $sujeto['codigo'] : $sujeto['identificador']) : null;
$sel = static fn (string $opcion): string => $seleccion === $opcion ? ' selected' : '';

/** Enlace clicable solo para http(s); cualquier otro esquema se muestra como texto. */
$enlaceFuente = static function (string $enlace): string {
    return preg_match('#^https?://#i', $enlace)
        ? '<a class="fuente-enlace" href="' . e($enlace) . '" target="_blank" rel="noopener noreferrer">' . e($enlace) . '</a>'
        : '<span class="fuente-enlace">' . e($enlace) . '</span>';
};
?>
<div class="pagina">
  <header class="pagina-cabecera">
    <a class="pagina-volver" href="<?= e(url('directorio')) ?>">← Volver al directorio</a>
    <h1 class="pagina-titulo"><span class="pagina-codigo">P3</span>Detalle con evidencia</h1>
    <p class="pagina-descripcion">Muestra, atributo por atributo, qué se sabe de un cargo o de una persona: cada dato con su fuente, sus dos fechas, su estado de evidencia, su vigencia y su historial de versiones.</p>
  </header>

  <?php if (!empty($flash)): ?>
    <p class="aviso aviso-exito" role="status"><span><?= e($flash) ?></span></p>
  <?php endif; ?>

  <!-- Selector de registro: sin JS envía «sujeto=…» y el servidor redirige a ?tipo=…&id=… -->
  <section class="tarjeta">
    <form method="get" action="<?= e(recurso('')) ?>" class="selector-sujeto"
          data-destino="<?= e(url('detalle')) ?>">
      <input type="hidden" name="r" value="detalle">
      <div class="campo">
        <label for="selector-sujeto">Cargo o persona</label>
        <span class="nota-inv">INV-3 · cargo y persona son entidades distintas</span>
        <select id="selector-sujeto" name="sujeto">
          <option value=""<?= $sel('') ?>>— Elija un cargo o una persona —</option>
          <optgroup label="Cargos">
            <?php foreach ($cargos as $c): ?>
              <?php $v = 'cargo:' . $c['id']; ?>
              <option value="<?= e($v) ?>"<?= $sel($v) ?>><?= e($c['codigo'] ?? 'cargo #' . $c['id']) ?> · <?= e($c['titulo_original']) ?></option>
            <?php endforeach; ?>
          </optgroup>
          <optgroup label="Personas">
            <?php foreach ($personas as $p): ?>
              <?php $v = 'persona:' . $p['id']; ?>
              <option value="<?= e($v) ?>"<?= $sel($v) ?>><?= e($p['identificador']) ?> · <?= e($p['nombre']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        </select>
      </div>
      <button type="submit" class="boton">Ver detalle</button>
    </form>
  </section>

  <?php if (!$haySujeto): ?>
    <p class="aviso aviso-info"><span>Elija un cargo o una persona para ver su evidencia.</span></p>
  <?php else: ?>

  <section class="tarjeta">
    <?php if ($esCargo): ?>
      <div class="ficha-cabecera">
        <h2 class="tarjeta-titulo">Cargo <?= e($sujeto['codigo']) ?></h2>
        <?= etiquetaSiSimulado($sujeto['codigo']) ?>
        <a class="boton boton-secundario boton-pequeno ficha-accion"
           href="<?= e(url('afirmacion', ['sujeto' => 'cargo:' . $sujeto['id']])) ?>">+ Registrar afirmación para este cargo</a>
      </div>

      <!-- INV-2: título original, idioma y traducción en campos separados -->
      <div class="titulos-separados">
        <div class="caja-campo">
          <span class="caja-etiqueta">Título original (tal como en la fuente)</span>
          <span class="caja-valor" lang="<?= e($sujeto['idioma_titulo']) ?>"><?= e($sujeto['titulo_original']) ?><span class="chip-idioma" title="Idioma del título original"><?= e(mb_strtoupper($sujeto['idioma_titulo'])) ?></span></span>
          <span class="nota-inv">INV-2 · campo separado</span>
        </div>
        <div class="caja-campo">
          <span class="caja-etiqueta">Traducción</span>
          <?php if ($sujeto['titulo_traducido'] !== null): ?>
            <span class="caja-valor"><?= e($sujeto['titulo_traducido']) ?></span>
          <?php else: ?>
            <span class="caja-valor vacio">Sin traducción</span>
          <?php endif; ?>
          <span class="nota-inv">INV-2 · campo separado</span>
        </div>
      </div>

      <dl class="pares">
        <div class="par">
          <dt>Idioma del título original</dt>
          <dd><?= e($sujeto['idioma_titulo']) ?><span class="nota-inv">INV-2 · campo separado</span></dd>
        </div>
        <div class="par">
          <dt>Familia</dt>
          <dd><?= e($sujeto['familia'] ?? 'Sin clasificar') ?></dd>
        </div>
        <div class="par">
          <dt>Nivel</dt>
          <dd><?= e($sujeto['nivel'] ?? 'Sin clasificar') ?></dd>
        </div>
        <div class="par">
          <dt>Titular</dt>
          <dd>
            <?php if ($relacionados === []): ?>
              <span class="etiqueta sin-vinculo">Sin titular</span>
              <span class="nota-inv">INV-3 · el cargo existe aunque no tenga titular</span>
            <?php else: ?>
              <?php foreach ($relacionados as $persona): ?>
                <a href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $persona['id']])) ?>"><?= e($persona['identificador']) ?></a>
                <?= etiquetaSiSimulado($persona['identificador']) ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </dd>
        </div>
      </dl>
    <?php else: ?>
      <div class="ficha-cabecera">
        <h2 class="tarjeta-titulo">Persona <?= e($sujeto['identificador']) ?></h2>
        <?= etiquetaSiSimulado($sujeto['identificador']) ?>
        <a class="boton boton-secundario boton-pequeno ficha-accion"
           href="<?= e(url('afirmacion', ['sujeto' => 'persona:' . $sujeto['id']])) ?>">+ Registrar afirmación para esta persona</a>
      </div>
      <dl class="pares">
        <div class="par">
          <dt>Nombre</dt>
          <dd><?= e($sujeto['nombre']) ?><span class="nota-inv">INV-8 · simulado, sin datos de contacto</span></dd>
        </div>
        <div class="par">
          <dt>Cargo</dt>
          <dd>
            <?php if ($relacionados === []): ?>
              <span class="etiqueta sin-vinculo">Sin cargo conocido</span>
              <span class="nota-inv">INV-3 · la persona existe aunque no tenga cargo</span>
            <?php else: ?>
              <?php foreach ($relacionados as $cargo): ?>
                <a href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>"><?= e($cargo['titulo_original']) ?></a>
                <?= etiquetaSiSimulado($cargo['codigo']) ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </dd>
        </div>
      </dl>
    <?php endif; ?>
  </section>

  <section class="tarjeta">
    <div class="tarjeta-cabecera">
      <h2 class="tarjeta-titulo">Afirmaciones, atributo por atributo</h2>
      <span class="nota-inv">INV-6 · historial de versiones, de la más reciente a la más antigua</span>
    </div>

    <?php if ($atributos === []): ?>
      <p class="vacio">Sin afirmaciones registradas. Un resultado vacío no demuestra que el dato no exista.</p>
    <?php endif; ?>

    <?php foreach ($atributos as $atributo => $cadenas): ?>
      <?php $vigentes = array_filter($cadenas, static fn (array $c): bool => (int) $c[0]['es_historico'] === 0); ?>
      <div class="bloque-atributo">
        <h3 class="bloque-atributo-titulo"><code><?= e($atributo) ?></code><span class="nota-inv en-linea">INV-6 · historial de versiones</span></h3>
        <?php if (count($vigentes) > 1): ?>
          <p class="aviso aviso-error"><span><?= etiquetaEstado('pendiente_conflicto') ?>
            Este atributo tiene <?= e(count($vigentes)) ?> valores vigentes de fuentes distintas.</span></p>
        <?php endif; ?>

        <?php foreach ($cadenas as $cadena): ?>
          <div class="tabla-marco">
            <table class="tabla">
              <thead>
                <tr><th>Versión</th><th>Valor y cita</th><th>Evidencia y vigencia del dato</th><th>Fuente y fechas</th><th class="col-accion"></th></tr>
              </thead>
              <tbody>
                <!-- INV-6: versiones de la más reciente a la más antigua -->
                <?php foreach ($cadena as $v): ?>
                  <?php
                    $esVigente = (int) $v['es_historico'] === 0;
                    $clases = ($esVigente ? 'fila-vigente' : 'fila-historica')
                        . ($v['estado_evidencia'] === 'sugerido_preverix' ? ' dato-sugerido' : '');
                  ?>
                  <tr class="<?= e($clases) ?>">
                    <td>
                      <span class="version">v<?= e($v['version']) ?></span>
                      <?= $esVigente
                          ? '<span class="etiqueta marca-vigente">Versión vigente</span>'
                          : '<span class="etiqueta marca-historica">Versión histórica</span>' ?>
                      <?php if ($v['reemplaza_a_id'] !== null): ?>
                        <span class="reemplaza">reemplaza a la afirmación #<?= e($v['reemplaza_a_id']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="valor"><?= e($v['valor']) ?></span>
                      <span class="cita">«<?= e($v['cita_textual']) ?>»</span>
                      <?php if (($v['idioma'] ?? null) !== null): ?>
                        <!-- INV-2 (E13): idioma del valor y traducción en campo aparte -->
                        <span class="fuente-meta">Idioma: <?= e(mb_strtoupper($v['idioma'])) ?>
                          · Traducción: <?= ($v['traduccion_es'] ?? null) !== null ? e($v['traduccion_es']) : '<em class="vacio">sin traducción</em>' ?></span>
                      <?php endif; ?>
                      <?php if (($v['extraccion_id'] ?? null) !== null): ?>
                        <span class="fuente-meta">Extraída por el motor de IA · extracción #<?= e($v['extraccion_id']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= etiquetaEstado($v['estado_evidencia']) ?><br>
                      <span class="etiqueta-mini">Vigencia del dato</span>
                      <?= etiquetaVigencia($v['vigencia']) ?>
                      <?php if ($v['fecha_validacion'] !== null): ?>
                        <span class="validada">validada el <?= e($v['fecha_validacion']) ?></span>
                      <?php endif; ?>
                    </td>
                    <td class="celda-fuente">
                      <?= $enlaceFuente($v['enlace']) ?> <?= etiquetaSiSimulado($v['fuente_codigo']) ?>
                      <span class="fuente-meta">
                        Autor: <?= $v['autor'] !== null ? e($v['autor']) : 'no indicado' ?>
                        <?php if ($v['seccion'] !== null): ?> · Sección: <?= e($v['seccion']) ?><?php endif; ?>
                        · Tipo: <?= e($v['fuente_tipo']) ?>
                        <?php if ((int) ($v['contiene_instrucciones'] ?? 0) === 1): ?>
                          · <span class="etiqueta estado-pendiente_conflicto">⚠ Contiene instrucciones (tratadas como dato)</span>
                        <?php endif; ?>
                      </span>
                      <!-- INV-4: fecha del dato (puede faltar) y fecha de consulta (siempre) por separado -->
                      <div class="fechas">
                        <span><b>Fecha del dato:</b> <?= $v['fecha_dato'] !== null ? e($v['fecha_dato']) : '<em class="vacio">sin fecha del dato</em>' ?></span>
                        <span><b>Fecha de consulta:</b> <?= e($v['fecha_consulta']) ?></span>
                      </div>
                      <span class="nota-inv">INV-4 · fecha de consulta obligatoria; fecha del dato opcional</span>
                    </td>
                    <td class="col-accion">
                      <?php if ($esVigente): ?>
                        <a class="boton boton-pequeno" href="<?= e(url('afirmacion', ['corregir' => $v['id']])) ?>">Corregir (crear v<?= e((int) $v['version'] + 1) ?>)</a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>

<script src="<?= e(recurso('js/detalle.js')) ?>"></script>
