(async function () {
  const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
  const resultado = {};

  window.loadPage(null, '/clientes/lista');
  await sleep(1600);

  // 1) paginación: ir a la página 2
  const paginacion = document.querySelector('lumi-pagination');
  const botonDos = paginacion
    ? Array.from(paginacion.querySelectorAll('.page-link')).find((b) => b.textContent.trim() === '2')
    : null;
  if (botonDos) botonDos.click();
  await sleep(900);
  const primeraFila = document.querySelector('clientes-tabla tbody tr td');
  resultado.pagina2PrimerId = primeraFila ? primeraFila.textContent.trim() : null;

  // 2) búsqueda por "Mariana"
  const buscador = document.querySelector('clientes-tabla input[type="search"]');
  if (buscador) {
    buscador.value = 'Mariana';
    buscador.dispatchEvent(new Event('input', { bubbles: true }));
  }
  await sleep(1200);
  resultado.filasBusqueda = document.querySelectorAll('clientes-tabla tbody tr').length;
  resultado.totalBusqueda = (document.querySelector('.clientes-total') || {}).textContent || null;

  // 3) editar la primera fila: debe abrir el modal de siempre
  const editar = document.querySelector('clientes-tabla .clientes_EditBtn');
  if (editar) editar.click();
  await sleep(900);

  const modal = document.getElementById('clientes_editCliente');
  resultado.modalAbierto = modal ? modal.classList.contains('show') : false;
  resultado.modalNombre = (document.getElementById('clientes_edit_nombre') || {}).value || null;

  return JSON.stringify(resultado);
})();
