(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2400);
  const out = { filas: document.querySelectorAll('usuarios-tabla tbody tr').length };

  // Nuevo usuario + validación
  const nuevo = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo usuario'));
  out.hayNuevo = Boolean(nuevo);
  if (nuevo) nuevo.click();
  await sleep(400);
  out.modalNuevo = Boolean(document.querySelector('.app-modal-fondo'));
  const guardar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Guardar'));
  if (guardar) guardar.click();
  await sleep(400);
  out.errorValidacion = (document.querySelector('.app-modal .app-error') || {}).textContent || null;
  const cancelar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cancelar) cancelar.click();
  await sleep(300);

  // Editar primer usuario
  const editar = document.querySelector('usuarios-tabla .btnEditUserId');
  out.hayEditar = Boolean(editar);
  if (editar) editar.click();
  await sleep(1800);
  out.modalEditar = Boolean(document.querySelector('.app-modal-fondo'));
  out.nombreEditar = (document.querySelector('.app-modal input') || {}).value || null;
  out.rolEditar = (document.querySelector('.app-modal select') || {}).value || null;
  if (cancelar) { /* reutiliza */ }
  const cerrarEditar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
  if (cerrarEditar) cerrarEditar.click();
  await sleep(400);

  // Link de contraseña
  const enlaceBtn = document.querySelector('usuarios-tabla .seeLinkBtnUser');
  out.hayEnlace = Boolean(enlaceBtn);
  if (enlaceBtn) {
    enlaceBtn.click();
    await sleep(1600);
    out.modalEnlace = Boolean(document.querySelector('.app-enlace'));
    out.enlace = (document.querySelector('.app-enlace') || {}).value || null;
    const cerrarEnlace = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cerrar'));
    if (cerrarEnlace) cerrarEnlace.click();
    await sleep(300);
  }

  // Navegar a Clientes por el menú y volver a Usuarios
  const itemsMenu = () => [...document.querySelectorAll('.app-item')];
  const clientes = itemsMenu().find((b) => b.textContent.trim() === 'Lista de Clientes');
  if (clientes) clientes.click();
  await sleep(1200);
  out.urlClientes = location.pathname;
  out.filasClientes = document.querySelectorAll('clientes-tabla tbody tr').length;
  const usuariosItem = itemsMenu().find((b) => b.textContent.trim() === 'Lista de Usuarios');
  out.menuUsuariosVisible = Boolean(usuariosItem);
  if (usuariosItem) usuariosItem.click();
  await sleep(1400);
  out.urlUsuarios = location.pathname;
  out.filasVuelta = document.querySelectorAll('usuarios-tabla tbody tr').length;

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
