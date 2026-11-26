(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2200);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };

  const editar = document.querySelector('button[data-accion="editar"]');
  out.hayEditar = Boolean(editar);
  editar.click();
  await sleep(400);
  out.modalEditar = Boolean(document.querySelector('.app-modal-fondo'));
  const inputs = document.querySelectorAll('.app-modal input');
  out.descripcionModal = inputs[0] ? inputs[0].value : null;
  out.descuentoModal = inputs[1] ? inputs[1].value : null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);

  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo descuento')).click();
  await sleep(400);
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar')).click();
  await sleep(300);
  out.validacion = [...document.querySelectorAll('.app-modal .app-error')].map((e) => e.textContent.trim());
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
