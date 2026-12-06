// P4: muestra la vigencia que se calculará con la fuente elegida.
// Es solo una vista previa: el servidor la recalcula al guardar (R-06).
(function () {
  var fuente = document.getElementById('fuente_id');
  var salida = document.getElementById('vigencia-calculada');
  var plantilla = document.getElementById('etiquetas-vigencia');
  if (!fuente || !salida || !plantilla) { return; }

  fuente.addEventListener('change', function () {
    var vigencia = fuente.options[fuente.selectedIndex].getAttribute('data-vigencia');
    var etiqueta = vigencia ? plantilla.content.querySelector('[data-vigencia="' + vigencia + '"]') : null;
    salida.textContent = '';
    if (etiqueta) {
      salida.appendChild(etiqueta.firstElementChild.cloneNode(true));
    } else {
      var vacio = document.createElement('span');
      vacio.className = 'vacio';
      vacio.textContent = 'elija una fuente';
      salida.appendChild(vacio);
    }
  });
})();
