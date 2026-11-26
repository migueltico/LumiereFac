(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};

  const tipoEnvio = [...document.querySelectorAll('.app-pos-tipos button')].find((b) => b.textContent.trim() === 'Envío');
  out.hayEnvio = Boolean(tipoEnvio);
  tipoEnvio.click();
  await sleep(400);

  const envioInput = document.querySelector('.app-pos-envio input[type="number"]');
  out.hayEnvioInput = Boolean(envioInput);
  if (envioInput) { envioInput.value = '1500'; envioInput.dispatchEvent(new Event('input', { bubbles: true })); }
  await sleep(300);

  const busqueda = document.querySelector('.app-pos-busqueda input');
  busqueda.value = '973462581';
  busqueda.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-pos-busqueda button')][0].click();
  await sleep(1400);
  const resultado = document.querySelector('.app-pos-resultado');
  if (resultado) resultado.click();
  await sleep(400);
  out.total = (document.querySelector('.app-pos-total-grande strong') || {}).textContent || null;

  const boton = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Crear envío'));
  out.hayBoton = Boolean(boton);
  if (boton) boton.click();
  await sleep(3200);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.recibo = document.querySelector('.app-recibo-iframe') ? document.querySelector('.app-recibo-iframe').srcdoc.length : 0;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
