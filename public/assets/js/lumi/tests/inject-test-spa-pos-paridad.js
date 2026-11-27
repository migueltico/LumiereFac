(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(2800);
  const out = {};

  // Cliente
  const botonCliente = [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Cliente');
  botonCliente.click();
  await sleep(500);
  const busqCli = document.querySelector('.app-modal input[placeholder="Buscar Cliente"]');
  out.modalCliente = Boolean(busqCli);
  busqCli.value = 'Mariana';
  busqCli.dispatchEvent(new Event('input', { bubbles: true }));
  [...document.querySelectorAll('.app-modal button')].find((b) => b.textContent.trim() === 'Buscar').click();
  await sleep(1400);
  out.resultadosCliente = document.querySelectorAll('.app-modal .card-body').length;
  const cardCli = document.querySelector('.app-modal .card[style*="cursor:pointer"]');
  if (cardCli) cardCli.click();
  await sleep(400);
  const inputCliente = [...document.querySelectorAll('input[disabled]')].find((i) => i.getAttribute('placeholder') === 'Cliente');
  out.clienteSeleccionado = inputCliente ? inputCliente.value : null;

  // Producto por modal
  const botonBuscar = [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Buscar');
  botonBuscar.click();
  await sleep(500);
  const busqProd = document.querySelector('.app-modal input[placeholder="Buscar producto"]');
  out.modalProducto = Boolean(busqProd);
  busqProd.value = 'corset';
  busqProd.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(300);
  [...document.querySelectorAll('.app-modal button')].find((b) => b.textContent.trim() === 'Buscar').click();
  await sleep(1600);
  out.resultadosProducto = document.querySelectorAll('.app-modal .card[style*="cursor:pointer"]').length;
  const cards = [...document.querySelectorAll('.app-modal .card[style*="cursor:pointer"]')];
  const cardProd = cards.find((c) => c.textContent.includes('stock 1')) || cards[0];
  out.productoElegido = cardProd ? cardProd.textContent.replace(/\s+/g, ' ').slice(0, 80) : null;
  if (cardProd) cardProd.click();
  await sleep(400);

  const scan = document.getElementById('ScanCode');
  out.scanValue = scan ? scan.value : null;
  scan.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
  await sleep(1600);
  out.filas = document.querySelectorAll('#appendItemRowProduct tr').length;
  out.total = (document.getElementById('totalFactAmount') || {}).textContent || null;

  // Facturar
  const facturar = [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === 'FACTURAR');
  facturar.click();
  await sleep(700);
  out.modalPago = Boolean(document.querySelector('.app-modal h2') && document.querySelector('.app-modal h2').textContent.includes('Metodo de Pago'));
  const chkImprimir = document.getElementById('SendFactBoolean');
  if (chkImprimir && chkImprimir.checked) { chkImprimir.click(); await sleep(200); }
  const generar = [...document.querySelectorAll('.app-modal button')].find((b) => b.textContent.includes('Generar Venta'));
  out.hayGenerar = Boolean(generar);
  if (generar) { generar.click(); await sleep(3200); }
  out.aviso = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.filasDespues = document.querySelectorAll('#appendItemRowProduct tr').length;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
