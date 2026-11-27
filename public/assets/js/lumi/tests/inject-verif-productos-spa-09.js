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
  const llamadas = [];
  const fetchOriginal = window.fetch;
  window.fetch = function (url, opciones) {
    try { llamadas.push(String(url)); } catch (e) {}
    return fetchOriginal.apply(this, arguments);
  };
  const hosts = () => document.querySelectorAll('productos-tabla').length;
  const filas = () => document.querySelectorAll('productos-tabla tbody tr').length;
  const total = () => (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  const primera = () => {
    const tr = document.querySelector('productos-tabla tbody tr');
    return tr ? (tr.children[2] ? tr.children[2].innerText.trim() : null) : null;
  };
  await esperar(() => document.querySelector('productos-tabla tbody tr'));
  out.inicio = { hosts: hosts(), filas: filas(), total: total(), primera: primera() };

  // ---- búsqueda ----
  const inp = document.querySelector('productos-tabla input[type="search"]');
  const buscar = async (texto) => {
    inp.value = texto;
    inp.dispatchEvent(new Event('input', { bubbles: true }));
    await sleep(2200);
  };
  const antesLlamadas = llamadas.length;
  await buscar('jeans');
  out.busqueda = {
    total: total(),
    filas: filas(),
    primera: primera(),
    todas: [...document.querySelectorAll('productos-tabla tbody tr')].every((tr) => (tr.innerText || '').toLowerCase().includes('jeans')),
    peticiones: llamadas.slice(antesLlamadas).filter((u) => u.includes('productos.json')),
  };
  await buscar('');
  await sleep(800);

  // ---- inactivos ----
  const chk = document.querySelector('productos-tabla .productos-inactivos input');
  const antes2 = llamadas.length;
  chk.click();
  await sleep(2200);
  out.inactivos = {
    total: total(),
    filas: filas(),
    estados: [...document.querySelectorAll('productos-tabla tbody tr')].slice(0, 4).map((tr) => {
      const d = tr.querySelector('.habilitado, .inhabilitado');
      return d ? d.className : null;
    }),
    peticiones: llamadas.slice(antes2).filter((u) => u.includes('productos.json')),
  };
  chk.click();
  await sleep(1800);

  // ---- paginación ----
  const pag = document.querySelector('productos-tabla lumi-pagination');
  out.paginacionHTML = pag ? pag.outerHTML.slice(0, 700) : null;
  out.paginacionBotones = pag ? [...pag.querySelectorAll('button')].map((b) => ({ texto: (b.textContent || '').trim(), aria: b.getAttribute('aria-label'), clase: b.className.slice(0, 40) })) : null;
  const p1 = primera();
  const b2 = pag ? [...pag.querySelectorAll('button')].find((b) => (b.textContent || '').trim() === '2') : null;
  out.hayBoton2 = Boolean(b2);
  if (b2) {
    b2.click();
    await sleep(2200);
  }
  out.pagina2 = { primera: primera(), cambio: primera() !== p1, filas: filas(), total: total() };
  const b1 = pag ? [...pag.querySelectorAll('button')].find((b) => (b.textContent || '').trim() === '1') : null;
  if (b1) { b1.click(); await sleep(1800); }
  out.pagina1 = { primera: primera(), restaurada: primera() === p1 };

  // ---- validación al editar (sin guardar) ----
  document.querySelector('productos-tabla .EditProductBtn').click();
  const modal = await esperar(() => document.querySelector('.app-modal'), 12000);
  await sleep(2000);
  const campos = [...modal.querySelectorAll('.app-campo input.form-control')];
  out.editar = { valores: campos.map((c) => c.value), titulo: (modal.querySelector('h2') || {}).textContent };
  campos[0].value = '';
  campos[0].dispatchEvent(new Event('input', { bubbles: true }));
  campos[0].dispatchEvent(new Event('blur', { bubbles: true }));
  await sleep(600);
  const antesGuardar = llamadas.length;
  const guardar = [...modal.querySelectorAll('.app-modal-pie button')].find((b) => /Guardar/.test(b.textContent));
  guardar.click();
  await sleep(1400);
  out.validacionEditar = {
    errores: [...document.querySelectorAll('.app-modal .app-error')].map((e) => e.textContent.trim()),
    modalAbierto: Boolean(document.querySelector('.app-modal')),
    peticionesGuardar: llamadas.slice(antesGuardar).filter((u) => /updateProduct|addproduct/.test(u)),
  };
  const cancelar = [...document.querySelectorAll('.app-modal-pie button')].find((b) => /Cancelar/.test(b.textContent));
  cancelar.click();
  await sleep(800);

  // ---- galería con imágenes ----
  const botones = [...document.querySelectorAll('productos-tabla .SeeImgProduct')];
  const conImgs = botones.find((b) => (b.dataset.urls || '').trim() !== '');
  out.galeria = { hayProductoConImgs: Boolean(conImgs), urls: conImgs ? (conImgs.dataset.urls || '').slice(0, 120) : null };
  if (conImgs) {
    conImgs.click();
    await sleep(1500);
    const gm = document.querySelector('.app-modal');
    out.galeria.modal = Boolean(gm);
    out.galeria.titulo = gm ? (gm.querySelector('h2') || {}).textContent : null;
    out.galeria.imgs = gm ? gm.querySelectorAll('.app-galeria img').length : 0;
    out.galeria.links = gm ? [...gm.querySelectorAll('.app-galeria a')].map((a) => a.getAttribute('href')).slice(0, 3) : null;
    const cerrar = [...gm.querySelectorAll('.app-modal-pie button')].find((b) => /Cerrar/.test(b.textContent));
    if (cerrar) cerrar.click();
    await sleep(600);
  }

  out.persistencia = llamadas.filter((u) => /insertTraslado|addproduct|updateProduct|acceptTraslado|cancelarTraslado|devolucionTraslado|update\/product\/estado/.test(u));
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
