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
  const $jq = window.jQuery;
  const out = {};
  const llamadas = [];
  const fetchOriginal = window.fetch;
  window.fetch = function (url, opciones) {
    try { llamadas.push({ url: String(url), metodo: (opciones && opciones.method) || 'GET' }); } catch (e) {}
    return fetchOriginal.apply(this, arguments);
  };

  const boton = await esperar(() => document.getElementById('newTraslado'));
  out.hayBotonTraslado = Boolean(boton);
  boton.click();
  const modal = await esperar(() => {
    const m = document.getElementById('traslado_modal');
    return m && m.classList.contains('show') ? m : null;
  }, 15000);
  out.modalVisible = Boolean(modal);
  await sleep(1500);
  modal.querySelector('#nav_crear_traslados-tab').click();
  await sleep(900);
  const input = document.getElementById('searchProductTrasladoAdd');
  const disparar = async (texto) => {
    input.value = texto;
    $jq(input).trigger($jq.Event('keypress', { which: 13, keyCode: 13, charCode: 13 }));
    await sleep(2200);
  };

  // Enter con campo vacío
  await disparar('');
  out.swalEnterVacio = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  let ok = document.querySelector('.swal2-confirm');
  if (ok) ok.click();
  await sleep(700);

  // código inexistente
  await disparar('000000000');
  out.swalInexistente = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  ok = document.querySelector('.swal2-confirm');
  if (ok) ok.click();
  await sleep(700);

  // código válido
  await disparar('895737649');
  const tbody = document.getElementById('trasladoRowsModal');
  out.filasTraslado = tbody.children.length;
  out.fila = tbody.children[0]
    ? [...tbody.children[0].children].slice(0, 6).map((td) => {
        const inp = td.querySelector('input');
        return inp ? Number(inp.value) : (td.innerText || '').trim();
      })
    : null;

  // repetir -> suma cantidad
  await disparar('895737649');
  out.filasTraslado2 = tbody.children.length;
  out.cantidadTrasRepetir = tbody.children[0] ? Number(tbody.children[0].children[5].querySelector('input').value) : null;

  // quitar fila (handler .delete_row_oferta de facturacion.js)
  const del = tbody.querySelector('.delete_row_oferta');
  out.hayBotonQuitar = Boolean(del);
  if (del) { del.click(); await sleep(900); }
  out.filasTrasQuitar = tbody.children.length;

  // dejar una fila para la captura
  await disparar('895737649');
  out.filasFinal = tbody.children.length;
  out.persistencia = llamadas.filter((l) => /insertTraslado|addproduct|updateProduct|acceptTraslado|cancelarTraslado|devolucionTraslado|update\/product\/estado/.test(l.url));
  out.llamadasFetch = llamadas;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
