(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(4500);
  const out = {};

  const nuevo = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo producto'));
  out.hayNuevo = Boolean(nuevo);
  nuevo.click();
  await sleep(900);
  const modal = document.querySelector('.app-modal');
  out.modalVisible = Boolean(modal);
  out.titulo = modal ? (modal.querySelector('h2') || {}).textContent : null;
  out.campos = [...modal.querySelectorAll('input, select, textarea')].map((c) => ({ tag: c.tagName, type: c.type, id: c.id || null }));
  out.etiquetas = [...modal.querySelectorAll('.app-campo > span')].map((s) => s.textContent.trim());
  out.checkboxes = [...modal.querySelectorAll('input[type=checkbox]')].map((c) => ({ checked: c.checked, label: (c.closest('label') || {}).innerText }));
  out.tieneGenerarCodigo = [...modal.querySelectorAll('button')].some((b) => /generar/i.test(b.textContent));
  out.tieneUpload = Boolean(modal.querySelector('input[type=file]'));

  // Guardar vacío -> validaciones
  const guardar = [...modal.querySelectorAll('.app-modal-pie button')].find((b) => /Guardar/.test(b.textContent));
  guardar.click();
  await sleep(800);
  out.erroresValidacion = [...document.querySelectorAll('.app-modal .app-error')].map((e) => e.textContent.trim());
  out.modalSigueAbierto = Boolean(document.querySelector('.app-modal'));
  out.camposInvalidos = [...document.querySelectorAll('.app-modal .form-control')].filter((c) => c.getAttribute('aria-invalid') === 'true').length;
  out.hayClaseInvalida = document.querySelectorAll('.app-modal .is-invalid').length;

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
