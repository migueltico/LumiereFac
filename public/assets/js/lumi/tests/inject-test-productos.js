(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const total = () => (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  window.loadPage(null, '/inventario/listarproductos');
  await sleep(2200);
  const out = {};

  // 1) paginación
  const pag = document.querySelector('productos-tabla lumi-pagination');
  const dos = pag ? Array.from(pag.querySelectorAll('.page-link')).find((b) => b.textContent.trim() === '2') : null;
  if (dos) dos.click();
  await sleep(1000);
  out.pagina2PrimerId = (document.querySelector('productos-tabla tbody tr td') || {}).textContent?.trim() || null;

  // 2) búsqueda
  const buscador = document.querySelector('productos-tabla input[type="search"]');
  buscador.value = 'jean';
  buscador.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(1300);
  out.totalBusqueda = total();
  out.filasBusqueda = document.querySelectorAll('productos-tabla tbody tr').length;

  // 3) inactivos
  const chk = document.querySelector('productos-tabla input[type="checkbox"]');
  chk.click();
  await sleep(1300);
  out.totalInactivos = total();
  chk.click();
  await sleep(1200);

  // limpiar búsqueda
  buscador.value = '';
  buscador.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(1300);

  // 4) modal de edición (handler existente)
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(1400);
  out.modalEditar = Boolean(document.querySelector('#EditProduct.show'));
  out.modalDescripcion = (document.getElementById('EditProduct_descripcion') || {}).value || null;
  if (window.jQuery) window.jQuery('#EditProduct').modal('hide');
  await sleep(600);

  // 5) confirmación de habilitar/inhabilitar (no se confirma)
  document.querySelector('productos-tabla .productos_estadoBtn').click();
  await sleep(700);
  out.dialogo = (document.querySelector('.swal2-title') || {}).textContent || null;
  const cancelar = document.querySelector('.swal2-cancel');
  if (cancelar) cancelar.click();
  await sleep(500);

  return JSON.stringify(out);
})();
