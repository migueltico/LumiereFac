(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(5000);
  const out = {};
  const modalEdit = document.getElementById('EditProduct');

  // ---- Editar ----
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(2000);
  out.modalEditVisible = modalEdit.classList.contains('show');
  out.tituloEdit = (modalEdit.querySelector('#editIdProducto') || {}).textContent;
  out.valores = {};
  ['descripcion', 'descripcion_short', 'marca', 'estilo', 'iva_valor', 'txtcodigoBarra'].forEach((k) => {
    const el = document.getElementById('EditProduct_' + k);
    out.valores[k] = el ? el.value : null;
  });
  out.selects = {};
  ['cbCategoria', 'cbCategoriaPrecio', 'cbDescuento', 'cbOferta', 'cbTalla'].forEach((k) => {
    const el = document.getElementById('EditProduct_' + k);
    out.selects[k] = el ? { valor: el.value, opciones: el.options.length, texto: el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : null } : null;
  });
  out.ivaChecked = (document.getElementById('EditProduct_iva') || {}).checked;
  out.estadoChecked = (document.getElementById('EditProduct_editEstadoCheck') || {}).checked;
  out.imgExistentes = document.querySelectorAll('#EditProduct_imageContainer .imgContainerChildren').length;
  out.tieneGenerar = Boolean(document.getElementById('EditProduct_generarCodigo'));
  out.tieneUpload = Boolean(document.getElementById('EditProduct_filesImages'));
  out.errorEdit = window.__lumiErrors || null;

  // ---- Galería (con modal edit aún abierto se cierra antes) ----
  const $jq = window.jQuery;
  $jq('#EditProduct').modal('hide');
  await sleep(900);
  document.querySelector('productos-tabla .SeeImgProduct').click();
  await sleep(1200);
  const gal = document.getElementById('galleryShow');
  out.galeriaVisible = gal.classList.contains('show');
  out.galeriaTitulo = (gal.querySelector('#galleryShowTitle') || {}).textContent;
  out.galeriaIndicadores = gal.querySelectorAll('.carousel-indicators li').length;
  out.galeriaItems = gal.querySelectorAll('.carousel-inner .carousel-item').length;
  $jq('#galleryShow').modal('hide');
  await sleep(800);

  // ---- Imprimir etiqueta (cola) ----
  const antes = localStorage.getItem('toPrint');
  out.colaAntes = antes ? JSON.parse(antes).length : 0;
  document.querySelector('productos-tabla .printToast').click();
  await sleep(900);
  const despues = localStorage.getItem('toPrint');
  out.colaDespues = despues ? JSON.parse(despues).length : 0;
  out.swalToast = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  out.ultimoItem = despues ? JSON.parse(despues).slice(-1)[0] : null;
  // duplicado: mismo producto otra vez
  document.querySelector('productos-tabla .printToast').click();
  await sleep(800);
  out.colaTrasDuplicado = JSON.parse(localStorage.getItem('toPrint') || '[]').length;
  out.swalToast2 = [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|');
  const btn = document.querySelector('.swal2-confirm');
  if (btn) btn.click();
  await sleep(500);

  // ---- Restaurar cola al estado inicial ----
  if (antes === null) localStorage.removeItem('toPrint');
  else localStorage.setItem('toPrint', antes);
  out.colaRestaurada = localStorage.getItem('toPrint');
  out.errores = window.__lumiErrors || null;
  // dejar modal de edición abierto para la captura
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(2000);
  return JSON.stringify(out);
})();
