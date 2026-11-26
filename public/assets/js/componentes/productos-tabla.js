/**
 * Productos · tabla migrada a Lumi
 * ------------------------------------------------------------------
 * Consume GET /inventario/productos.json (endpoint aditivo).
 * Mantiene el HTML/JS actual para editar, ver imágenes e imprimir: los
 * botones llevan las mismas clases y data-* que esperan los handlers de
 * inventario.js. El habilitar/inhabilitar se maneja aquí, con confirmación.
 */

import {
  html,
  defineComponent,
  signal,
  createQuery,
  when,
  jsonFetch,
  postForm,
  unsafeHTML,
} from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

function formatearFecha(valor) {
  const fecha = new Date(String(valor || '').replace(' ', 'T'));
  if (Number.isNaN(fecha.getTime())) return String(valor || '');
  const dia = String(fecha.getDate()).padStart(2, '0');
  return `${dia}-${MESES[fecha.getMonth()]}-${String(fecha.getFullYear()).slice(-2)}`;
}

function formatearPrecio(valor) {
  const numero = Number(valor);
  if (!Number.isFinite(numero)) return '₡ 0.00';
  return `₡ ${numero.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatearDescuento(valor) {
  const numero = Number(valor);
  return numero > 0 ? `${numero}%` : 'N/A';
}

const escapar = (texto) =>
  String(texto ?? '').replace(/[&<>"]/g, (caracter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[caracter]));

const ICONO_EDITAR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168z"/></svg>`;
const ICONO_VER = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM8 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/><path d="M8 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>`;
const ICONO_IMPRIMIR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>`;
const ICONO_BLOQUEAR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M8 1a3 3 0 0 0-3 3v3H4a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-1V4a3 3 0 0 0-3-3zm2 5H6V4a2 2 0 1 1 4 0v2z"/></svg>`;
const ICONO_HABILITAR = `<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="pointer-events:none"><path d="M8 1a3 3 0 0 0-3 3v3H4a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2V4a3 3 0 0 0-3-3zM6 4a2 2 0 1 1 4 0v2H6V4zm6 9H4V9h8v4z"/><path d="M8 10.5v1.5"/></svg>`;

defineComponent('productos-tabla', {
  props: { puedeEliminar: { type: Boolean, default: false } },

  css: `
    & .productos-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }
    & .productos-barra .form-control { max-width: 320px; }
    & .productos-total { font-size: 12px; padding: 6px 10px; background: #e8f4fe; color: #0369a1; border-radius: 999px; }
    & .productos-inactivos { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: 13px; color: #475569; }
    & .producto-mini { width: 38px; height: 38px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; }
    & .producto-codigo { text-align: center; }
    & .producto-codigo svg { max-width: 120px; max-height: 38px; height: auto; }
    & .producto-codigo p { margin: 0; font-size: 11px; color: #475569; }
    & .producto-sin-categoria { font-size: 11px; }
    & .producto-precio { white-space: nowrap; }
    & .productos-acciones .btn { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; padding: 0; margin: 1px; }
    & .producto-fecha { color: #475569; font-size: 12px; }
  `,

  script({ onCleanup }) {
    const [pagina, setPagina] = signal(1);
    const [busqueda, setBusqueda] = signal('');
    const [limite, setLimite] = signal(20);
    const [soloInactivos, setSoloInactivos] = signal(false);

    const consulta = createQuery(
      ({ page, search, limit, estado }) =>
        jsonFetch(
          `/inventario/productos.json?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}&estado=${estado}`
        ),
      {
        params: () => ({
          page: pagina(),
          search: busqueda(),
          limit: limite(),
          estado: soloInactivos() ? 0 : 1,
        }),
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

    const alCambiarInactivos = (evento) => {
      setSoloInactivos(evento.target.checked);
      setPagina(1);
    };

    const recargar = () => consulta.refresh();
    window.addEventListener('productos:actualizados', recargar);
    onCleanup(() => window.removeEventListener('productos:actualizados', recargar));

    const irAPagina = (evento) => setPagina(evento.detail.page);
    const cambiarLimite = (evento) => {
      setLimite(evento.detail.limit);
      setPagina(1);
    };

    /** Habilitar/inhabilitar con confirmación (el endpoint es el existente). */
    const alternarEstado = async (producto) => {
      const habilitado = Number(producto.estado) === 1;
      const nuevoEstado = habilitado ? 0 : 1;
      const nombre = escapar(producto.descripcion || 'el producto');

      if (window.Swal) {
        const confirmacion = await window.Swal.fire({
          title: habilitado ? '¿Deshabilitar producto?' : '¿Habilitar producto?',
          html: `${nombre}`,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: habilitado ? 'Sí, deshabilitar' : 'Sí, habilitar',
          cancelButtonText: 'Cancelar',
          confirmButtonColor: habilitado ? '#dc2626' : '#0192ec',
        });
        if (!confirmacion.isConfirmed) return;
      } else if (!window.confirm(`¿${habilitado ? 'Deshabilitar' : 'Habilitar'} ${producto.descripcion}?`)) {
        return;
      }

      try {
        const respuesta = await postForm('/inventario/update/product/estado', {
          id: producto.idproducto,
          estado: nuevoEstado,
        });
        if (respuesta && respuesta.error === '00000') {
          if (window.Swal) {
            window.Swal.fire({
              title: habilitado ? 'Producto deshabilitado' : 'Producto habilitado',
              icon: 'success',
              timer: 1600,
              showConfirmButton: false,
            });
          }
          consulta.refresh();
        } else if (window.Swal) {
          window.Swal.fire({ title: 'No se pudo actualizar el estado', text: (respuesta && respuesta.msg) || '', icon: 'error' });
        }
      } catch (error) {
        if (window.Swal) {
          window.Swal.fire({ title: 'Error de conexión', text: String((error && error.message) || error), icon: 'error' });
        }
      }
    };

    return {
      pagina,
      busqueda,
      limite,
      soloInactivos,
      consulta,
      alBuscar,
      alCambiarInactivos,
      recargar,
      alternarEstado,
      irAPagina,
      cambiarLimite,
    };
  },

  html({
    pagina,
    busqueda,
    limite,
    soloInactivos,
    consulta,
    alBuscar,
    alCambiarInactivos,
    recargar,
    alternarEstado,
    irAPagina,
    cambiarLimite,
  }) {
    const datos = consulta.data() || { items: [], total: 0, pages: 1 };
    const filas = datos.items || [];
    const total = datos.total || 0;
    const totalPaginas = datos.pages || 1;
    const cargandoSinDatos = consulta.loading() && filas.length === 0;
    const puedeEliminar = Boolean(this.props.puedeEliminar);

    const paginador = () => html`<lumi-pagination
      .page=${pagina()}
      .total=${totalPaginas}
      .limit=${limite()}
      @cambio=${irAPagina}
      @limite=${cambiarLimite}
    ></lumi-pagination>`;

    const columnas = [
      { key: 'idproducto', label: 'ID', align: 'center', width: '60px', type: 'number' },
      {
        key: 'imagen',
        label: 'Imagen',
        align: 'center',
        sortable: false,
        render: (producto) => html`<img class="producto-mini" src=${producto.imagen} alt=${producto.descripcion} loading="lazy" />`,
      },
      { key: 'descripcion', label: 'Descripción' },
      {
        key: 'codigo',
        label: 'Código',
        align: 'center',
        sortable: false,
        render: (producto) => html`<div class="producto-codigo">
          ${unsafeHTML(producto.barcode_svg)}
          <p>${producto.codigo}</p>
        </div>`,
      },
      {
        key: 'categoria',
        label: 'Categoría',
        render: (producto) =>
          producto.categoria
            ? html`${producto.categoria}`
            : html`<span class="badge bg-danger text-white producto-sin-categoria">Sin categoría</span>`,
      },
      { key: 'marca', label: 'Marca' },
      { key: 'estilo', label: 'Estilo', align: 'center' },
      { key: 'talla', label: 'Talla', align: 'center' },
      {
        key: 'descuento',
        label: 'Descuento',
        align: 'center',
        sortable: false,
        render: (producto) => formatearDescuento(producto.descuento),
      },
      {
        key: 'iva',
        label: 'IVA',
        align: 'center',
        sortable: false,
        render: (producto) => html`<div
          class=${Number(producto.activado_iva) === 1 ? 'gravado' : 'noGravado'}
          title=${`${producto.iva ?? ''} - ${producto.activado_iva ?? ''}`}
        ></div>`,
      },
      {
        key: 'precio_venta',
        label: 'Precio',
        align: 'center',
        type: 'number',
        render: (producto) => html`<strong class="producto-precio">${formatearPrecio(producto.precio_venta)}</strong>`,
      },
      {
        key: 'stock',
        label: 'Stock',
        align: 'center',
        type: 'number',
        render: (producto) => html`<strong>${producto.stock == null ? 0 : producto.stock}</strong>`,
      },
      {
        key: 'ultima_modificacion',
        label: 'Modificado',
        align: 'center',
        render: (producto) => html`<span class="producto-fecha">${formatearFecha(producto.ultima_modificacion)}</span>`,
      },
      {
        key: 'estado',
        label: 'Activado',
        align: 'center',
        type: 'number',
        render: (producto) => html`<div class=${Number(producto.estado) === 1 ? 'habilitado' : 'inhabilitado'}></div>`,
      },
      {
        key: 'acciones',
        label: 'Acciones',
        width: '150px',
        sortable: false,
        render: (producto) => {
          const habilitado = Number(producto.estado) === 1;
          return html`
            <div class="btn-group productos-acciones" role="group" aria-label="Acciones del producto">
              <button type="button" class="btn btn-success btn-sm EditProductBtn"
                      data-toggle="modal" data-target="#EditProduct"
                      data-idProductEdit=${producto.idproducto} title="Editar producto">
                ${unsafeHTML(ICONO_EDITAR)}
              </button>
              <button type="button" class="btn btn-primary btn-sm SeeImgProduct"
                      data-toggle="modal" data-target="#galleryShow"
                      data-urls=${producto.image_url || ''} data-name=${producto.descripcion}
                      data-idProductEdit=${producto.idproducto} title="Ver imágenes">
                ${unsafeHTML(ICONO_VER)}
              </button>
              <button type="button" class="btn btn-info btn-sm printToast"
                      data-idProduct=${producto.codigo} data-name=${producto.descripcion}
                      data-precio=${producto.precio_venta} data-talla=${producto.talla || ''}
                      data-estilo=${producto.estilo || ''} title="Agregar a la cola de impresión">
                ${unsafeHTML(ICONO_IMPRIMIR)}
              </button>
              ${when(
                puedeEliminar,
                () => html`<button type="button"
                  class=${`btn ${habilitado ? 'btn-danger' : 'btn-primary'} btn-sm productos_estadoBtn`}
                  title=${habilitado ? 'Deshabilitar producto' : 'Habilitar producto'}
                  @click=${(evento) => {
                    evento.stopPropagation();
                    alternarEstado(producto);
                  }}>
                  ${unsafeHTML(habilitado ? ICONO_BLOQUEAR : ICONO_HABILITAR)}
                </button>`
              )}
            </div>`;
        },
      },
    ];

    return html`
      <div class="productos-barra">
        <input
          class="form-control"
          type="search"
          placeholder="Buscar producto (descripción, marca, estilo o código)"
          aria-label="Buscar producto"
          .value=${busqueda()}
          @input=${alBuscar}
        />
        <label class="productos-inactivos">
          <input type="checkbox" .checked=${soloInactivos()} @change=${alCambiarInactivos} />
          Buscar inactivos
        </label>
        <span class="productos-total">Total de productos: ${total.toLocaleString('es-CR')}</span>
        <button type="button" class="btn btn-outline-secondary btn-sm" @click=${recargar}>
          Actualizar
        </button>
      </div>

      ${when(
        consulta.error(),
        () => html`<div class="alert alert-warning">
          No se pudo cargar la lista de productos.
          <button type="button" class="btn btn-sm btn-outline-secondary ml-2" @click=${recargar}>
            Reintentar
          </button>
        </div>`
      )}

      ${when(totalPaginas > 1, () => html`<div class="mb-3">${paginador()}</div>`)}

      <lumi-table
        .columns=${columnas}
        .rows=${filas}
        row-key="idproducto"
        .loading=${cargandoSinDatos}
        empty=${soloInactivos() ? 'No hay productos inactivos' : 'No hay productos que coincidan con la búsqueda'}
        sortable
      ></lumi-table>

      ${when(totalPaginas > 1, () => html`<div class="mt-3">${paginador()}</div>`)}
    `;
  },
});
