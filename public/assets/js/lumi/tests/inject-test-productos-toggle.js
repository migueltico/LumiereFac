(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const total = () => (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  window.loadPage(null, '/inventario/listarproductos');
  await sleep(2200);
  const antes = total();
  const peticiones = () => performance.getEntriesByType('resource').filter((e) => e.name.includes('productos.json')).length;
  const peticionesAntes = peticiones();

  // confirmar el deshabilitado del primer producto
  document.querySelector('productos-tabla .productos_estadoBtn').click();
  await sleep(600);
  document.querySelector('.swal2-confirm').click();
  await sleep(1600);
  const despues = total();

  // puente con el JS viejo (alta/edición)
  window.dispatchEvent(new CustomEvent('productos:actualizados'));
  await sleep(900);

  return JSON.stringify({ antes, despues, peticionesAntes, peticionesDespues: peticiones() });
})();
