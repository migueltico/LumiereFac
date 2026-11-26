/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-usuarios.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm } from '/js/lumi/index.js';
import '/js/app/componentes/usuarios-tabla.js';

__defineComponent("pagina-usuarios", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeEditar = permisos.includes('usuarios_editar');

const [roles, setRoles] = signal([]);
const [modal, setModal] = signal(null); // 'nuevo' | 'editar' | 'enlace'
const [usuarioId, setUsuarioId] = signal('');
const [usuarioEtiqueta, setUsuarioEtiqueta] = signal('');
const [guardando, setGuardando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');
const [enlace, setEnlace] = signal('');
const [copiado, setCopiado] = signal(false);

const form = createForm(
  { nombre: '', correo: '', telefono: '', direccion: '', rol: '0' },
  {
    nombre: (valor) => (valor && valor.trim() ? '' : 'El nombre es obligatorio'),
    correo: (valor) =>
      !valor || /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(valor) ? '' : 'Correo inválido',
  }
);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

fetch('/usuarios/roles.json', { headers: { Accept: 'application/json' } })
  .then((respuesta) => respuesta.json())
  .then((datos) => setRoles(Array.isArray(datos.items) ? datos.items : []))
  .catch(() => setRoles([]));

const abrirNuevo = () => {
  form.reset();
  setErrorGuardar('');
  setModal('nuevo');
};

const cerrar = () => {
  if (guardando()) return;
  setModal(null);
  setCopiado(false);
};

const abrirEditar = async (evento) => {
  const usuario = evento.detail;
  if (!usuario) return;

  setUsuarioId(usuario.idusuario);
  setUsuarioEtiqueta(usuario.usuario || '');
  setErrorGuardar('');
  setModal('editar');

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', usuario.idusuario);
    const respuesta = await fetch('/usuarios/getUserById', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const encontrado = datos.data || {};

    form.reset({
      nombre: encontrado.nombre || '',
      correo: encontrado.email || '',
      telefono: encontrado.telefono || '',
      direccion: encontrado.direccion || '',
      rol: String(encontrado.rol || '0'),
    });
  } catch (error) {
    setErrorGuardar('No se pudo cargar el usuario');
  }
};

const abrirEnlace = async (evento) => {
  const usuario = evento.detail;
  if (!usuario) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', usuario.idusuario);
    const respuesta = await fetch('/verIdentificador', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const info = datos.data || {};

    if (datos.rows > 0 && info.identificador) {
      setEnlace(`${location.origin}/getPassword/${encodeURIComponent(info.db)}/${encodeURIComponent(info.identificador)}`);
      setCopiado(false);
      setModal('enlace');
    } else {
      mostrarAviso('Ese usuario ya activó su contraseña o no tiene un link pendiente');
    }
  } catch (error) {
    mostrarAviso('No se pudo generar el enlace de contraseña');
  }
};

const copiarEnlace = async () => {
  try {
    await navigator.clipboard.writeText(enlace());
    setCopiado(true);
  } catch (error) {
    const campo = document.querySelector('.app-enlace');
    if (campo) {
      campo.select();
      document.execCommand('copy');
      setCopiado(true);
    }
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
    cuerpo.append('correo', valores.correo);
    cuerpo.append('telefono', valores.telefono);
    cuerpo.append('direccion', valores.direccion);
    cuerpo.append('rol', valores.rol);

    let url = '/usuarios/setUser';
    if (editando) {
      url = '/usuarios/editUser';
      cuerpo.append('id', usuarioId());
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos.error === '00000') {
      setModal(null);
      mostrarAviso(editando ? 'Usuario actualizado' : 'Usuario agregado');
      window.dispatchEvent(new CustomEvent('usuarios:actualizados'));
    } else {
      setErrorGuardar(datos.msg || 'No se pudo guardar el usuario');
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
    <h1>Usuarios</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeEditar, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo usuario</button>
      `)}
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <usuarios-tabla .puedeEditar="$${puedeEditar}" @editar=${abrirEditar} @enlace=${abrirEnlace}></usuarios-tabla>
</section>

${__when(modal() === 'nuevo' || modal() === 'editar', () => __html`
  <div @click=${alFondo} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de usuario" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nuevo usuario' : 'Editar usuario'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Nombre y apellidos *</span>
            <input .value=${form.values.nombre} @input=${form.input('nombre')} @blur=${form.blur('nombre')} class="form-control" />
            ${__when(form.errors.nombre, () => __html`<small class="app-error">${form.errors.nombre}</small>`)}
          </label>

          <label class="app-campo ancho">
            <span>Correo</span>
            <input type="email" .value=${form.values.correo} @input=${form.input('correo')} @blur=${form.blur('correo')} class="form-control" />
            ${__when(form.errors.correo, () => __html`<small class="app-error">${form.errors.correo}</small>`)}
          </label>

          <label class="app-campo">
            <span>Teléfono</span>
            <input .value=${form.values.telefono} @input=${form.input('telefono')} class="form-control" />
          </label>

          <label class="app-campo">
            <span>Dirección</span>
            <input .value=${form.values.direccion} @input=${form.input('direccion')} class="form-control" />
          </label>

          <label class="app-campo ancho">
            <span>Rol</span>
            <select .value=${form.values.rol} @change=${form.input('rol')} class="form-control">
              <option value="0">Seleccione un Rol</option>
              ${__repeat(roles(), (rol, __indice) => rol.idrol, (rol, __indice) => __html`
                <option .value=${String(rol.idrol)}>${rol.rol}</option>
              `)}
            </select>
          </label>

          ${__when(modal() === 'editar', () => __html`
            <p class="app-nota">Usuario: <strong>${usuarioEtiqueta()}</strong></p>
          `, () => __html`
            <p class="app-nota">El usuario y el link de contraseña se generan automáticamente.</p>
          `)}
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
`)}

${__when(modal() === 'enlace', () => __html`
  <div @click=${alFondo} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Link de contraseña" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Link para agregar contraseña</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <p class="app-nota">Comparte este enlace con la persona para que cree su contraseña:</p>
        <input readonly .value=${enlace()} class="form-control app-enlace" />
        ${__when(copiado(), () => __html`<div style="margin-top: 12px" class="app-aviso">Enlace copiado</div>`)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} class="btn btn-secondary btn-sm">Cerrar</button>
        <button type="button" @click=${copiarEnlace} class="btn btn-primary btn-sm">Copiar enlace</button>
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
