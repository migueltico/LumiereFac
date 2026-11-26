(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/clientes/lista');
  await sleep(1600);
  document.querySelector('.clientes_deleteBtn').click();
  await sleep(700);
  const popup = document.querySelector('.swal2-popup');
  return JSON.stringify({
    paginaciones: document.querySelectorAll('lumi-pagination').length,
    dialogo: popup ? (popup.querySelector('.swal2-title') || {}).textContent : null,
    texto: popup ? popup.innerText.replace(/\s+/g, ' ').slice(0, 160) : null
  });
})();
