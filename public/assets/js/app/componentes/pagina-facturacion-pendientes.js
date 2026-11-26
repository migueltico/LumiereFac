/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-pendientes.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-facturacion-pendientes", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const TIPOS = ['Local', 'Envío', 'Apartado'];

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [detalle, setDetalle] = signal(null);
const [detalleCargando, setDetalleCargando] = signal(false);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

const cargar = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/facturacion/pendientes.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar las facturas pendientes');
  } finally {
    setCargando(false);
  }
};
cargar();

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const cerrarDetalle = () => setDetalle(null);

const abrirDetalle = async (factura) => {
  setDetalle({ factura, productos: [] });
  setDetalleCargando(true);

  try {
    const respuesta = await fetch(`/facturacion/pendientes/productos.json?id=${encodeURIComponent(factura.consecutivo)}`, {
      headers: { Accept: 'application/json' },
    });
    const datos = await respuesta.json();
    setDetalle({ factura, productos: Array.isArray(datos.items) ? datos.items : [] });
  } catch (error) {
    mostrarAviso('No se pudieron cargar los productos de la factura');
  } finally {
    setDetalleCargando(false);
  }
};

const totalDetalle = () =>
  (detalle()?.productos || []).reduce((total, producto) => total + (Number(producto.total) || 0), 0);

const columnas = [
  { key: 'consecutivo', label: '# Factura', align: 'center', width: '100px', type: 'number' },
  { key: 'nombre', label: 'Cliente' },
  { key: 'tipo', label: 'Tipo', align: 'center', render: (fila) => TIPOS[Number(fila.tipo) - 1] || fila.tipo },
  { key: 'fecha', label: 'Fecha', align: 'center' },
  { key: 'cancelado', label: 'Pago (envío)', align: 'center', render: (fila) => (Number(fila.cancelado) === 1 ? 'Sí' : 'No') },
  { key: 'total', label: 'Total', align: 'right', type: 'number', render: (fila) => formatoMoneda(fila.total) },
  {
    key: 'fac_estado',
    label: 'Estado',
    align: 'center',
    render: (fila) => (Number(fila.fac_estado) === 0 ? 'Pendiente' : 'Pagada'),
  },
  {
    key: 'acciones',
    label: 'Acción',
    width: '100px',
    sortable: false,
    render: (fila) =>
      html`<button type="button" class="btn btn-success btn-sm" data-accion="detalle" data-id=${fila.consecutivo}>Ver</button>`,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const factura = items().find((fila) => String(fila.consecutivo) === String(boton.dataset.id));
  if (factura) abrirDetalle(factura);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Facturas pendientes</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <lumi-table .columns=${columnas} .rows=${items()} row-key="consecutivo" .loading=${cargando()} empty="No hay facturas pendientes" sortable></lumi-table>
</section>

${__when(detalle(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrarDetalle(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Detalle de factura" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Factura #${detalle().factura.consecutivo} · ${detalle().factura.nombre}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarDetalle} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        ${__when(detalleCargando(), () => __html`
          <p class="app-nota">Cargando productos…</p>
        `, __when(detalle().productos.length === 0, () => __html`
          <p class="app-nota">Esta factura no tiene productos registrados.</p>
        `, () => __html`
          <div class="app-tabla-scroll">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Descripción</th>
                  <th>Talla</th>
                  <th class="text-right">Precio</th>
                  <th class="text-center">Cantidad</th>
                  <th class="text-center">Desc.</th>
                  <th class="text-center">IVA</th>
                  <th class="text-right">Total</th>
                </tr>
              </thead>
              <tbody>
                ${__repeat(detalle().productos, (producto, __indice) => producto.idproducto + '-' + producto.codigo, (producto, __indice) => __html`
                  <tr>
                    <td>${producto.codigo}</td>
                    <td>${producto.descripcion}</td>
                    <td>${producto.talla}</td>
                    <td class="text-right">${formatoMoneda(producto.precio)}</td>
                    <td class="text-center">${producto.cantidad}</td>
                    <td class="text-center">${producto.descuento}%</td>
                    <td class="text-center">${producto.iva}%</td>
                    <td class="text-right">${formatoMoneda(producto.total)}</td>
                  </tr>
                `)}
              </tbody>
            </table>
          </div>
          <p class="app-total-detalle">Total productos: <strong>${formatoMoneda(totalDetalle())}</strong></p>
        `))}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrarDetalle} class="btn btn-secondary btn-sm">Cerrar</button>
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
