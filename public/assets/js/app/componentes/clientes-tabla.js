/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/clientes-tabla.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createQuery, jsonFetch, postForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("clientes-tabla", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const [pagina, setPagina] = signal(1);
const [busqueda, setBusqueda] = signal('');
const [limite, setLimite] = signal(20);

const consulta = createQuery(
  ({ page, search, limit }) =>
    jsonFetch(`/clientes/lista.json?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`),
  {
    params: () => ({ page: pagina(), search: busqueda(), limit: limite() }),
    initial: { items: [], total: 0, pages: 1 },
    onCleanup,
  }
);

/** El formulario viejo guarda la dirección como "linea1;linea2". */
function limpiarDireccion(direccion) {
  const texto = direccion || '';
  if (!texto.includes(';')) return texto;
  const partes = texto.split(';');
  return `${partes[0] || ''} ${partes[1] || ''}`.trim();
}

const escapar = (texto) =>
  String(texto ?? '').replace(/[&<>"]/g, (caracter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[caracter]));

let temporizador = null;
const alBuscar = (evento) => {
  const valor = evento.target.value;
  clearTimeout(temporizador);
  temporizador = setTimeout(() => {
    setBusqueda(valor);
    setPagina(1);
  }, 280);
};
onCleanup(() => clearTimeout(temporizador));

const recargar = () => consulta.refresh();
window.addEventListener('clientes:actualizados', recargar);
onCleanup(() => window.removeEventListener('clientes:actualizados', recargar));

const datos = () => consulta.data() || { items: [], total: 0, pages: 1 };
const filas = () => datos().items || [];
const total = () => datos().total || 0;
const totalPaginas = () => datos().pages || 1;
const cargandoSinDatos = () => consulta.loading() && filas().length === 0;

const irAPagina = (evento) => setPagina(evento.detail.page);
const cambiarLimite = (evento) => {
  setLimite(evento.detail.limit);
  setPagina(1);
};

/** Eliminación lógica (estado = 0), con confirmación para evitar accidentes. */
const borrar = async (cliente) => {
  const nombre = escapar(cliente.nombre || 'el cliente');

  if (window.Swal) {
    const confirmacion = await window.Swal.fire({
      title: '¿Eliminar cliente?',
      html: `Se deshabilitará <strong>${nombre}</strong>.<br><small>Sus facturas se conservan.</small>`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#dc2626',
    });
    if (!confirmacion.isConfirmed) return;
  } else if (!window.confirm(`¿Eliminar a ${cliente.nombre}?`)) {
    return;
  }

  try {
    const respuesta = await postForm('/clientes/deleteCliente', { id: cliente.idcliente });
    if (respuesta && respuesta.error === '00000') {
      if (window.Swal) {
        window.Swal.fire({ title: 'Cliente eliminado', icon: 'success', timer: 1600, showConfirmButton: false });
      }
      consulta.refresh();
    } else if (window.Swal) {
      window.Swal.fire({ title: 'No se pudo eliminar', text: (respuesta && respuesta.msg) || '', icon: 'error' });
    }
  } catch (error) {
    if (window.Swal) {
      window.Swal.fire({ title: 'Error de conexión', text: String((error && error.message) || error), icon: 'error' });
    }
  }
};

const columnas = [
  { key: 'idcliente', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'nombre', label: 'Nombre' },
  { key: 'cedula', label: 'Cédula', align: 'center' },
  { key: 'telefono', label: 'Teléfono', align: 'center' },
  { key: 'email', label: 'Email' },
  {
    key: 'direccion',
    label: 'Dirección',
    render: (cliente) => html`<span class="clientes-direccion">${limpiarDireccion(cliente.direccion) || '—'}</span>`,
  },
  {
    key: 'accion',
    label: 'Acción',
    width: '110px',
    sortable: false,
    render: (cliente) => html`
      <div class="btn-group clientes-acciones" role="group" aria-label="Acciones del cliente">
        <button type="button" class="btn btn-success btn-sm clientes_EditBtn"
                data-id=${cliente.idcliente} title="Editar cliente"
                @click=${(evento) => { evento.stopPropagation(); this.emit('editar', cliente); }}>
          <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none">
            <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168z"/>
          </svg>
        </button>
        <button type="button" class="btn btn-danger btn-sm clientes_deleteBtn"
                data-id=${cliente.idcliente} title="Eliminar cliente"
                @click=${(evento) => { evento.stopPropagation(); borrar(cliente); }}>
          <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none">
            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
            <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z"/>
          </svg>
        </button>
      </div>`,
  },
];

    const __plantilla = () => __html`<div class="clientes-barra">
  <input type="search" placeholder="Buscar por nombre o cédula" aria-label="Buscar cliente" .value=${busqueda()} @input=${alBuscar} class="form-control" />
  <span class="clientes-total">${total().toLocaleString('es-CR')} clientes</span>
  <button type="button" @click=${recargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
</div>

${__when(consulta.error(), () => __html`
  <div class="alert alert-warning">
    No se pudo cargar la lista de clientes.
    <button type="button" @click=${recargar} class="btn btn-sm btn-outline-secondary ml-2">Reintentar</button>
  </div>
`)}

${__when(totalPaginas() > 1, () => __html`
  <div class="mb-3">
    <lumi-pagination .page=${pagina()} .total=${totalPaginas()} .limit=${limite()} @cambio=${irAPagina} @limite=${cambiarLimite}></lumi-pagination>
  </div>
`)}

<lumi-table .columns=${columnas} .rows=${filas()} row-key="idcliente" .loading=${cargandoSinDatos()} empty="No hay clientes que coincidan con la búsqueda" sortable></lumi-table>

${__when(totalPaginas() > 1, () => __html`
  <div class="mt-3">
    <lumi-pagination .page=${pagina()} .total=${totalPaginas()} .limit=${limite()} @cambio=${irAPagina} @limite=${cambiarLimite}></lumi-pagination>
  </div>
`)}`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "& .clientes-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }\n  & .clientes-barra .form-control { max-width: 340px; }\n  & .clientes-barra .clientes-total { font-size: 12px; padding: 6px 10px; background: #e8f4fe; color: #0369a1; border-radius: 999px; }\n  & .clientes-acciones .btn { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0; }\n  & .clientes-direccion { color: #475569; }",
});
