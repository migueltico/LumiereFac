/**
 * Prueba de convivencia: Lumi montado en una página con jQuery, Bootstrap JS,
 * SweetAlert y el CSS de la aplicación.
 */

import { html, defineComponent, createForm, when, repeat } from '../index.js';

const ventas = [
  { id: 1, fecha: '2026-11-24', cliente: 'Mariana Viquez', total: 32500 },
  { id: 2, fecha: '2026-11-25', cliente: 'John Vargas', total: 18900 },
  { id: 3, fecha: '2026-11-26', cliente: 'Ariany Vega', total: 42000 },
];

const money = (value) => `₡${value.toLocaleString('es-CR')}`;

const abrirModal = () => {
  window.jQuery('#compatModal').modal('show');
};

const abrirAlerta = () => {
  if (window.Swal) {
    window.Swal.fire({ title: 'SweetAlert', text: 'Llamado desde Lumi', icon: 'success', timer: 1500, showConfirmButton: false });
  }
};

defineComponent('compat-demo', {
  state: () => ({ enviado: false }),
  setup() {
    const form = createForm(
      { nombre: '', email: '' },
      {
        nombre: { required: true, min: 3 },
        email: { required: true, email: true },
      }
    );

    const enviar = form.handleSubmit(async () => {
      this.state.enviado = true;
    });

    return { form, enviar };
  },
  template() {
    const { form, enviar } = this.setup;

    return html`
      <div class="card">
        <div class="card-body">
          <h5 class="card-title mb-3">Componente Lumi</h5>

          <div class="mb-3">
            <button class="btn btn-primary" id="compatOpenModal" @click=${abrirModal}>
              Abrir modal Bootstrap
            </button>
            <button class="btn btn-warning ml-2" id="compatOpenSwal" @click=${abrirAlerta}>
              Abrir SweetAlert
            </button>
            ${when(this.state.enviado, () => html`<span class="badge badge-success ml-2">formulario enviado</span>`)}
          </div>

          <form class="row" @submit=${enviar} novalidate>
            <div class="col-md-4 mb-3">
              <label class="small text-muted">Nombre</label>
              <input
                class="form-control"
                id="compatNombre"
                .value=${form.values.nombre}
                @input=${form.input('nombre')}
                @blur=${form.blur('nombre')}
              />
              ${when(form.errors.nombre, () => html`<small class="text-danger">${form.errors.nombre}</small>`)}
            </div>
            <div class="col-md-4 mb-3">
              <label class="small text-muted">Correo</label>
              <input
                class="form-control"
                id="compatEmail"
                type="email"
                .value=${form.values.email}
                @input=${form.input('email')}
                @blur=${form.blur('email')}
              />
              ${when(form.errors.email, () => html`<small class="text-danger">${form.errors.email}</small>`)}
            </div>
            <div class="col-md-4 mb-3 d-flex align-items-end">
              <button class="btn btn-success" id="compatSubmit">Enviar</button>
            </div>
          </form>

          <table class="table table-sm table-striped mt-3 mb-0">
            <thead>
              <tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Total</th></tr>
            </thead>
            <tbody>
              ${repeat(
                ventas,
                (venta) => venta.id,
                (venta) => html`
                  <tr>
                    <td>${venta.id}</td>
                    <td>${venta.fecha}</td>
                    <td>${venta.cliente}</td>
                    <td>${money(venta.total)}</td>
                  </tr>`
              )}
            </tbody>
          </table>
        </div>
      </div>
    `;
  },
});

/* ------------------------------------------------------------------ */
/* Verificaciones                                                      */
/* ------------------------------------------------------------------ */

const resultados = [];
const check = (name, ok) => resultados.push({ name, ok: Boolean(ok) });
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function verificar() {
  check('jQuery cargado', typeof window.jQuery === 'function');
  check('$ sigue siendo jQuery', window.$ === window.jQuery);
  check('Bootstrap disponible', Boolean(window.jQuery.fn.modal));
  check('SweetAlert disponible', typeof window.Swal !== 'undefined');
  check('componente montado', document.querySelectorAll('compat-demo tbody tr').length === 3);
  check('formulario montado', Boolean(document.querySelector('#compatNombre')));

  // Formulario: vacío no envía, completo sí.
  document.querySelector('#compatSubmit').click();
  await wait(60);
  check('validación bloquea vacío', !document.querySelector('compat-demo .badge-success'));

  const nombre = document.querySelector('#compatNombre');
  nombre.value = 'Ana';
  nombre.dispatchEvent(new Event('input', { bubbles: true }));
  const email = document.querySelector('#compatEmail');
  email.value = 'ana@ejemplo.com';
  email.dispatchEvent(new Event('input', { bubbles: true }));

  document.querySelector('#compatSubmit').click();
  await wait(80);
  check('formulario válido envía', Boolean(document.querySelector('compat-demo .badge-success')));

  // Modal de Bootstrap abierto desde el componente.
  document.querySelector('#compatOpenModal').click();
  await wait(500);
  check('Bootstrap modal abre', document.querySelector('#compatModal').classList.contains('show'));
  window.jQuery('#compatModal').modal('hide');
  await wait(500);
  check('Bootstrap modal cierra', !document.querySelector('#compatModal').classList.contains('show'));

  const fallos = resultados.filter((item) => !item.ok);
  const out = document.getElementById('out');
  out.textContent = resultados.map((item) => `${item.ok ? 'PASS' : 'FAIL'}  ${item.name}`).join('\n');
  out.textContent += `\n\n${resultados.length - fallos.length}/${resultados.length} correctas`;

  document.body.dataset.status = fallos.length ? 'fail' : 'ok';
  document.body.dataset.summary = `${resultados.length - fallos.length}/${resultados.length}`;
  document.title = fallos.length ? 'Lumi compat FAIL' : 'Lumi compat OK';
}

verificar().catch((error) => {
  document.body.dataset.status = 'fail';
  document.body.dataset.error = String(error && error.message);
  document.getElementById('out').textContent = `ERROR: ${error && error.message}`;
});
