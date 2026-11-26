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
  out.nombreModal = inputs[0] ? inputs[0].value : null;
  out.descuentoModal = inputs[1] ? inputs[1].value : null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);

  // Crear oferta de prueba
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nueva oferta')).click();
  await sleep(500);
  const campos = document.querySelectorAll('.app-modal input');
  // [nombreOferta, descuento, cantidad] + checkbox unica
  campos[0].value = 'PRUEBA SPA OFERTA';
  campos[0].dispatchEvent(new Event('input', { bubbles: true }));
  campos[1].value = '10';
  campos[1].dispatchEvent(new Event('input', { bubbles: true }));
  campos[2].value = '1';
  campos[2].dispatchEvent(new Event('input', { bubbles: true }));
  const area = document.querySelector('.app-modal textarea');
  area.value = '895737649';
  area.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(300);
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar')).click();
  await sleep(1800);
  out.avisoCrear = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.creada = [...document.querySelectorAll('lumi-table tbody tr')].some((f) => f.textContent.includes('PRUEBA SPA OFERTA'));

  // Eliminarla
  window.confirm = () => true;
  const fila = [...document.querySelectorAll('lumi-table tbody tr')].find((f) => f.textContent.includes('PRUEBA SPA OFERTA'));
  if (fila) {
    fila.querySelector('button[data-accion="eliminar"]').click();
    await sleep(1600);
    out.eliminada = ![...document.querySelectorAll('lumi-table tbody tr')].some((f) => f.textContent.includes('PRUEBA SPA OFERTA'));
  }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
