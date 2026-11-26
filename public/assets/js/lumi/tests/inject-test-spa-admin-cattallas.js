(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2200);
  const tablas = document.querySelectorAll('lumi-table');
  const out = { tablas: tablas.length, categorias: tablas[0] ? tablas[0].querySelectorAll('tbody tr').length : 0, tallas: tablas[1] ? tablas[1].querySelectorAll('tbody tr').length : 0 };

  // Editar categoría
  const editarCat = document.querySelector('button[data-tipo="categoria"]');
  out.hayEditarCat = Boolean(editarCat);
  editarCat.click();
  await sleep(400);
  out.modalCategoria = Boolean(document.querySelector('.app-modal-fondo'));
  out.valorCategoria = (document.querySelector('.app-modal input') || {}).value || null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);

  // Editar talla
  const editarTalla = document.querySelector('button[data-tipo="talla"]');
  out.hayEditarTalla = Boolean(editarTalla);
  editarTalla.click();
  await sleep(400);
  out.modalTalla = Boolean(document.querySelector('.app-modal-fondo'));
  const inputs = document.querySelectorAll('.app-modal input');
  out.descripcionTalla = inputs[0] ? inputs[0].value : null;
  out.tallaTalla = inputs[1] ? inputs[1].value : null;

  // Validación nueva talla
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);
  [...document.querySelectorAll('.app-subcabecera button')].find((b) => b.textContent.includes('Nueva talla')).click();
  await sleep(400);
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar')).click();
  await sleep(300);
  out.validacion = [...document.querySelectorAll('.app-modal .app-error')].map((e) => e.textContent.trim());

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
