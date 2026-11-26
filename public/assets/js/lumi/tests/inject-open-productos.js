(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/inventario/listarproductos');
  await sleep(2200);
  return JSON.stringify({
    filas: document.querySelectorAll('productos-tabla tbody tr').length,
    paginaciones: document.querySelectorAll('productos-tabla lumi-pagination').length,
    codigos: document.querySelectorAll('productos-tabla .producto-codigo svg').length,
    acciones: document.querySelectorAll('productos-tabla tbody tr:first-child .productos-acciones .btn').length,
    total: (document.querySelector('productos-tabla .productos-total') || {}).textContent || null
  });
})();
