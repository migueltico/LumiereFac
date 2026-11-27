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
  const botonTexto = (texto, raiz) => [...(raiz || document).querySelectorAll('button')].find((b) => (b.textContent || '').trim() === texto);
  const b = await esperar(() => botonTexto('Traslado', document.querySelector('.app-cabecera-acciones')));
  b.click();
  const modal = await esperar(() => document.querySelector('.app-modal-fondo .app-modal'), 15000);
  await sleep(3000);
  const tabla = modal.querySelector('.table-responsive table');
  out.tablaOuter = tabla.outerHTML.slice(0, 1200);
  const thead = tabla.querySelector('thead');
  out.theadHTML = thead.outerHTML.slice(0, 900);
  out.th = [...thead.querySelectorAll('th')].map((th) => {
    const r = th.getBoundingClientRect();
    return { texto: th.textContent.trim(), x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height), display: getComputedStyle(th).display, vis: getComputedStyle(th).visibility };
  });
  const tbody = tabla.querySelector('tbody');
  out.tbodyHijos = [...tbody.childNodes].map((n) => n.nodeType === 1 ? { tag: n.tagName, cls: n.className, hijos: n.children.length } : { texto: (n.textContent || '').trim().slice(0, 30) });
  const fila = tbody.querySelector('tr');
  out.filaHTML = fila.outerHTML.slice(0, 1000);
  out.td = [...fila.children].map((td) => {
    const r = td.getBoundingClientRect();
    return { texto: (td.innerText || '').trim().slice(0, 18), tag: td.tagName, x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height) };
  });
  const botones = [...fila.querySelectorAll('button')];
  out.botonesFila = botones.map((bt) => {
    const r = bt.getBoundingClientRect();
    return { clase: bt.className.slice(0, 40), x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height), offsetParent: Boolean(bt.offsetParent) };
  });
  out.tablaRect = (() => { const r = tabla.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })();
  out.modalRect = (() => { const r = modal.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height) }; })();
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
