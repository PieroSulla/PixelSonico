
function gzEnviarWhatsApp(e){
  e.preventDefault();
  var form = e.target;
  var nombre = form.querySelector('#gz-c-nombre').value.trim();
  var interes = form.querySelector('#gz-c-interes').value;
  var msj = form.querySelector('#gz-c-msj').value.trim();
  var texto = 'Hola ' + ((window.gzDatos && window.gzDatos.nombre) ? window.gzDatos.nombre : '') + ', soy ' + nombre + '. Interés: ' + interes + '. ' + msj;
  var numero = (window.gzDatos && window.gzDatos.wa) ? window.gzDatos.wa : '';
  window.open('https://wa.me/' + numero + '?text=' + encodeURIComponent(texto), '_blank');
  return false;
}
