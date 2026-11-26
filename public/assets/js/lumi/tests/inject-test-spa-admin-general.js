(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2400);
  const out = { valores: [...document.querySelectorAll('.app-campos input')].slice(0, 3).map((i) => i.value) };
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Guardar cambios')).click();
  await sleep(2000);
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
