(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2600);
  const out = {};

  const input = document.querySelector('.app-busqueda input');
  input.value = 'jeans';
  input.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-busqueda button')][0].click();
  await sleep(1600);
  out.resultados = document.querySelectorAll('.app-subseccion lumi-table tbody tr').length;

  const agregar = document.querySelector('button[data-accion="agregar"]');
  out.hayAgregar = Boolean(agregar);
  if (agregar) agregar.click();
  await sleep(400);
  out.cola = JSON.parse(localStorage.getItem('lumi:etiquetas') || '[]');
  out.colaFilas = document.querySelectorAll('.app-subseccion table tbody tr').length;

  // cambiar cantidad y quitar
  const cantidad = document.querySelector('.app-input-cantidad');
  if (cantidad) {
    cantidad.value = '3';
    cantidad.dispatchEvent(new Event('change', { bubbles: true }));
    await sleep(200);
    out.cantidad = JSON.parse(localStorage.getItem('lumi:etiquetas') || '[]')[0]?.cantidad;
  }

  // Generar PDF por fetch directo (sin abrir ventana)
  const items = JSON.parse(localStorage.getItem('lumi:etiquetas') || '[]');
  if (items.length) {
    const r = await fetch('/reportes/etiquetasPDF', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(items),
    });
    const blob = await r.blob();
    out.pdfStatus = r.status;
    out.pdfTipo = r.headers.get('content-type');
    out.pdfBytes = blob.size;
  }

  const quitar = [...document.querySelectorAll('.app-subseccion table button')].find((b) => b.textContent.includes('Quitar'));
  if (quitar) {
    quitar.click();
    await sleep(300);
    out.colaVacia = JSON.parse(localStorage.getItem('lumi:etiquetas') || '[]').length === 0;
  }

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
