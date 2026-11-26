(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};

  // Guardar edición sin cambios
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(1600);
  const guardar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar'));
  guardar.click();
  await sleep(2200);
  out.modalCerradoEdicion = !document.querySelector('.app-modal-fondo');
  out.avisoEdicion = (document.querySelector('.app-aviso') || {}).textContent || null;

  // Crear producto de prueba
  const nuevo = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo producto'));
  nuevo.click();
  await sleep(500);
  const campos = document.querySelectorAll('.app-modal input.form-control');
  // [descripcion, descripcion_short, marca, estilo, codigoBarras, ivaValor]
  campos[0].value = 'Producto prueba Lumi SPA';
  campos[0].dispatchEvent(new Event('input', { bubbles: true }));
  campos[4].value = '999000111';
  campos[4].dispatchEvent(new Event('input', { bubbles: true }));
  const selects = document.querySelectorAll('.app-modal select');
  const setSelect = (el, valor) => { el.value = valor; el.dispatchEvent(new Event('change', { bubbles: true })); };
  setSelect(selects[0], '13');
  setSelect(selects[1], '13');
  setSelect(selects[2], '16');
  await sleep(300);
  const guardarNuevo = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar'));
  guardarNuevo.click();
  await sleep(2500);
  out.modalCerradoAlta = !document.querySelector('.app-modal-fondo');
  out.avisoAlta = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
