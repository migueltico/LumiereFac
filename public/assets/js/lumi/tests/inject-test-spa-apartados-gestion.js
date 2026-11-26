(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };
  const abonar = document.querySelector('button[data-accion="abonar"]');
  out.hayAbonar = Boolean(abonar);
  if (abonar) { abonar.click(); await sleep(600); }
  out.modalAbono = Boolean(document.querySelector('.app-modal-fondo'));
  const montoInput = document.querySelector('.app-modal input[type="number"]');
  if (montoInput) { montoInput.value = '500'; montoInput.dispatchEvent(new Event('input', { bubbles: true })); }
  await sleep(200);
  const registrar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => b.textContent.includes('Registrar abono'));
  if (registrar) registrar.click();
  await sleep(3000);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.recibo = document.querySelector('.app-recibo-iframe') ? document.querySelector('.app-recibo-iframe').srcdoc.length : 0;
  out.filaDespues = (document.querySelector('lumi-table tbody tr') || {}).textContent || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
