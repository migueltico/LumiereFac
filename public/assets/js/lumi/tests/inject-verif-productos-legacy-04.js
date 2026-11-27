(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(5000);
  const out = {};

  // instrumentación: ¿el click llega al documento (burbujea) y el componente emite?
  let clicksDocumento = 0;
  const contador = () => { clicksDocumento += 1; };
  document.addEventListener('click', contador, false);
  const host = document.querySelector('productos-tabla');
  const eventos = [];
  ['editar', 'imagenes', 'imprimir'].forEach((n) => {
    host.addEventListener(n, (e) => eventos.push({ evento: n, id: e.detail && e.detail.idproducto }));
  });

  const modalEdit = document.getElementById('EditProduct');
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(1200);
  out.edit = {
    clicksLlegaronADocumento: clicksDocumento,
    eventosEmitidos: eventos.map((e) => e.evento),
    modalBootstrapAbierto: modalEdit.classList.contains('show'),
    campoDescripcion: (document.getElementById('EditProduct_descripcion') || {}).value,
    titulo: (document.getElementById('editIdProducto') || {}).textContent,
  };

  // galería
  document.querySelector('productos-tabla .SeeImgProduct').click();
  await sleep(900);
  const gal = document.getElementById('galleryShow');
  out.galeria = { modalAbierto: gal.classList.contains('show'), items: gal.querySelectorAll('.carousel-item').length };

  // imprimir etiqueta
  const antes = localStorage.getItem('toPrint');
  document.querySelector('productos-tabla .printToast').click();
  await sleep(900);
  out.imprimir = {
    colaAntes: antes ? JSON.parse(antes).length : 0,
    colaDespues: JSON.parse(localStorage.getItem('toPrint') || '[]').length,
    toast: [...document.querySelectorAll('.swal2-container')].map((c) => (c.innerText || '').replace(/\s+/g, ' ').trim()).join('|'),
  };
  if (antes === null) localStorage.removeItem('toPrint'); else localStorage.setItem('toPrint', antes);

  document.removeEventListener('click', contador, false);
  out.errores = window.__lumiErrors || null;

  // Para la captura: intentamos abrir Editar de nuevo (se verá que no ocurre nada)
  document.querySelector('productos-tabla .EditProductBtn').click();
  await sleep(1000);
  return JSON.stringify(out);
})();
