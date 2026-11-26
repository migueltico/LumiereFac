(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = {};
  const fila = document.querySelector('.app-tabla-stock tbody tr');
  out.id = fila.querySelector('td').textContent.trim();
  const botones = [...fila.querySelectorAll('button')];
  out.botones = botones.map((b) => b.textContent.trim());

  const calcular = botones.find((b) => b.textContent.includes('Calcular'));
  calcular.click();
  await sleep(1200);
  out.sugerido = fila.querySelector('.app-precio-sugerido').textContent.trim();

  const stock = botones.find((b) => b.textContent.trim() === 'Stock');
  stock.click();
  await sleep(1400);
  out.avisoStock = (document.querySelector('.app-aviso') || {}).textContent || null;

  const precios = botones.find((b) => b.textContent.trim() === 'Precios');
  precios.click();
  await sleep(1400);
  out.avisoPrecios = (document.querySelector('.app-aviso') || {}).textContent || null;

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
