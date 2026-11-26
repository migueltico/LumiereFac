(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const pasos = [];
  await sleep(2400);
  const filas = () => document.querySelectorAll('productos-tabla tbody tr').length;
  const total = () => (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  const out = { filas: filas(), total: total(), paginaciones: document.querySelectorAll('productos-tabla lumi-pagination').length, codigos: document.querySelectorAll('productos-tabla .producto-codigo svg').length };
  pasos.push('inicio');

  const checkbox = document.querySelector('productos-tabla input[type="checkbox"]');
  checkbox.click();
  await sleep(1800);
  out.filasInactivos = filas();
  out.totalInactivos = total();
  pasos.push('inactivos');
  checkbox.click();
  await sleep(1400);

  const editar = document.querySelector('productos-tabla .EditProductBtn');
  out.hayEditar = Boolean(editar);
  editar.click();
  await sleep(1800);
  out.modalEditar = Boolean(document.querySelector('#EditProduct.show'));
  pasos.push('editar');
  if (window.jQuery) window.jQuery('#EditProduct').modal('hide');
  await sleep(500);

  const estado = document.querySelector('productos-tabla .productos_estadoBtn');
  out.hayEstado = Boolean(estado);
  if (estado) {
    estado.click();
    await sleep(900);
    out.dialogo = (document.querySelector('.swal2-title') || {}).textContent || null;
    const cancelar = document.querySelector('.swal2-cancel');
    if (cancelar) cancelar.click();
    await sleep(400);
    pasos.push('estado');
  }

  out.errores = window.__lumiErrors || null;
  out.pasos = pasos;
  return JSON.stringify(out);
})();
