(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1400);
  const li = document.querySelector('li[data-linkto="/clientes/lista"]');
  if (li) li.click();
  await sleep(2200);
  return JSON.stringify({
    hash: location.hash,
    filas: document.querySelectorAll('clientes-tabla tbody tr').length,
    errores: window.__lumiErrors || null
  });
})();
