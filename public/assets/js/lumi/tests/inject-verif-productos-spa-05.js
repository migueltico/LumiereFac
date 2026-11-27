(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(4500);
  const out = {};
  const botonTexto = (texto, raiz) => [...(raiz || document).querySelectorAll('button')].find((b) => (b.textContent || '').trim() === texto);

  botonTexto('Traslado', document.querySelector('.app-cabecera-acciones')).click();
  await sleep(3000);
  const modal = document.querySelector('.app-modal-fondo .app-modal');
  out.titulo = (modal.querySelector('h2') || {}).textContent;
  const tabLista = [...modal.querySelectorAll('.btn-group > button')].find((b) => /Lista de traslados/.test(b.textContent));
  out.hayTabLista = Boolean(tabLista);
  out.tabActivo = [...modal.querySelectorAll('.btn-group > button')].map((b) => ({ t: b.textContent.trim(), clase: b.className }));

  const tabla = modal.querySelector('.table-responsive table');
  out.tablaExiste = Boolean(tabla);
  const tbody = tabla ? tabla.querySelector('tbody') : null;
  out.tbodyHijos = tbody ? tbody.children.length : 0;
  out.tbodyTipos = tbody ? [...tbody.children].map((c) => c.tagName).slice(0, 5) : [];
  out.filasEnTabla = tabla ? tabla.querySelectorAll('tr').length : 0;
  out.filasVisibles = tbody ? [...tbody.querySelectorAll('tr')].filter((tr) => tr.offsetParent !== null).length : 0;
  out.altoTabla = tabla ? Math.round(tabla.getBoundingClientRect().height) : 0;
  out.primeraFila = tbody && tbody.querySelector('tr') ? [...tbody.querySelector('tr').children].map((td) => (td.innerText || '').trim()) : null;
  out.cabeceras = tabla ? [...tabla.querySelectorAll('thead th')].map((t) => (t.textContent || '').trim()) : [];
  out.estilosInyectados = document.querySelectorAll('style').length;
  out.badgeSalida = tbody ? tbody.querySelectorAll('.style_buble').length : 0;
  out.botonesPrimeraFila = tbody && tbody.querySelector('tr') ? [...tbody.querySelector('tr').querySelectorAll('button')].map((b) => b.className) : [];
  out.textoAlerta = (modal.querySelector('.alert.alert-info') || {}).innerText || null;
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
