(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/clientes/lista');
  await sleep(1600);
  const cabeceras = document.querySelectorAll('clientes-tabla thead th');
  const nombre = (fila) => (fila ? fila.children[1].textContent.trim() : null);
  cabeceras[1].click();
  await sleep(250);
  const asc = nombre(document.querySelector('clientes-tabla tbody tr'));
  cabeceras[1].click();
  await sleep(250);
  const desc = nombre(document.querySelector('clientes-tabla tbody tr'));
  return JSON.stringify({
    ascendente: asc,
    descendente: desc,
    indicador: (document.querySelector('clientes-tabla .lumi-th-activa') || {}).textContent || null
  });
})();
