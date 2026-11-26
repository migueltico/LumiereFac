(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const pasos = [];
  await sleep(2200);
  const out = { filas: document.querySelectorAll('clientes-tabla tbody tr').length };

  // 1) abrir modal nuevo
  const botonNuevo = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo cliente'));
  out.hayBotonNuevo = Boolean(botonNuevo);
  if (botonNuevo) botonNuevo.click();
  await sleep(300);
  out.modalNuevo = Boolean(document.querySelector('.app-modal-fondo'));
  pasos.push('modal-nuevo');

  // 2) validación sin nombre
  const guardar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar'));
  if (guardar) guardar.click();
  await sleep(300);
  out.errorValidacion = (document.querySelector('.app-modal .app-error') || {}).textContent || null;
  pasos.push('validacion');

  // cerrar
  const cancelar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cancelar) cancelar.click();
  await sleep(300);
  out.modalCerrado = !document.querySelector('.app-modal-fondo');

  // 3) editar primera fila
  const editar = document.querySelector('clientes-tabla .clientes_EditBtn');
  out.hayEditar = Boolean(editar);
  if (editar) editar.click();
  await sleep(1600);
  const campoNombre = document.querySelector('.app-modal input');
  out.modalEditar = Boolean(document.querySelector('.app-modal-fondo'));
  out.nombreEditar = campoNombre ? campoNombre.value : null;
  pasos.push('editar');
  const cerrarEditar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cerrarEditar) cerrarEditar.click();
  await sleep(300);

  // 4) navegar por el menú a Inicio
  const inicio = [...document.querySelectorAll('.app-item')].find((b) => b.textContent.trim() === 'Inicio');
  if (inicio) inicio.click();
  await sleep(900);
  out.urlInicio = location.pathname;
  out.h1 = (document.querySelector('.app-pagina h1') || {}).textContent || null;
  pasos.push('inicio');

  // 5) atrás del navegador
  history.back();
  await sleep(900);
  out.urlAtras = location.pathname;
  out.filasAtras = document.querySelectorAll('clientes-tabla tbody tr').length;

  out.errores = window.__lumiErrors || null;
  out.pasos = pasos;
  return JSON.stringify(out);
})();
