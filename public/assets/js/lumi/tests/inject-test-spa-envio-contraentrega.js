(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};
  [...document.querySelectorAll('.app-pos-tipos button')].find((b) => b.textContent.trim() === 'Envío').click();
  await sleep(400);
  const envioInput = document.querySelector('.app-pos-envio input[type="number"]');
  if (envioInput) { envioInput.value = '1000'; envioInput.dispatchEvent(new Event('input', { bubbles: true })); }
  const busqueda = document.querySelector('.app-pos-busqueda input');
  busqueda.value = '973462581';
  busqueda.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-pos-busqueda button')][0].click();
  await sleep(1400);
  const resultado = document.querySelector('.app-pos-resultado');
  if (resultado) resultado.click();
  await sleep(400);

  const checkbox = document.querySelector('.app-pos-pago-ahora input[type="checkbox"]');
  out.habiaCheckbox = Boolean(checkbox);
  if (checkbox && checkbox.checked) { checkbox.click(); await sleep(300); }
  out.contraEntrega = checkbox ? !checkbox.checked : null;
  out.textoPago = (document.querySelector('.app-pos-lateral .app-nota') || {}).textContent || null;

  const boton = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Crear envío'));
  if (boton) boton.click();
  await sleep(3200);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.recibo = document.querySelector('.app-recibo-iframe') ? document.querySelector('.app-recibo-iframe').srcdoc.length : 0;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
