(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = { cajas: document.querySelectorAll('.app-caja-card').length };

  const cerrar = [...document.querySelectorAll('.app-caja-card button')].find((b) => b.textContent.includes('Cerrar caja'));
  out.hayCerrar = Boolean(cerrar);
  if (cerrar) {
    cerrar.click();
    await sleep(1500);
    out.modalCerrar = Boolean(document.querySelector('.app-modal-fondo'));
    out.totalesSistema = [...document.querySelectorAll('.app-detalle-totales div')].slice(0, 4).map((d) => d.textContent.trim());
    const cancelar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar'));
    if (cancelar) cancelar.click();
    await sleep(300);
  }

  const nueva = [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Abrir nueva caja'));
  out.hayNueva = Boolean(nueva);
  if (nueva) {
    nueva.click();
    await sleep(400);
    out.modalNueva = Boolean(document.querySelector('.app-modal-fondo'));
    [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Crear caja')).click();
    await sleep(300);
    out.validacion = (document.querySelector('.app-modal .app-error') || {}).textContent || null;
    [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cancelar')).click();
    await sleep(300);
  }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
