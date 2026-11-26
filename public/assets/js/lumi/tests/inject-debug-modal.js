(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1200);
  const boton = [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Abrir modal');
  if (!boton) return JSON.stringify({ error: 'sin botón' });
  boton.click();
  await sleep(500);
  return JSON.stringify({ fondo: Boolean(document.querySelector('.lumi-modal-fondo')), texto: (document.querySelector('.lumi-modal-fondo')||{}).textContent || null });
})();
