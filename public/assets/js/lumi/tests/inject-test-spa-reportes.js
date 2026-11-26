(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};
  const select = document.querySelector('.app-campos select');
  const fechas = document.querySelectorAll('.app-campos input[type="date"]');
  const botonGenerar = [...document.querySelectorAll('.app-botones-reporte button')].find((b) => b.textContent.includes('Generar'));
  const generar = async (tipo) => {
    select.value = tipo;
    select.dispatchEvent(new Event('change', { bubbles: true }));
    await sleep(250);
    botonGenerar.click();
    await sleep(1400);
    const frame = document.querySelector('.app-reporte-iframe');
    return frame ? frame.srcdoc.length : 0;
  };
  out.rxfacDia = await generar('rxfacDia');
  out.detalle = await generar('rxfacDiaDetalle');
  out.metodo = await generar('rxfacDiaDetalleMetodoPago');
  out.cliente = await generar('rxVentasCliente');

  // PDF (HTML imprimible) por fetch directo
  try {
    const fd = new FormData();
    fd.append('dateInit', fechas[0].value);
    fd.append('dateEnd', fechas[1].value);
    const r = await fetch('/reportes/rxfacDiaPDF', { method: 'POST', body: fd });
    const html = await r.text();
    out.pdfLen = html.length;
    out.pdfValido = !html.includes('Fatal error');
  } catch (e) { out.pdfFallo = String(e); }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
