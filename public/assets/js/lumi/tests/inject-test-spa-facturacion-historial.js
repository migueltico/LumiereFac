(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };
  const ver = document.querySelector('button[data-accion="detalle"]');
  out.hayVer = Boolean(ver);
  ver.click();
  await sleep(400);
  out.modal = Boolean(document.querySelector('.app-modal-fondo'));
  out.tituloModal = (document.querySelector('.app-modal-cabecera h2') || {}).textContent || null;
  out.totales = [...document.querySelectorAll('.app-detalle-totales div')].map((d) => d.textContent.trim());
  out.filasDetalle = document.querySelectorAll('.app-modal tbody tr').length;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
