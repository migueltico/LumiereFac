/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/usuarios-tabla.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import {
  signal,
  resource,
  jsonFetch,
  postForm,
  when,
  unsafeHTML,
  html,
} from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("usuarios-tabla", {
  props: { puedeEditar: { type: Boolean, default: false } },
  script(__contexto) {
    const { onCleanup } = __contexto || {};

let puedeEditar = this.props.puedeEditar;

const sesionActual = window.__LUMI_SESION__ || {};
const puedeEditarReal = puedeEditar || (Array.isArray(sesionActual.permisos) && sesionActual.permisos.includes('usuarios_editar'));

const ESTADOS = ['inhabilitado', 'habilitado', 'nuevoState'];

const escapar = (texto) =>
  String(texto ?? '').replace(/[&<>"]/g, (caracter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[caracter]));

const ICONO_EDITAR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168z"/></svg>`;
const ICONO_ENLACE = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M6.354 5.5H4a3 3 0 0 0 0 6h3a3 3 0 0 0 2.83-4H9c-.086 0-.17.01-.25.031A2 2 0 0 1 7 10.5H4a2 2 0 1 1 0-4h1.535c.218-.376.495-.714.82-1z"/><path d="M9 5.5a3 3 0 0 0-2.83 4h1.098A2 2 0 0 1 9 6.5h3a2 2 0 1 1 0 4h-1.535a4.02 4.02 0 0 1-.82 1H12a3 3 0 1 0 0-6H9z"/></svg>`;
const ICONO_DESHABILITAR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/><path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z"/></svg>`;

const [busqueda, setBusqueda] = signal('');
const lista = resource(() => jsonFetch('/usuarios/lista.json'), {
  initial: { items: [], total: 0 },
});

const recargar = () => lista.reload();
window.addEventListener('usuarios:actualizados', recargar);
onCleanup(() => window.removeEventListener('usuarios:actualizados', recargar));

const alBuscar = (evento) => setBusqueda(evento.target.value);
const todos = () => (lista.data() && Array.isArray(lista.data().items) ? lista.data().items : []);

const filas = () => {
  const texto = busqueda().trim().toLowerCase();
  const base = todos();
  if (!texto) return base;
  return base.filter((usuario) =>
    `${usuario.nombre || ''} ${usuario.usuario || ''} ${usuario.email || ''} ${usuario.roles || ''}`
      .toLowerCase()
      .includes(texto)
  );
};

const resumen = () =>
  `${filas().length.toLocaleString('es-CR')} de ${todos().length.toLocaleString('es-CR')} usuarios`;

const cargando = () => lista.loading() && todos().length === 0;

const deshabilitar = async (usuario) => {
  const nombre = escapar(usuario.nombre || usuario.usuario || 'el usuario');

  if (window.Swal) {
    const confirmacion = await window.Swal.fire({
      title: '¿Deshabilitar usuario?',
      html: `Se deshabilitará <strong>${nombre}</strong>.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, deshabilitar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#dc2626',
    });
    if (!confirmacion.isConfirmed) return;
  } else if (!window.confirm(`¿Deshabilitar a ${usuario.nombre}?`)) {
    return;
  }

  try {
    const respuesta = await postForm('/usuarios/disableUser', { id: usuario.idusuario });
    if (respuesta && respuesta.error === '00000') {
      if (window.Swal) {
        window.Swal.fire({ title: 'Usuario deshabilitado', icon: 'success', timer: 1600, showConfirmButton: false });
      }
      lista.reload();
    } else if (window.Swal) {
      window.Swal.fire({ title: 'No se pudo deshabilitar', text: (respuesta && respuesta.msg) || '', icon: 'error' });
    }
  } catch (error) {
    if (window.Swal) {
      window.Swal.fire({ title: 'Error de conexión', text: String((error && error.message) || error), icon: 'error' });
    }
  }
};

const columnas = [
  { key: 'idusuario', label: 'ID', align: 'center', width: '60px', type: 'number' },
  { key: 'nombre', label: 'Nombre' },
  { key: 'usuario', label: 'Usuario' },
  { key: 'email', label: 'Correo' },
  { key: 'telefono', label: 'Teléfono', align: 'center' },
  { key: 'direccion', label: 'Dirección' },
  {
    key: 'estado',
    label: 'Estado',
    align: 'center',
    type: 'number',
    render: (usuario) => html`<div class=${ESTADOS[Number(usuario.estado)] || 'inhabilitado'}></div>`,
  },
  {
    key: 'roles',
    label: 'Rol',
    align: 'center',
    render: (usuario) => html`<span class="badge badge-light">${usuario.roles || '—'}</span>`,
  },
  {
    key: 'acciones',
    label: 'Acción',
    width: '130px',
    sortable: false,
    render: (usuario) => html`
      <div class="btn-group usuarios-acciones" role="group" aria-label="Acciones del usuario">
        ${when(puedeEditarReal, () => html`<button type="button" class="btn btn-success btn-sm btnEditUserId"
          data-toggle="modal" data-target="#usuarios_editUsuario"
          data-id=${usuario.idusuario} title="Editar usuario"
          @click=${(evento) => { evento.stopPropagation(); this.emit('editar', usuario); }}>
          ${unsafeHTML(ICONO_EDITAR)}</button>`)}
        ${when(Boolean(usuario.identificador), () => html`<button type="button" class="btn btn-info btn-sm seeLinkBtnUser"
          data-id=${usuario.idusuario} title="Link para contraseña"
          @click=${(evento) => { evento.stopPropagation(); this.emit('enlace', usuario); }}>
          ${unsafeHTML(ICONO_ENLACE)}</button>`)}
        <button type="button" class="btn btn-danger btn-sm usuarios_deshabilitarBtn"
          title="Deshabilitar usuario"
          @click=${(evento) => { evento.stopPropagation(); deshabilitar(usuario); }}>
          ${unsafeHTML(ICONO_DESHABILITAR)}
        </button>
      </div>`,
  },
];

    const __plantilla = () => __html`<div class="usuarios-barra">
  <input type="search" placeholder="Buscar por nombre, usuario, correo o rol" aria-label="Buscar usuario" .value=${busqueda()} @input=${alBuscar} class="form-control" />
  <span class="usuarios-total">${resumen()}</span>
  <button type="button" @click=${recargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
</div>

<lumi-table .columns=${columnas} .rows=${filas()} row-key="idusuario" .loading=${cargando()} empty="No hay usuarios que coincidan" sortable></lumi-table>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "& .usuarios-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }\n  & .usuarios-barra .form-control { max-width: 320px; }\n  & .usuarios-total { font-size: 12px; padding: 6px 10px; background: #e8f4fe; color: #0369a1; border-radius: 999px; }\n  & .usuarios-acciones .btn { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; padding: 0; margin: 1px; }",
});
