(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/clientes/lista');
  await sleep(1600);
  const cuenta = () => performance.getEntriesByType('resource').filter((e) => e.name.includes('lista.json')).length;
  const antes = cuenta();
  window.dispatchEvent(new CustomEvent('clientes:actualizados'));
  await sleep(900);
  return JSON.stringify({ peticionesAntes: antes, peticionesDespues: cuenta(), recargo: cuenta() > antes });
})();
