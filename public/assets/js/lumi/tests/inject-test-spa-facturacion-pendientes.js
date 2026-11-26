(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };
  const ver = document.querySelector('button[data-accion="detalle"]');
  out.hayVer = Boolean(ver);
  ver.click();
  await sleep(1500);
  out.modal = Boolean(document.querySelector('.app-modal-fondo'));
  out.filasDetalle = document.querySelectorAll('.app-modal tbody tr').length;
  out.totalDetalle = (document.querySelector('.app-total-detalle') || {}).textContent || null;
  [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Cerrar')).click();
  await sleep(300);
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
