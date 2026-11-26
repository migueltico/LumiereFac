(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = { filas: document.querySelectorAll('productos-tabla tbody tr').length };

  // Editar primera fila
  const editar = document.querySelector('productos-tabla .EditProductBtn');
  out.hayEditar = Boolean(editar);
  editar.click();
  await sleep(1800);
  out.modalEditar = Boolean(document.querySelector('.app-modal-fondo'));
  const campos = document.querySelectorAll('.app-modal input.form-control');
  out.descripcionEditar = campos[0] ? campos[0].value : null;
  out.opcionesCategoria = document.querySelectorAll('.app-modal select')[0] ? document.querySelectorAll('.app-modal select')[0].options.length : 0;
  out.categoriaSeleccionada = document.querySelectorAll('.app-modal select')[0] ? document.querySelectorAll('.app-modal select')[0].value : null;
  const cerrar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cerrar) cerrar.click();
  await sleep(400);

  // Nuevo + validación
  const nuevo = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo producto'));
  out.hayNuevo = Boolean(nuevo);
  if (nuevo) nuevo.click();
  await sleep(500);
  out.modalNuevo = Boolean(document.querySelector('.app-modal-fondo'));
  const guardar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar'));
  if (guardar) guardar.click();
  await sleep(400);
  out.erroresValidacion = [...document.querySelectorAll('.app-modal .app-error')].map((e) => e.textContent.trim());
  const cerrar2 = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cerrar2) cerrar2.click();
  await sleep(300);

  // Imágenes
  const ver = document.querySelector('productos-tabla .SeeImgProduct');
  out.hayVer = Boolean(ver);
  if (ver) {
    ver.click();
    await sleep(700);
    out.modalImagenes = Boolean(document.querySelector('.app-modal'));
    out.textoImagenes = (document.querySelector('.app-modal .app-nota') || {}).textContent || null;
    const cerrar3 = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cerrar'));
    if (cerrar3) cerrar3.click();
    await sleep(300);
  }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
