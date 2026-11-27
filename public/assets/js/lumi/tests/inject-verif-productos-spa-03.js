(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(4500);
  const out = {};
  const cerrarModal = async () => {
    const b = [...document.querySelectorAll('.app-modal-pie button')].find((x) => /Cancelar|Cerrar/.test(x.textContent));
    if (b) b.click();
    await sleep(600);
  };

  // ---- Editar ----
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(2000);
  const modal = document.querySelector('.app-modal');
  out.modalEditVisible = Boolean(modal);
  out.tituloEdit = modal ? (modal.querySelector('h2') || {}).textContent : null;
  out.etiquetas = [...modal.querySelectorAll('.app-campo > span')].map((s) => s.textContent.trim());
  out.valores = [...modal.querySelectorAll('.app-campo input.form-control')].map((c) => c.value);
  out.selects = [...modal.querySelectorAll('.app-campo select')].map((s) => ({
    valor: s.value, opciones: s.options.length, texto: s.options[s.selectedIndex] ? s.options[s.selectedIndex].text : null,
  }));
  out.checkboxes = [...modal.querySelectorAll('input[type=checkbox]')].map((c) => ({ checked: c.checked, label: (c.closest('label') || {}).innerText }));
  out.tieneGenerar = [...modal.querySelectorAll('button')].some((b) => /generar/i.test(b.textContent));
  out.tieneUpload = Boolean(modal.querySelector('input[type=file]'));
  out.tieneGaleriaEnEdicion = Boolean(modal.querySelector('.app-galeria, .imgContainerChildren'));
  await cerrarModal();

  // ---- Galería ----
  document.querySelector('productos-tabla .SeeImgProduct').click();
  await sleep(1200);
  const gal = document.querySelector('.app-modal');
  out.galeriaVisible = Boolean(gal);
  out.galeriaTitulo = gal ? (gal.querySelector('h2') || {}).textContent : null;
  out.galeriaTextoNota = (gal && gal.querySelector('.app-nota') ? gal.querySelector('.app-nota').textContent : null);
  out.galeriaImgs = gal ? gal.querySelectorAll('.app-galeria img').length : 0;
  out.galeriaLinks = gal ? [...gal.querySelectorAll('.app-galeria a')].map((a) => a.getAttribute('href')) : [];
  await cerrarModal();

  // ---- Imprimir etiqueta (cola) ----
  const antes = localStorage.getItem('lumi:etiquetas');
  out.colaAntes = antes ? JSON.parse(antes).length : 0;
  document.querySelector('productos-tabla .printToast').click();
  await sleep(900);
  const despues = localStorage.getItem('lumi:etiquetas');
  out.colaDespues = despues ? JSON.parse(despues).length : 0;
  out.avisoImprimir = (document.querySelector('.app-aviso') || {}).textContent || null;
  out.ultimoItem = despues ? JSON.parse(despues).slice(-1)[0] : null;
  document.querySelector('productos-tabla .printToast').click();
  await sleep(900);
  out.colaTrasDuplicado = JSON.parse(localStorage.getItem('lumi:etiquetas') || '[]').length;
  out.avisoDuplicado = (document.querySelector('.app-aviso') || {}).textContent || null;

  if (antes === null) localStorage.removeItem('lumi:etiquetas');
  else localStorage.setItem('lumi:etiquetas', antes);
  out.colaRestaurada = localStorage.getItem('lumi:etiquetas');
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
