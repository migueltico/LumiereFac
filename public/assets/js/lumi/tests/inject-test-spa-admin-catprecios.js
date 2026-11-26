(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2000);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };

  // Editar primera categoría
  const editar = document.querySelector('button[data-tipo], button[data-accion="editar"]');
  out.hayEditar = Boolean(editar);
  editar.click();
  await sleep(400);
  out.modalEditar = Boolean(document.querySelector('.app-modal-fondo'));
  out.descripcionModal = (document.querySelector('.app-modal input') || {}).value || null;
  out.factorModal = (document.querySelectorAll('.app-modal input')[1] || {}).value || null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);

  // Nueva categoría
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nueva categoría')).click();
  await sleep(400);
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar')).click();
  await sleep(300);
  out.validacion = (document.querySelector('.app-modal .app-error') || {}).textContent || null;

  // Crear categoría de prueba
  const inputs = document.querySelectorAll('.app-modal input');
  inputs[0].value = 'PRUEBA SPA CAT';
  inputs[0].dispatchEvent(new Event('input', { bubbles: true }));
  inputs[1].value = '0.07';
  inputs[1].dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar')).click();
  await sleep(1800);
  out.creada = !document.querySelector('.app-modal-fondo');
  out.avisoCrear = (document.querySelector('.app-aviso') || {}).textContent || null;

  // Eliminar la de prueba
  window.confirm = () => true;
  const filas = [...document.querySelectorAll('lumi-table tbody tr')];
  const fila = filas.find((f) => f.textContent.includes('PRUEBA SPA CAT'));
  out.existePrueba = Boolean(fila);
  if (fila) {
    fila.querySelector('button[data-accion="eliminar"]').click();
    await sleep(1600);
    out.eliminada = ![...document.querySelectorAll('lumi-table tbody tr')].some((f) => f.textContent.includes('PRUEBA SPA CAT'));
  }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
