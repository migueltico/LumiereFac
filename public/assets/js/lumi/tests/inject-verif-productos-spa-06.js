(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const esperar = async (fn, timeout = 15000, intervalo = 300) => {
    const inicio = Date.now();
    while (Date.now() - inicio < timeout) {
      try { const v = fn(); if (v) return v; } catch (e) {}
      await sleep(intervalo);
    }
    return null;
  };
  await sleep(4000);
  const out = {};
  const llamadas = [];
  const fetchOriginal = window.fetch;
  window.fetch = function (url, opciones) {
    try { llamadas.push({ url: String(url), metodo: (opciones && opciones.method) || 'GET' }); } catch (e) {}
    return fetchOriginal.apply(this, arguments);
  };
  const botonTexto = (texto, raiz) => [...(raiz || document).querySelectorAll('button')].find((b) => (b.textContent || '').trim() === texto);
  const aviso = () => {
    const el = document.querySelector('.app-modal .alert.alert-info');
    return el ? (el.textContent || '').replace(/\s+/g, ' ').trim() : null;
  };

  const botonTraslado = await esperar(() => botonTexto('Traslado', document.querySelector('.app-cabecera-acciones')));
  out.hayBotonTraslado = Boolean(botonTraslado);
  botonTraslado.click();
  let modal = await esperar(() => document.querySelector('.app-modal-fondo .app-modal'), 15000);
  out.modalVisible = Boolean(modal);
  await sleep(2000);
  modal = document.querySelector('.app-modal-fondo .app-modal');

  // pestaña crear
  const tabCrear = await esperar(() => [...modal.querySelectorAll('.btn-group > button')].find((b) => /Crear traslado/.test(b.textContent)));
  out.hayTabCrear = Boolean(tabCrear);
  tabCrear.click();
  await sleep(1200);
  modal = document.querySelector('.app-modal-fondo .app-modal');
  const botonCrear = () => [...modal.querySelectorAll('.d-flex.justify-content-end button')].find((b) => /Crear traslado/.test(b.textContent));
  out.hayBotonCrear = Boolean(botonCrear());

  // 1) crear sin artículos
  botonCrear().click();
  await sleep(1000);
  out.avisoSinArticulos = aviso();
  out.modalSigue = Boolean(document.querySelector('.app-modal-fondo'));

  // 2) Enter con campo vacío
  const input = () => modal.querySelector('#searchProductTrasladoAdd');
  input().value = '';
  input().dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, bubbles: true }));
  await sleep(900);
  out.avisoEnterVacio = aviso();
  out.filasEnterVacio = modal.querySelectorAll('table tbody tr').length;

  // 3) código inexistente
  const escribir = async (texto) => {
    modal = document.querySelector('.app-modal-fondo .app-modal');
    input().value = texto;
    input().dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, bubbles: true }));
    await sleep(2200);
  };
  await escribir('000000000');
  out.avisoInexistente = aviso();

  // 4) código válido
  await escribir('895737649');
  modal = document.querySelector('.app-modal-fondo .app-modal');
  const tablaCrear = () => [...modal.querySelectorAll('table')].pop();
  out.filasTraslado = tablaCrear().querySelectorAll('tbody tr').length;
  out.fila = tablaCrear().querySelector('tbody tr')
    ? [...tablaCrear().querySelector('tbody tr').children].map((td) => {
        const inp = td.querySelector('input');
        return inp ? Number(inp.value) : (td.innerText || '').trim();
      })
    : null;
  out.avisoTrasAgregar = aviso();

  // 5) crear con fila y sin tienda
  botonCrear().click();
  await sleep(1200);
  out.avisoSinTienda = aviso();
  out.filasTrasSinTienda = modal.querySelectorAll('table tbody tr').length;

  // 6) seleccionar la única tienda
  const sel = modal.querySelector('select');
  sel.value = sel.options[1] ? sel.options[1].value : '0';
  sel.dispatchEvent(new Event('change', { bubbles: true }));
  await sleep(600);
  out.tiendaSeleccionada = sel.value;
  out.avisoTrasSeleccionarTienda = aviso();

  out.persistencia = llamadas.filter((l) => /insertTraslado|addproduct|updateProduct|acceptTraslado|cancelarTraslado|devolucionTraslado|update\/product\/estado/.test(l.url));
  out.llamadasFetch = llamadas;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
