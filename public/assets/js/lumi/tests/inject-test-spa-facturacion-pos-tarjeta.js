(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};

  const busqueda = document.querySelector('.app-pos-busqueda input');
  busqueda.value = '973462581';
  busqueda.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-pos-busqueda button')][0].click();
  await sleep(1400);
  const resultado = document.querySelector('.app-pos-resultado');
  if (resultado) resultado.click();
  await sleep(400);

  const radioTarjeta = [...document.querySelectorAll('.app-pos-metodos input[type="radio"]')][1];
  radioTarjeta.click();
  await sleep(500);

  const inputs = [...document.querySelectorAll('.app-pos-lateral input.form-control')];
  out.campos = inputs.map((i) => i.getAttribute('placeholder') || i.value);
  const inputTarjeta = inputs[inputs.length - 1];
  inputTarjeta.value = '4111111111111111';
  inputTarjeta.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(300);

  const boton = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Facturar ₡'));
  if (boton) boton.click();
  await sleep(3000);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.recibo = document.querySelector('.app-recibo-iframe') ? document.querySelector('.app-recibo-iframe').srcdoc.length : 0;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
