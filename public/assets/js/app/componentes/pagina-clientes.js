/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-clientes.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm } from '/js/lumi/index.js';
import '/js/app/componentes/clientes-tabla.js';

__defineComponent("pagina-clientes", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};

const [modal, setModal] = signal(null); // null | 'nuevo' | 'editar'
const [guardando, setGuardando] = signal(false);
const [clienteId, setClienteId] = signal('');
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const form = createForm(
  { nombre: '', cedula: '', tel: '', email: '', direccion: '', direccion2: '' },
  {
    nombre: (valor) => (valor && valor.trim() ? '' : 'El nombre es obligatorio'),
    tel: (valor) => {
      const limpio = String(valor || '').trim();
      if (!limpio) return 'El teléfono es obligatorio';
      return /^[0-9]+$/.test(limpio) ? '' : 'El teléfono debe ser numérico';
    },
  }
);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

const abrirNuevo = () => {
  form.reset();
  setClienteId('');
  setErrorGuardar('');
  setModal('nuevo');
};

const cerrar = () => {
  if (guardando()) return;
  setModal(null);
};

/** El botón Editar de la tabla emite `editar` con el cliente. */
const abrirEditar = async (evento) => {
  const cliente = evento.detail;
  if (!cliente) return;

  setClienteId(cliente.idcliente);
  setErrorGuardar('');
  setModal('editar');

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', cliente.idcliente);
    const respuesta = await fetch('/clientes/getClienteById', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const encontrado = datos.data || {};
    const direccion = String(encontrado.direccion || '').split(';');

    form.reset({
      nombre: encontrado.nombre || '',
      cedula: encontrado.cedula || '',
      tel: encontrado.telefono || '',
      email: encontrado.email || '',
      direccion: direccion[0] || '',
      direccion2: direccion[1] || '',
    });
  } catch (error) {
    setErrorGuardar('No se pudo cargar el cliente');
  }
};

const guardar = async () => {
  if (!form.validate()) return;

  const valores = { ...form.values };
  const editando = modal() === 'editar';
  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('nombre', valores.nombre);
    cuerpo.append('cedula', valores.cedula);
    cuerpo.append('tel', valores.tel);
    cuerpo.append('email', valores.email);
    cuerpo.append('direccion', valores.direccion);
    cuerpo.append('direccion2', valores.direccion2);

    let url = '/clientes/addcliente';
    if (editando) {
      url = '/clientes/updateClienteById';
      cuerpo.append('idcliente', clienteId());
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos.error === '00000') {
      setModal(null);
      mostrarAviso(editando ? 'Cliente actualizado' : 'Cliente agregado');
      window.dispatchEvent(new CustomEvent('clientes:actualizados'));
    } else {
      setErrorGuardar(datos.msg || 'No se pudo guardar el cliente');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  } finally {
    setGuardando(false);
  }
};

const alFondo = (evento) => {
  if (evento.target === evento.currentTarget) cerrar();
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Clientes</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo cliente</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <clientes-tabla @editar=${abrirEditar}></clientes-tabla>
</section>

${__when(modal(), () => __html`
  <div @click=${alFondo} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de cliente" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nuevo cliente' : 'Editar cliente'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Nombre *</span>
            <input .value=${form.values.nombre} @input=${form.input('nombre')} @blur=${form.blur('nombre')} class="form-control" />
            ${__when(form.errors.nombre, () => __html`<small class="app-error">${form.errors.nombre}</small>`)}
          </label>

          <label class="app-campo">
            <span>Cédula</span>
            <input .value=${form.values.cedula} @input=${form.input('cedula')} class="form-control" />
          </label>

          <label class="app-campo">
            <span>Teléfono *</span>
            <input .value=${form.values.tel} @input=${form.input('tel')} @blur=${form.blur('tel')} class="form-control" />
            ${__when(form.errors.tel, () => __html`<small class="app-error">${form.errors.tel}</small>`)}
          </label>

          <label class="app-campo ancho">
            <span>Correo</span>
            <input type="email" .value=${form.values.email} @input=${form.input('email')} class="form-control" />
          </label>

          <label class="app-campo ancho">
            <span>Dirección</span>
            <input .value=${form.values.direccion} @input=${form.input('direccion')} class="form-control" />
          </label>

          <label class="app-campo ancho">
            <span>Dirección 2</span>
            <input .value=${form.values.direccion2} @input=${form.input('direccion2')} class="form-control" />
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} ?disabled=${guardando()} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardar} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Guardando…' : 'Guardar cambios'}
        </button>
      </footer>
    </div>
  </div>
`)}`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
