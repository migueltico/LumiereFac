(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  window.loadPage(null, '/clientes/lista');
  await sleep(1600);
  const antes = document.querySelectorAll('clientes-tabla tbody tr').length;
  document.querySelector('.clientes_deleteBtn').click();
  await sleep(600);
  const cancelar = document.querySelector('.swal2-cancel');
  if (cancelar) cancelar.click();
  await sleep(600);
  return JSON.stringify({ filasAntes: antes, filasDespues: document.querySelectorAll('clientes-tabla tbody tr').length, total: (document.querySelector('.clientes-total') || {}).textContent });
})();
