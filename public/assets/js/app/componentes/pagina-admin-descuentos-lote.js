/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-descuentos-lote.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-admin-descuentos-lote", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeAplicar = permisos.includes('descuento_lote_modulo');

const [descuentos, setDescuentos] = signal([]);
const [descuentoId, setDescuentoId] = signal('');
const [busqueda, setBusqueda] = signal('');
const [resultados, setResultados] = signal([]);
const [seleccionados, setSeleccionados] = signal([]);
const [buscando, setBuscando] = signal(false);
const [aplicando, setAplicando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorAplicar, setErrorAplicar] = signal('');

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const exito = (datos) => Boolean(datos) && (datos.error === '00000' || datos.error === 0 || datos.estado === true);

const codigos = () => seleccionados().map((producto) => producto.codigo);
const estaSeleccionado = (codigo) => seleccionados().some((producto) => producto.codigo === codigo);

const alternarProducto = (producto) => {
  if (estaSeleccionado(producto.codigo)) {
    setSeleccionados(seleccionados().filter((item) => item.codigo !== producto.codigo));
  } else {
    setSeleccionados([...seleccionados(), producto]);
  }
};

const quitarSeleccionado = (codigo) => {
  setSeleccionados(seleccionados().filter((item) => item.codigo !== codigo));
};

const cargarDescuentos = async () => {
  try {
    const respuesta = await fetch('/admin/descuentos.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    // El legacy ofrece todos los descuentos (también inactivos) para aplicar por lote.
    setDescuentos(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los descuentos');
  }
};
cargarDescuentos();

const buscar = async () => {
  const texto = busqueda().trim();

  setBuscando(true);
  try {
    // Igual que el legacy: búsqueda vacía lista el catálogo completo.
    const respuesta = await fetch(
      `/inventario/productos.json?page=1&limit=20&search=${encodeURIComponent(texto)}&estado=1`,
      { headers: { Accept: 'application/json' } }
    );
    const datos = await respuesta.json();
    setResultados(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron buscar productos');
  } finally {
    setBuscando(false);
  }
};

const alEscribirBusqueda = (evento) => {
  setBusqueda(evento.target.value);
};

const aplicar = async () => {
  if (!puedeAplicar) return;

  if (!descuentoId()) {
    setErrorAplicar('Selecciona un descuento');
    return;
  }
  if (codigos().length === 0) {
    setErrorAplicar('Selecciona al menos un producto');
    return;
  }
  if (!window.confirm(`¿Aplicar el descuento a ${codigos().length} producto(s)?`)) return;

  setAplicando(true);
  setErrorAplicar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('codigos', codigos().join(','));
    cuerpo.append('iddescuento', descuentoId());

    const respuesta = await fetch('/admin/descuentos/aplicarDescuentoEnLote', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso(`Descuento aplicado a ${codigos().length} producto(s)`);
      setSeleccionados([]);
      setResultados(resultados().map((producto) => ({
        ...producto,
        iddescuento: Number(descuentoId()),
      })));
    } else {
      setErrorAplicar((datos && datos.msg) || 'No se pudo aplicar el descuento');
    }
  } catch (error) {
    setErrorAplicar('Error de conexión al aplicar');
  } finally {
    setAplicando(false);
  }
};

const columnas = [
  {
    key: 'seleccionar',
    label: '',
    width: '40px',
    sortable: false,
    render: (producto) =>
      html`<input
        type="checkbox"
        checked=${estaSeleccionado(producto.codigo)}
        @click=${(evento) => { evento.stopPropagation(); alternarProducto(producto); }}
      />`,
  },
  { key: 'codigo', label: 'Código', align: 'center' },
  { key: 'descripcion', label: 'Descripción' },
  {
    key: 'precio_venta',
    label: 'Precio',
    align: 'right',
    type: 'number',
    render: (producto) => `₡ ${Number(producto.precio_venta || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
  },
  {
    key: 'iddescuento',
    label: 'Descuento actual',
    align: 'center',
    render: (producto) => (Number(producto.iddescuento) > 0 ? `#${producto.iddescuento}` : '—'),
  },
];

const alClicFila = (evento) => {
  const fila = evento.detail && evento.detail.fila;
  if (fila) alternarProducto(fila);
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Descuentos por lote</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargarDescuentos} class="btn btn-outline-secondary btn-sm">Actualizar descuentos</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-ayuda">
    <p>Busca productos, selecciona los que quieras y aplica el descuento de una sola vez.</p>
  </div>

  <div style="margin-bottom: 14px" class="app-campos">
    <label class="app-campo">
      <span>Descuento a aplicar</span>
      <select .value=${descuentoId()} @change=${(evento) => setDescuentoId(evento.target.value)} class="form-control">
        <option value="">Seleccione un descuento…</option>
        ${__repeat(descuentos(), (descuento, __indice) => descuento.iddescuento, (descuento, __indice) => __html`
          <option .value=${String(descuento.iddescuento)}>${descuento.descripcion} (${descuento.descuento}%)</option>
        `)}
      </select>
    </label>

    <label class="app-campo">
      <span>Buscar productos</span>
      <div class="app-busqueda">
        <input placeholder="Descripción, marca, estilo o código" .value=${busqueda()} @input=${alEscribirBusqueda} class="form-control" />
        <button type="button" @click=${buscar} ?disabled=${buscando()} class="btn btn-primary btn-sm">
          ${buscando() ? 'Buscando…' : 'Buscar'}
        </button>
      </div>
    </label>
  </div>

  ${__when(seleccionados().length > 0, () => __html`
    <div class="app-seleccion">
      <strong>Seleccionados (${seleccionados().length}):</strong>
      ${__repeat(seleccionados(), (producto, __indice) => producto.codigo, (producto, __indice) => __html`
        <button type="button" @click=${() => quitarSeleccionado(producto.codigo)} class="app-chip">
          ${producto.codigo} ×
        </button>
      `)}
    </div>
  `)}

  <lumi-table .columns=${columnas} .rows=${resultados()} row-key="codigo" .loading=${buscando()} empty="Busca productos para seleccionarlos" sortable @fila=${alClicFila}></lumi-table>

  ${__when(errorAplicar(), () => __html`
    <div style="margin-top: 12px" class="app-error">${errorAplicar()}</div>
  `)}

  <div style="justify-content: flex-start; padding-left: 0" class="app-modal-pie">
    ${__when(puedeAplicar, () => __html`
      <button type="button" @click=${aplicar} ?disabled=${aplicando()} class="btn btn-primary btn-sm">
        ${aplicando() ? 'Aplicando…' : `Aplicar descuento a ${seleccionados().length} producto(s)`}
      </button>
    `)}
  </div>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
