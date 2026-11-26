(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const id = '1000017752';
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };
  const fila = [...document.querySelectorAll('lumi-table tbody tr')].find((tr) => tr.textContent.includes(id));
  out.encontrada = Boolean(fila);
  out.botones = fila ? [...fila.querySelectorAll('button[data-accion]')].map((b) => b.dataset.accion + ':' + b.textContent.trim()) : [];

  if (fila) {
    // abrir modal de productos (mismo flujo que Ver)
    const ver = fila.querySelector('button[data-accion="productos"]');
    ver.click();
    await sleep(1400);
    out.modal = Boolean(document.querySelector('.app-modal-fondo'));
    out.columnas = [...document.querySelectorAll('.app-modal thead th')].map((th) => th.textContent.trim());
    out.filasProductos = document.querySelectorAll('.app-modal tbody tr').length;
    const cerrar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cerrar'));
    if (cerrar) { cerrar.click(); await sleep(300); }

    // cambiar estado (flujo legacy para envío pagado)
    const check = fila.querySelector('button[data-accion="estado"]');
    out.hayCheck = Boolean(check);
    if (check) {
      check.click();
      await sleep(2200);
      out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
      out.sigueFila = [...document.querySelectorAll('lumi-table tbody tr')].some((tr) => tr.textContent.includes(id));
    }
  }
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
