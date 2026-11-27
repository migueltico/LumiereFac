(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(5000);
  const $jq = window.jQuery;
  const out = {};
  const llamadas = [];
  const fetchOriginal = window.fetch;
  window.fetch = function (url, opciones) {
    try { llamadas.push({ url: String(url), metodo: (opciones && opciones.method) || 'GET' }); } catch (e) {}
    return fetchOriginal.apply(this, arguments);
  };

  // abrir traslado y pestaña crear
  document.getElementById('newTraslado').click();
  await sleep(2500);
  const modal = document.getElementById('traslado_modal');
  modal.querySelector('#nav_crear_traslados-tab').click();
  await sleep(900);
  const input = document.getElementById('searchProductTrasladoAdd');

  const escribir = async (texto) => {
    input.value = texto;
    $jq(input).trigger($jq.Event('keypress', { which: 13, keyCode: 13 }));
    await sleep(2200);
  };

  await escribir('000000000');
  out.swalInexistente = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  let ok = document.querySelector('.swal2-confirm');
  if (ok) ok.click();
  await sleep(600);

  await escribir('895737649');
  const tbody = document.getElementById('trasladoRowsModal');
  out.filasTraslado = tbody.children.length;
  out.filaTraslado = tbody.children[0]
    ? [...tbody.children[0].children].slice(0, 6).map((td) => {
        const inp = td.querySelector('input');
        return inp ? Number(inp.value) : (td.innerText || '').trim();
      })
    : null;

  await escribir('895737649');
  out.filasTraslado2 = tbody.children.length;
  out.cantidadTrasRepetir = tbody.children[0] ? Number(tbody.children[0].children[5].querySelector('input').value) : null;

  const del = tbody.querySelector('.delete_row_oferta');
  out.hayBotonQuitar = Boolean(del);
  if (del) { del.click(); await sleep(900); }
  out.filasTrasQuitar = tbody.children.length;

  // texto de la pestaña crear para revisar campos
  out.tabCrearTexto = (modal.querySelector('#nav_crear_traslados').innerText || '').replace(/\s+/g, ' ').slice(0, 400);
  out.llamadasFetch = llamadas;
  out.persistencia = llamadas.filter((l) => /insertTraslado|addproduct|updateProduct|acceptTraslado|cancelarTraslado|devolucionTraslado/.test(l.url));
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
