(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(5000);
  const out = { url: location.href, hash: location.hash };
  const body = document.getElementById('bodyContent');
  out.bodyContent = Boolean(body);
  out.bodyText = (body ? body.innerText : document.body.innerText || '').replace(/\s+/g, ' ').slice(0, 300);
  out.tablaLumi = Boolean(document.querySelector('productos-tabla'));
  out.botonesCabecera = [...document.querySelectorAll('#newProduct, #newTraslado, .card-header .btn')].map((b) => ({
    id: b.id, texto: (b.textContent || '').trim(), target: b.dataset.target || null,
  }));
  out.filas = document.querySelectorAll('productos-tabla tbody tr, #bodyContent table tbody tr').length;
  out.th = [...document.querySelectorAll('#bodyContent table thead th')].map((t) => (t.textContent || '').trim());
  out.barraBusqueda = Boolean(document.querySelector('productos-tabla input[type="search"]'));
  out.inactivos = Boolean(document.querySelector('productos-tabla .productos-inactivos input'));
  out.totalTexto = (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  out.paginacion = document.querySelectorAll('.pagination_inventario, lumi-pagination').length;
  out.modalesPresentes = [...document.querySelectorAll('#modalsContainer .modal')].map((m) => m.id);
  out.jsCargados = [...document.scripts].map((s) => s.src).filter((s) => s.includes('inventario') || s.includes('main.js'));
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
