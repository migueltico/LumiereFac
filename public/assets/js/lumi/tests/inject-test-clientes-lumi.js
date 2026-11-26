(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1800);
  const filas = () => document.querySelectorAll('clientes-tabla tbody tr').length;
  const total = () => (document.querySelector('clientes-tabla .clientes-total') || {}).textContent || null;
  const out = { totalInicial: total(), filasInicial: filas() };

  const input = document.querySelector('clientes-tabla input[type="search"]');
  input.value = 'Mariana';
  input.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(1500);
  out.filasFiltradas = filas();
  out.totalFiltrado = total();

  const editar = document.querySelector('clientes-tabla .clientes_EditBtn');
  editar.click();
  await sleep(1600);
  out.modalAbierto = Boolean(document.querySelector('#clientes_editCliente.show'));
  out.nombreModal = (document.getElementById('clientes_edit_nombre') || {}).value || null;
  if (window.jQuery) window.jQuery('#clientes_editCliente').modal('hide');
  await sleep(400);
  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
