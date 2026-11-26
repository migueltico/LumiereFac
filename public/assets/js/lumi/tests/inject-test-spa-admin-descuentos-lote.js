(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.confirm = () => true;
  await sleep(2400);
  const out = {};

  const selectDescuento = document.querySelector('.app-campos select');
  out.opcionesDescuento = selectDescuento ? selectDescuento.options.length : 0;
  const descuentoId = selectDescuento && selectDescuento.options[1] ? selectDescuento.options[1].value : '';
  if (selectDescuento && descuentoId) {
    selectDescuento.value = descuentoId;
    selectDescuento.dispatchEvent(new Event('change', { bubbles: true }));
  }
  out.descuentoId = descuentoId;

  const buscarInput = document.querySelector('.app-busqueda input');
  buscarInput.value = '895737649';
  buscarInput.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-busqueda button')][0].click();
  await sleep(1600);
  out.filasResultado = document.querySelectorAll('lumi-table tbody tr').length;

  const checkbox = document.querySelector('lumi-table tbody input[type="checkbox"]');
  out.hayCheckbox = Boolean(checkbox);
  if (checkbox) checkbox.click();
  await sleep(300);
  out.chips = document.querySelectorAll('.app-chip').length;

  const aplicar = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Aplicar descuento'));
  if (aplicar) aplicar.click();
  await sleep(2000);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
