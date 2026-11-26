(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = { filas: document.querySelectorAll('lumi-table tbody tr').length };

  // Probar generación del reporte sin abrir ventana
  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', '1000017749');
    const r = await fetch('/facturacion/searchFacByNumberGeneral', { method: 'POST', body: cuerpo });
    const html = await r.text();
    out.reporteStatus = r.status;
    out.reporteLen = html.length;
    out.reporteValido = html.includes('factura') || html.includes('Factura');
  } catch (e) { out.fallo = String(e); }

  // Búsqueda inválida
  const input = document.querySelector('.app-busqueda input');
  input.value = 'abc';
  input.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-busqueda button')][0].click();
  await sleep(400);
  out.avisoInvalido = (document.querySelector('.app-aviso') || {}).textContent || null;

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
