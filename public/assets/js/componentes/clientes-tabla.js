/**
 * Clientes · tabla migrada a Lumi
 * ------------------------------------------------------------------
 * Consume GET /clientes/lista.json (endpoint aditivo, solo lectura).
 * Mantiene los botones y modales actuales: el botón Editar conserva la clase
 * `clientes_EditBtn` para que el handler existente de clientes.js abra el
 * modal de siempre.
 */

import {
  html,
  defineComponent,
  signal,
  createQuery,
  when,
  jsonFetch,
  postForm,
} from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

/** El formulario viejo guarda la dirección como "linea1;linea2". */function limpiarDireccion(direccion) {
  const texto = direccion || '';
  if (!texto.includes(';')) return texto;
  const partes = texto.split(';');
  return `${partes[0] || ''} ${partes[1] || ''}`.trim();
}


defineComponent('clientes-tabla', {
  css: `
    & .clientes-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }
    & .clientes-barra .form-control { max-width: 340px; }
    & .clientes-barra .clientes-total { font-size: 12px; padding: 6px 10px; background: #e8f4fe; color: #0369a1; border-radius: 999px; }
    & .clientes-acciones .btn { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0; }
    & .clientes-direccion { color: #475569; }
  `,

  script({ onCleanup }) {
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

    const escapar = (texto) =>
      String(texto ?? '').replace(/[&<>"]/g, (caracter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[caracter]));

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

    const irAPagina = (evento) => setPagina(evento.detail.page);
    const cambiarLimite = (evento) => {
      setLimite(evento.detail.limit);
      setPagina(1);
    };

    return { pagina, busqueda, limite, consulta, alBuscar, recargar, borrar, irAPagina, cambiarLimite };
  },

  html({ pagina, busqueda, limite, consulta, alBuscar, recargar, borrar, irAPagina, cambiarLimite }) {
    const datos = consulta.data() || { items: [], total: 0, pages: 1 };
    const filas = datos.items || [];
    const total = datos.total || 0;
    const totalPaginas = datos.pages || 1;
    const cargandoSinDatos = consulta.loading() && filas.length === 0;

    const paginador = () => html`<lumi-pagination
      .page=${pagina()}
      .total=${totalPaginas}
      .limit=${limite()}
      @cambio=${irAPagina}
      @limite=${cambiarLimite}
    ></lumi-pagination>`;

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
                    data-id=${cliente.idcliente} title="Editar cliente">
              <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none">
                <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168z"/>
              </svg>
            </button>
            <button type="button" class="btn btn-danger btn-sm clientes_deleteBtn"
                    data-id=${cliente.idcliente} title="Eliminar cliente"
                    @click=${(evento) => {
                      evento.stopPropagation();
                      borrar(cliente);
                    }}>
              <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none">
                <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
                <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z"/>
              </svg>
            </button>
          </div>`,
      },
    ];

    return html`
      <div class="clientes-barra">
        <input
          class="form-control"
          type="search"
          placeholder="Buscar por nombre o cédula"
          aria-label="Buscar cliente"
          .value=${busqueda()}
          @input=${alBuscar}
        />
        <span class="clientes-total">${total.toLocaleString('es-CR')} clientes</span>
        <button type="button" class="btn btn-outline-secondary btn-sm" @click=${recargar}>
          Actualizar
        </button>
      </div>

      ${when(
        consulta.error(),
        () => html`<div class="alert alert-warning">
          No se pudo cargar la lista de clientes.
          <button type="button" class="btn btn-sm btn-outline-secondary ml-2" @click=${recargar}>
            Reintentar
          </button>
        </div>`
      )}

      ${when(totalPaginas > 1, () => html`<div class="mb-3">${paginador()}</div>`)}

      <lumi-table
        .columns=${columnas}
        .rows=${filas}
        row-key="idcliente"
        .loading=${cargandoSinDatos}
        empty="No hay clientes que coincidan con la búsqueda"
        sortable
      ></lumi-table>

      ${when(totalPaginas > 1, () => html`<div class="mt-3">${paginador()}</div>`)}
    `;
  },
});

