(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(4500);
  const out = { url: location.href, hash: location.hash };
  out.pagina = Boolean(document.querySelector('.app-pagina'));
  out.titulo = (document.querySelector('.app-cabecera h1') || {}).textContent || null;
  out.botonesCabecera = [...document.querySelectorAll('.app-cabecera-acciones button')].map((b) => (b.textContent || '').trim());
  out.tablaLumi = Boolean(document.querySelector('productos-tabla'));
  out.filas = document.querySelectorAll('productos-tabla tbody tr').length;
  out.th = [...document.querySelectorAll('productos-tabla table thead th')].map((t) => (t.textContent || '').trim());
  out.barraBusqueda = Boolean(document.querySelector('productos-tabla input[type="search"]'));
  out.inactivos = Boolean(document.querySelector('productos-tabla .productos-inactivos input'));
  out.totalTexto = (document.querySelector('productos-tabla .productos-total') || {}).textContent || null;
  out.paginacion = document.querySelectorAll('lumi-pagination').length;
  out.modalesMontados = document.querySelectorAll('.app-modal-fondo').length;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
