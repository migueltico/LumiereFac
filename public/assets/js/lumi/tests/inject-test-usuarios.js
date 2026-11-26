(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1800);
  const filas = () => document.querySelectorAll('usuarios-tabla tbody tr').length;
  const out = {};

  // 1) filtro de búsqueda
  const input = document.querySelector('usuarios-tabla input[type="search"]');
  const todas = filas();
  input.value = 'Admin';
  input.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(300);
  out.filasTodas = todas;
  out.filasFiltradas = filas();
  out.contador = (document.querySelector('usuarios-tabla .usuarios-total') || {}).textContent || null;
  input.value = '';
  input.dispatchEvent(new Event('input', { bubbles: true }));
  await sleep(300);

  // 2) modal de edición (handler existente)
  document.querySelector('usuarios-tabla .btnEditUserId').click();
  await sleep(1400);
  out.modalAbierto = Boolean(document.querySelector('#usuarios_editUsuario.show'));
  out.modalNombre = (document.getElementById('usuarios_edit_nombre') || {}).value || null;
  if (window.jQuery) window.jQuery('#usuarios_editUsuario').modal('hide');
  await sleep(500);

  // 3) confirmación de deshabilitar (se cancela, no se borra nada)
  document.querySelector('usuarios-tabla .usuarios_deshabilitarBtn').click();
  await sleep(700);
  out.dialogo = (document.querySelector('.swal2-title') || {}).textContent || null;
  const cancelar = document.querySelector('.swal2-cancel');
  if (cancelar) cancelar.click();
  await sleep(400);
  out.filasDespues = filas();

  return JSON.stringify(out);
})();
