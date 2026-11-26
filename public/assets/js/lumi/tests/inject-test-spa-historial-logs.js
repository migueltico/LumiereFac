(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };
  const selects = document.querySelectorAll('.app-filtros-fecha select');
  selects[0].value = 'Nuevo';
  selects[0].dispatchEvent(new Event('change', { bubbles: true }));
  [...document.querySelectorAll('.app-cabecera-acciones button')].find((b) => b.textContent.includes('Buscar')).click();
  await sleep(1600);
  out.filasFiltradas = document.querySelectorAll('lumi-table tbody tr').length;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
