(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(4500);
  const out = {};
  // instrumentar fetch para verificar que no se persiste nada
  const llamadas = [];
  const fetchOriginal = window.fetch;
  window.fetch = function (url, opciones) {
    try { llamadas.push({ url: String(url), metodo: (opciones && opciones.method) || 'GET' }); } catch (e) {}
    return fetchOriginal.apply(this, arguments);
  };
  const aviso = () => (document.querySelector('.app-modal .alert.alert-info') || {}).textContent
    ? (document.querySelector('.app-modal .alert.alert-info').textContent || '').replace(/\s+/g, ' ').trim()
    : null;
  const botonTexto = (texto, raiz) => [...(raiz || document).querySelectorAll('button')].find((b) => (b.textContent || '').trim() === texto);
  const modalAbierto = () => document.querySelector('.app-modal-fondo .app-modal');

  // ---- abrir Traslado ----
  botonTexto('Traslado', document.querySelector('.app-cabecera-acciones')).click();
  await sleep(3000);
  let modal = modalAbierto();
  out.modalVisible = Boolean(modal);
  out.titulo = modal ? (modal.querySelector('h2') || {}).textContent : null;
  out.tabs = modal ? [...modal.querySelectorAll('.btn-group button')].map((b) => (b.textContent || '').trim()) : [];
  out.tabActivo = modal ? (modal.querySelector('.btn-group button.btn-primary') || {}).textContent : null;
  let tabla = modal ? modal.querySelector('table') : null;
  out.listaFilas = tabla ? tabla.querySelectorAll('tbody tr').length : 0;
  out.listaCabeceras = tabla ? [...tabla.querySelectorAll('thead th')].map((t) => (t.textContent || '').trim()) : [];
  out.listaPrimeraFila = tabla && tabla.querySelector('tbody tr')
    ? [...tabla.querySelector('tbody tr').children].map((td) => (td.innerText || '').trim())
    : null;
  out.htmlEnTbody = tabla ? tabla.querySelector('tbody').innerHTML.slice(0, 160) : null;
  out.interruptoresLista = tabla && tabla.querySelector('tbody tr')
    ? [...tabla.querySelector('tbody tr').querySelectorAll('button')].map((b) => b.className)
    : [];

  // ---- detalle ----
  const ojo = tabla ? tabla.querySelector('tbody .seeTrasladoDetalle') : null;
  out.hayOjo = Boolean(ojo);
  if (ojo) {
    ojo.click();
    await sleep(2500);
    const modales = document.querySelectorAll('.app-modal');
    const detalle = modales[modales.length - 1];
    out.detalle = {
      modalesVisibles: modales.length,
      titulo: (detalle.querySelector('h2') || {}).textContent,
      campos: [...detalle.querySelectorAll('input[id], textarea[id]')].map((c) => ({ id: c.id, valor: c.value })),
      filasProductos: detalle.querySelectorAll('table tbody tr').length,
      cabeceras: [...detalle.querySelectorAll('table thead th')].map((t) => (t.textContent || '').trim()),
      texto: (detalle.innerText || '').replace(/\s+/g, ' ').slice(0, 200),
    };
    const cerrarDet = [...detalle.querySelectorAll('.app-modal-pie button')].find((b) => /Cerrar/.test(b.textContent));
    if (cerrarDet) cerrarDet.click();
    await sleep(900);
  }

  // ---- crear traslado ----
  modal = modalAbierto();
  const tabCrear = [...modal.querySelectorAll('.btn-group button')].find((b) => /Crear traslado/.test(b.textContent));
  tabCrear.click();
  await sleep(1200);
  modal = modalAbierto();
  out.tabActivo2 = (modal.querySelector('.btn-group button.btn-primary') || {}).textContent;
  out.tiendaOrigenValor = (modal.querySelector('.input-group input[disabled]') || {}).value;
  const sel = modal.querySelector('select');
  out.tiendas = sel ? [...sel.options].map((o) => ({ valor: o.value, texto: o.text })) : null;
  out.hayBotonQuitarFila = [...modal.querySelectorAll('button')].some((b) => (b.textContent || '').trim() === 'X');

  // crear sin artículos -> aviso (no POST)
  botonTexto('Crear traslado', modal).click();
  await sleep(1000);
  out.avisoSinArticulos = aviso();

  // código inexistente
  const input = modal.querySelector('#searchProductTrasladoAdd');
  const escribir = async (texto) => {
    input.value = texto;
    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, bubbles: true }));
    await sleep(2200);
  };
  await escribir('000000000');
  out.avisoInexistente = aviso();
  out.inputTrasInexistente = input.value;

  // código válido
  await escribir('895737649');
  modal = modalAbierto();
  let tablaCrear = modal ? [...modal.querySelectorAll('table')].pop() : null;
  out.filasTraslado = tablaCrear ? tablaCrear.querySelectorAll('tbody tr').length : 0;
  out.filaTraslado = tablaCrear && tablaCrear.querySelector('tbody tr')
    ? [...tablaCrear.querySelector('tbody tr').children].map((td) => {
        const inp = td.querySelector('input');
        return inp ? Number(inp.value) : (td.innerText || '').trim();
      })
    : null;
  out.hayBotonQuitarFila2 = Boolean(tablaCrear && tablaCrear.querySelector('tbody tr button.btn-danger'));

  // repetir código -> suma cantidad
  await escribir('895737649');
  modal = modalAbierto();
  tablaCrear = [...modal.querySelectorAll('table')].pop();
  out.filasTraslado2 = tablaCrear.querySelectorAll('tbody tr').length;
  out.cantidadTrasRepetir = Number(tablaCrear.querySelector('tbody tr input[type=number]').value);

  // crear con fila pero sin tienda -> aviso (no POST)
  botonTexto('Crear traslado', modal).click();
  await sleep(1200);
  out.avisoSinTienda = aviso();

  // quitar fila
  tablaCrear.querySelector('tbody tr button.btn-danger').click();
  await sleep(900);
  modal = modalAbierto();
  tablaCrear = [...modal.querySelectorAll('table')].pop();
  out.filasTrasQuitar = tablaCrear.querySelectorAll('tbody tr').length;

  // dejar fila para la captura
  await escribir('895737649');
  await sleep(800);
  modal = modalAbierto();
  tablaCrear = [...modal.querySelectorAll('table')].pop();
  out.filasFinal = tablaCrear.querySelectorAll('tbody tr').length;

  out.llamadasFetch = llamadas;
  out.persistencia = llamadas.filter((l) => /insertTraslado|addproduct|updateProduct|acceptTraslado|cancelarTraslado|devolucionTraslado|update\/product\/estado/.test(l.url));
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
