(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2200);
  const out = { inicial: document.querySelectorAll('.app-gastos-fila').length };

  const agregar = [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Agregar línea'));
  agregar.click(); await sleep(150);
  agregar.click(); await sleep(150);
  const filas = document.querySelectorAll('.app-gastos-fila');
  const setValor = (fila, nombre, monto) => {
    const inputs = fila.querySelectorAll('input');
    inputs[0].value = nombre; inputs[0].dispatchEvent(new Event('input', { bubbles: true }));
    inputs[1].value = String(monto); inputs[1].dispatchEvent(new Event('input', { bubbles: true }));
  };
  setValor(filas[0], 'Alquiler', 1000);
  setValor(filas[1], 'Luz', 200);
  await sleep(300);
  out.totalAntesDeGuardar = (document.querySelector('.app-tarjeta-total strong') || {}).textContent || null;
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Guardar gastos')).click();
  await sleep(2000);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.filasTrasGuardar = document.querySelectorAll('.app-gastos-fila').length;
  out.totalTrasGuardar = (document.querySelector('.app-tarjeta-total strong') || {}).textContent || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
