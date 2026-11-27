(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const esperar = async (fn, timeout = 15000, intervalo = 250) => {
    const inicio = Date.now();
    while (Date.now() - inicio < timeout) {
      try { const v = fn(); if (v) return v; } catch (e) {}
      await sleep(intervalo);
    }
    return null;
  };
  await sleep(4000);
  const out = {};
  const $jq = window.jQuery;
  const tablaHost = () => document.querySelector('productos-tabla');
  const total = () => {
    const el = document.querySelector('productos-tabla .productos-total');
    return el ? el.textContent.trim() : null;
  };
  const filasVisibles = () => document.querySelectorAll('productos-tabla tbody tr').length;
  const primeraDesc = () => {
    const tr = document.querySelector('productos-tabla tbody tr');
    return tr ? (tr.children[2] ? tr.children[2].innerText.trim() : null) : null;
  };

  await esperar(() => document.querySelector('productos-tabla tbody tr'));
  out.inicio = { total: total(), filas: filasVisibles(), primera: primeraDesc() };

  // ---- búsqueda ----
  const buscar = async (texto) => {
    const inp = document.querySelector('productos-tabla input[type="search"]');
    inp.value = texto;
    inp.dispatchEvent(new Event('input', { bubbles: true }));
    await sleep(1600);
  };
  await buscar('jeans');
  out.busqueda = {
    total: total(),
    filas: filasVisibles(),
    primera: primeraDesc(),
    todasCoinciden: [...document.querySelectorAll('productos-tabla tbody tr')].every((tr) => (tr.innerText || '').toLowerCase().includes('jeans')),
  };

  // ---- inactivos ----
  await buscar('');
  await sleep(1000);
  const chk = document.querySelector('productos-tabla .productos-inactivos input');
  chk.click();
  await sleep(1800);
  out.inactivos = {
    total: total(),
    filas: filasVisibles(),
    estados: [...document.querySelectorAll('productos-tabla tbody tr')].slice(0, 5).map((tr) => {
      const d = tr.querySelector('.habilitado, .inhabilitado');
      return d ? d.className : null;
    }),
  };
  chk.click();
  await sleep(1500);
  out.reactiva = { total: total() };

  // ---- paginación ----
  const pagina1 = primeraDesc();
  const boton2 = [...document.querySelectorAll('productos-tabla lumi-pagination button, productos-tabla .pagination button')]
    .find((b) => /^2$/.test((b.textContent || '').trim()));
  out.hayPagina2 = Boolean(boton2);
  if (boton2) { boton2.click(); await sleep(1800); }
  out.pagina2 = { total: total(), primera: primeraDesc(), cambio: primeraDesc() !== pagina1 };
  // volver a página 1
  const boton1 = [...document.querySelectorAll('productos-tabla lumi-pagination button, productos-tabla .pagination button')]
    .find((b) => /^1$/.test((b.textContent || '').trim()));
  if (boton1) { boton1.click(); await sleep(1500); }
  out.pagina1Restaurada = primeraDesc();

  // ---- traslado: geometría de la lista ----
  const b = await esperar(() => document.getElementById('newTraslado'));
  b.click();
  const modal = await esperar(() => {
    const m = document.getElementById('traslado_modal');
    return m && m.classList.contains('show') ? m : null;
  }, 15000);
  await sleep(2500);
  const tabla = modal.querySelector('#nav_lista_traslado1 table');
  out.th = [...tabla.querySelectorAll('thead th')].map((th) => {
    const r = th.getBoundingClientRect();
    return { texto: th.textContent.trim(), x: Math.round(r.x), w: Math.round(r.width) };
  });
  const tbody = document.getElementById('nav_lista_traslado');
  out.tbodyHijos = [...tbody.childNodes].map((n) => n.nodeType === 1 ? { tag: n.tagName, hijos: n.children.length } : { texto: (n.textContent || '').trim().slice(0, 20) });
  const fila = tbody.querySelector('tr');
  out.td = [...fila.children].map((td) => {
    const r = td.getBoundingClientRect();
    return { texto: (td.innerText || '').trim().slice(0, 16), x: Math.round(r.x), w: Math.round(r.width) };
  });
  out.botonesFila = [...fila.querySelectorAll('button')].map((bt) => {
    const r = bt.getBoundingClientRect();
    return { clase: bt.className.slice(0, 42), x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height), vis: Boolean(bt.offsetParent) };
  });
  out.tablaRect = (() => { const r = tabla.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })();
  out.modalRect = (() => { const r = modal.querySelector('.modal-dialog').getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })();
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
