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
  const botonTexto = (texto, raiz) => [...(raiz || document).querySelectorAll('button')].find((b) => (b.textContent || '').trim() === texto);

  const b = await esperar(() => botonTexto('Traslado', document.querySelector('.app-cabecera-acciones')));
  b.click();
  let modal = await esperar(() => document.querySelector('.app-modal-fondo .app-modal'), 15000);
  await sleep(2500);
  const ojo = modal.querySelector('tbody .seeTrasladoDetalle');
  out.hayOjo = Boolean(ojo);
  ojo.click();
  const detalle = await esperar(() => {
    const modales = document.querySelectorAll('.app-modal');
    return modales.length >= 2 ? modales[modales.length - 1] : null;
  }, 15000);
  await sleep(2500);

  const cont = detalle;
  out.titulo = (cont.querySelector('h2') || {}).textContent;
  out.texto = (cont.innerText || '').replace(/\s+/g, ' ').slice(0, 250);
  const tablas = cont.querySelectorAll('table');
  out.tablas = tablas.length;
  const t = tablas[tablas.length - 1];
  out.th = t ? [...t.querySelectorAll('thead th')].map((th) => {
    const r = th.getBoundingClientRect();
    return { texto: th.textContent.trim(), x: Math.round(r.x), w: Math.round(r.width) };
  }) : null;
  const tbody = t ? t.querySelector('tbody') : null;
  out.tbodyHijos = tbody ? [...tbody.childNodes].map((n) => n.nodeType === 1 ? { tag: n.tagName, hijos: n.children.length } : { texto: (n.textContent || '').trim().slice(0, 20) }) : null;
  out.filas = tbody ? tbody.querySelectorAll('tr').length : 0;
  const fila = tbody ? tbody.querySelector('tr') : null;
  out.td = fila ? [...fila.children].map((td) => {
    const r = td.getBoundingClientRect();
    return { texto: (td.innerText || '').trim().slice(0, 16), x: Math.round(r.x), w: Math.round(r.width) };
  }) : null;
  out.campos = [...cont.querySelectorAll('input[id], textarea[id]')].map((c) => ({ id: c.id, valor: c.value }));
  out.tablaRect = t ? (() => { const r = t.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })() : null;
  out.modalRect = (() => { const r = cont.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })();
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
