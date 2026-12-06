// P3: al elegir otro cargo o persona en el selector, abre su detalle.
// Mejora opcional: sin JS, el botón «Ver detalle» envía el formulario y el
// servidor redirige a ?r=detalle&tipo=…&id=… .
(function () {
  var formulario = document.querySelector('.selector-sujeto');
  var lista = document.getElementById('selector-sujeto');
  if (!formulario || !lista) { return; }

  lista.addEventListener('change', function () {
    var partes = /^(cargo|persona):([1-9][0-9]*)$/.exec(lista.value);
    if (!partes) { return; }
    var destino = formulario.getAttribute('data-destino');
    window.location.href = destino
      + '&tipo=' + encodeURIComponent(partes[1])
      + '&id=' + encodeURIComponent(partes[2]);
  });
})();
