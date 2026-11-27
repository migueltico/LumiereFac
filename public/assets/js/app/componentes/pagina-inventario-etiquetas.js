/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-inventario-etiquetas.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-inventario-etiquetas", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const CLAVE_COLA = 'lumi:etiquetas';

const cargarCola = () => {
  try {
    const guardada = JSON.parse(localStorage.getItem(CLAVE_COLA) || '[]');
    return Array.isArray(guardada) ? guardada : [];
  } catch (error) {
    return [];
  }
};

const [cola, setCola] = signal(cargarCola());
const [busqueda, setBusqueda] = signal('');
const [resultados, setResultados] = signal([]);
const [buscando, setBuscando] = signal(false);
const [generando, setGenerando] = signal(false);
const [aviso, setAviso] = signal('');

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const guardarCola = (siguiente) => {
  setCola(siguiente);
  localStorage.setItem(CLAVE_COLA, JSON.stringify(siguiente));
};

const inCola = (codigo) => cola().some((item) => String(item.codigo) === String(codigo));

const buscar = async () => {
  const texto = busqueda().trim();
  if (!texto) {
    mostrarAviso('Escribe algo para buscar productos');
    return;
  }

  setBuscando(true);
  try {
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

const agregar = (producto) => {
  if (inCola(producto.codigo)) {
    mostrarAviso('Ese producto ya está en la cola');
    return;
  }

  guardarCola([
    ...cola(),
    {
      codigo: String(producto.codigo || ''),
      producto: String(producto.descripcion || ''),
      precio: Number(producto.precio_venta || 0),
      estilo: String(producto.estilo || ''),
      talla: String(producto.talla || ''),
      cantidad: 1,
    },
  ]);
};

const quitar = (codigo) => guardarCola(cola().filter((item) => String(item.codigo) !== String(codigo)));

const cambiarCantidad = (codigo, valor) => {
  const cantidad = Math.max(1, Math.trunc(Number(valor) || 1));
  guardarCola(cola().map((item) => (String(item.codigo) === String(codigo) ? { ...item, cantidad } : item)));
};

const nuevaCola = () => {
  guardarCola([]);
  mostrarAviso('Cola de impresión vacía');
};

/** Igual que el legacy: cargar los productos que se marcaron desde la lista de productos. */
const cargarProductosSeleccionados = () => {
  const cola = cargarCola();
  setCola(cola);
  mostrarAviso(cola.length === 0 ? 'No hay productos seleccionados' : `${cola.length} producto(s) cargados a la cola`);
};

const generarPdf = async () => {
  if (cola().length === 0) {
    mostrarAviso('La cola está vacía');
    return;
  }

  setGenerando(true);
  try {
    const respuesta = await fetch('/reportes/etiquetasPDF', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(cola()),
    });

    const tipo = respuesta.headers.get('content-type') || '';
    if (!respuesta.ok || !tipo.includes('pdf')) {
      mostrarAviso('No se pudo generar el PDF de etiquetas');
      return;
    }

    const blob = await respuesta.blob();
    const url = URL.createObjectURL(blob);
    window.open(url, '_blank');
    setTimeout(() => URL.revokeObjectURL(url), 60000);
    mostrarAviso('PDF de etiquetas generado');
  } catch (error) {
    mostrarAviso('Error de conexión al generar el PDF');
  } finally {
    setGenerando(false);
  }
};

const columnasResultados = [
  { key: 'codigo', label: 'Código', align: 'center' },
  { key: 'descripcion', label: 'Producto' },
  { key: 'estilo', label: 'Estilo' },
  { key: 'talla', label: 'Talla', align: 'center' },
  {
    key: 'precio_venta',
    label: 'Precio',
    align: 'right',
    render: (fila) => `₡ ${Number(fila.precio_venta || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`,
  },
  {
    key: 'accion',
    label: 'Acción',
    width: '110px',
    sortable: false,
    render: (fila) =>
      inCola(fila.codigo)
        ? html`<span class="app-chip">En cola</span>`
        : html`<button type="button" class="btn btn-primary btn-sm" data-accion="agregar" data-codigo=${fila.codigo}>Agregar</button>`,
  },
];

const alClicResultado = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion="agregar"]') : null;
  if (!boton) return;

  const producto = resultados().find((fila) => String(fila.codigo) === String(boton.dataset.codigo));
  if (producto) agregar(producto);
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Impresión de etiquetas</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${nuevaCola} class="btn btn-outline-secondary btn-sm">Nueva cola</button>
      <button type="button" @click=${cargarProductosSeleccionados} class="btn btn-info btn-sm">Cargar productos seleccionados</button>
      <button type="button" @click=${generarPdf} ?disabled=${generando()} class="btn btn-primary btn-sm">
        ${generando() ? 'Generando…' : 'Generar PDF'}
      </button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div style="margin-bottom: 14px" class="app-busqueda">
    <input placeholder="Buscar producto por descripción, marca, estilo o código" .value=${busqueda()} @input=${(evento) => setBusqueda(evento.target.value)} class="form-control" />
    <button type="button" @click=${buscar} ?disabled=${buscando()} class="btn btn-primary btn-sm">
      ${buscando() ? 'Buscando…' : 'Buscar'}
    </button>
  </div>

  <section @click=${alClicResultado} class="app-subseccion">
    <header class="app-subcabecera"><h2>Resultados</h2></header>
    <lumi-table .columns=${columnasResultados} .rows=${resultados()} row-key="codigo" .loading=${buscando()} empty="Busca productos para agregarlos a la cola" sortable></lumi-table>
  </section>

  <section class="app-subseccion">
    <header class="app-subcabecera">
      <h2>Cola de impresión (${cola().length} producto(s))</h2>
    </header>

    ${__when(cola().length === 0, () => __html`
      <p class="app-nota">La cola está vacía.</p>
    `, () => __html`
      <div class="app-tabla-scroll">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th>Estilo</th>
              <th>Talla</th>
              <th class="text-right">Precio</th>
              <th class="text-center">Cantidad</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            ${__repeat(cola(), (item, __indice) => item.codigo, (item, __indice) => __html`
              <tr>
                <td>${item.codigo}</td>
                <td>${item.producto}</td>
                <td>${item.estilo}</td>
                <td>${item.talla}</td>
                <td class="text-right">₡ ${Number(item.precio || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}</td>
                <td class="text-center">
                  <input type="number" min="1" .value=${String(item.cantidad)} @change=${(evento) => cambiarCantidad(item.codigo, evento.target.value)} class="form-control app-input-cantidad" />
                </td>
                <td class="text-center">
                  <button type="button" @click=${() => quitar(item.codigo)} class="btn btn-outline-danger btn-sm">Quitar</button>
                </td>
              </tr>
            `)}
          </tbody>
        </table>
      </div>
    `)}
  </section>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
