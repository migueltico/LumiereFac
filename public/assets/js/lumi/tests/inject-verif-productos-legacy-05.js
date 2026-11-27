(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(5000);
  const out = {};
  const $jq = window.jQuery;

  // ---- abrir modal Traslado ----
  document.getElementById('newTraslado').click();
  await sleep(2500);
  const modal = document.getElementById('traslado_modal');
  out.modalVisible = modal.classList.contains('show');
  out.titulo = (modal.querySelector('.modal-title') || {}).textContent;
  out.tabs = [...modal.querySelectorAll('.nav-tabs .nav-link')].map((a) => (a.textContent || '').trim());
  out.tabActivo = (modal.querySelector('.nav-tabs .nav-link.active') || {}).textContent;
  const tbodyLista = document.getElementById('nav_lista_traslado');
  out.listaFilas = tbodyLista ? tbodyLista.children.length : 0;
  out.listaCabeceras = [...modal.querySelectorAll('#nav_lista_traslado1 thead th')].map((t) => (t.textContent || '').trim());
  out.listaPrimeraFila = tbodyLista && tbodyLista.children[0]
    ? [...tbodyLista.children[0].children].map((td) => (td.innerText || '').trim())
    : null;
  out.botonesLista = tbodyLista && tbodyLista.children[0]
    ? [...tbodyLista.children[0].querySelectorAll('button')].map((b) => b.className)
    : [];
  out.erroresLista = window.__lumiErrors || null;

  // ---- ver detalle del primer traslado ----
  if (tbodyLista && tbodyLista.children.length) {
    tbodyLista.querySelector('.seeTrasladoDetalle').click();
    await sleep(2000);
    const det = document.getElementById('traslado_detalles');
    out.detalle = {
      modalVisible: det.classList.contains('show'),
      campos: [...det.querySelectorAll('input[id], textarea[id]')].map((c) => ({ id: c.id, valor: c.value })),
      filasProductos: det.querySelectorAll('#trasladoRowsDetailsModal tr').length,
      cabeceras: [...det.querySelectorAll('thead th')].map((t) => (t.textContent || '').trim()),
      tieneHTML: det.querySelector('#detalle_traslado_modal').children.length > 0,
    };
    $jq('#traslado_detalles').modal('hide');
    await sleep(1000);
  }

  // ---- pestaña crear traslado ----
  const tabCrear = modal.querySelector('#nav_crear_traslados-tab');
  tabCrear.click();
  await sleep(900);
  out.tabActivo2 = (modal.querySelector('.nav-tabs .nav-link.active') || {}).textContent;
  out.crearVisible = modal.querySelector('#nav_crear_traslados').classList.contains('active')
    || getComputedStyle(modal.querySelector('#nav_crear_traslados')).display !== 'none';
  out.tiendaOrigen = (document.getElementById('traslado_origen') || {}).value;
  const selTienda = document.getElementById('traslado__cbTienda');
  out.tiendas = selTienda ? [...selTienda.options].map((o) => ({ valor: o.value, texto: o.text })) : null;

  // crear sin artículos -> alerta (no persiste)
  document.getElementById('btnCrearTraslado').click();
  await sleep(1200);
  out.swalSinArticulos = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  const ok = document.querySelector('.swal2-confirm');
  if (ok) ok.click();
  await sleep(700);

  // ---- buscar producto por código ----
  const input = document.getElementById('searchProductTrasladoAdd');
  const escribir = async (texto) => {
    input.focus();
    input.value = texto;
    input.dispatchEvent(new KeyboardEvent('keypress', { key: 'Enter', keyCode: 13, which: 13, bubbles: true }));
    await sleep(2000);
  };
  await escribir('895737649');
  const tbody = document.getElementById('trasladoRowsModal');
  out.filasTraslado = tbody.children.length;
  out.filaTraslado = tbody.children[0]
    ? [...tbody.children[0].children].slice(0, 6).map((td) => {
        const inp = td.querySelector('input');
        return inp ? Number(inp.value) : (td.innerText || '').trim();
      })
    : null;
  // repetir mismo código -> suma cantidad
  await escribir('895737649');
  out.filasTraslado2 = tbody.children.length;
  out.cantidadTrasRepetir = tbody.children[0] ? Number(tbody.children[0].children[5].querySelector('input').value) : null;
  // código inexistente
  await escribir('000000000');
  out.swalCodigoInexistente = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  const ok2 = document.querySelector('.swal2-confirm');
  if (ok2) ok2.click();
  await sleep(600);
  out.filasTraslado3 = tbody.children.length;

  // ---- quitar fila (según legacy) ----
  const del = tbody.querySelector('.delete_row_oferta');
  out.hayBotonQuitar = Boolean(del);
  if (del) { del.click(); await sleep(900); }
  out.filasTrasQuitar = tbody.children.length;
  // volver a agregar para la captura
  await escribir('895737649');
  out.filasFinal = tbody.children.length;

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
