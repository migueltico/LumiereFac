(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(3000);
  const out = { roles: document.querySelectorAll('.app-campo select option').length };

  out.rolInicial = document.querySelector('.app-campo select').value;
  out.marcadosAdmin = document.querySelectorAll('.app-permiso input:checked').length;

  const select = document.querySelector('.app-campo select');
  select.value = '3';
  select.dispatchEvent(new Event('change', { bubbles: true }));
  await sleep(1600);
  out.rolCajero = select.value;
  out.marcadosCajero = document.querySelectorAll('.app-permiso input:checked').length;

  // guardar permisos actuales del cajero (sin cambios netos)
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Guardar permisos')).click();
  await sleep(1800);
  out.avisoGuardar = (document.querySelector('.app-aviso') || {}).textContent || null;

  // nuevo rol: validación y cancelar
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Nuevo rol')).click();
  await sleep(400);
  out.modalNuevo = Boolean(document.querySelector('.app-modal-fondo'));
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Crear rol')).click();
  await sleep(300);
  out.validacion = (document.querySelector('.app-modal .app-error') || {}).textContent || null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
  await sleep(300);

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
