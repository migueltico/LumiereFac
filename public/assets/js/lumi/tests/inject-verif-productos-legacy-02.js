(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const $jq = window.jQuery;
  await sleep(5000);
  const out = {};

  const nuevo = document.getElementById('newProduct');
  out.hayNuevo = Boolean(nuevo);
  nuevo.click();
  await sleep(1200);
  const modal = document.getElementById('addProduct');
  out.modalVisible = modal ? modal.classList.contains('show') : false;
  out.titulo = modal ? (modal.querySelector('.modal-title') || {}).textContent : null;
  out.campos = [...modal.querySelectorAll('input[id], select[id], textarea[id]')].map((c) => c.id);
  out.switchesTiendas = [...modal.querySelectorAll('.db_selected')].map((c) => ({
    id: c.id, db: c.dataset.db, checked: c.checked, label: (c.parentElement.querySelector('label') || {}).textContent,
  }));
  out.textoTiendas = (modal.querySelector('p') || {}).textContent || null;
  out.botonGenerarCodigo = Boolean(modal.querySelector('#addProduct_generarCodigo'));

  // Enviar vacío: valida sin guardar (preventDefault)
  document.getElementById('AddProductFormBtn').click();
  await sleep(600);
  out.invalidos = [...modal.querySelectorAll('.is-invalid')].map((c) => c.id);
  out.cantidadInvalidos = out.invalidos.length;
  out.swalVisible = [...document.querySelectorAll('.swal2-container')].some((c) => c.offsetParent !== null || c.style.display !== 'none');
  out.erroresTexto = [...modal.querySelectorAll('.invalid-feedback')].map((e) => e.textContent);

  // IVA marcado sin valor -> invalida iva_valor
  document.getElementById('addProduct_iva').click();
  document.getElementById('AddProductFormBtn').click();
  await sleep(500);
  out.invalidosConIva = [...modal.querySelectorAll('.is-invalid')].map((c) => c.id);

  out.errores = window.__lumiErrors || null;
  return JSON.stringify(out);
})();
