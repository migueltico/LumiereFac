(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = {};
  out.caja = (document.querySelector('.app-cabecera-acciones .app-chip') || {}).textContent || null;

  const busqueda = document.querySelector('.app-pos-busqueda input');
  busqueda.value = '7840';
  busqueda.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-pos-busqueda button')][0].click();
  await sleep(1500);
  out.resultados = document.querySelectorAll('.app-pos-resultado').length;

  const resultado = document.querySelector('.app-pos-resultado');
  out.producto = resultado ? resultado.textContent.trim() : null;
  if (resultado) resultado.click();
  await sleep(500);
  out.filasCarrito = document.querySelectorAll('.app-pos-tabla tbody tr').length;
  out.total = (document.querySelector('.app-pos-total-grande strong') || {}).textContent || null;

  const monto = document.querySelector('input[type="number"][step="0.01"]');
  if (monto) { monto.value = '1000'; monto.dispatchEvent(new Event('input', { bubbles: true })); }
  await sleep(300);

  const boton = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Facturar ₡'));
  out.hayBoton = Boolean(boton);
  if (boton) boton.click();
  await sleep(3000);

  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  const frame = document.querySelector('.app-recibo-iframe');
  out.recibo = frame ? frame.srcdoc.length : 0;
  out.modal = Boolean(document.querySelector('.app-modal-fondo'));
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
