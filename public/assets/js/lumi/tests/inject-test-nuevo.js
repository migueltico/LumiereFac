(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/clientes/lista');
  await sleep(1600);
  document.querySelector('#clientes_newProduct').click();
  await sleep(700);
  const modal = document.getElementById('clientes_addCliente');
  return JSON.stringify({
    modalNuevoAbierto: modal ? modal.classList.contains('show') : false,
    titulo: (document.querySelector('#clientes_addCliente .modal-title') || {}).textContent || null
  });
})();
