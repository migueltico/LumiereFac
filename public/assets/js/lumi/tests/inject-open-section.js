(async function () {
  if (typeof window.loadPage !== 'function') {
    return JSON.stringify({ navego: 'sin loadPage' });
  }

  window.loadPage(null, '/clientes/lista');
  await new Promise(function (resolve) {
    setTimeout(resolve, 1500);
  });

  // El layout de la app deja el .bodyMain con scroll horizontal; para la
  // captura lo devolvemos al inicio.
  var main = document.querySelector('.bodyMain');
  if (main) main.scrollLeft = 0;
  window.scrollTo(0, 0);

  return JSON.stringify({
    navego: 'clientes',
    filas: document.querySelectorAll('clientes-tabla tbody tr').length,
    scrollLeft: main ? main.scrollLeft : null,
  });
})();
