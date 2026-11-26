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
const [procesando, setProcesando] = signal(null);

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
  `₡${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const indicador = (valor, titulo) =>
  html`<div class="${Number(valor) === 1 ? 'habilitado' : 'inhabilitado'}" title=${titulo}></div>`;

const cerrarDetalle = () => setDetalle(null);

/** Mismo flujo que el legacy: consultar productos de la factura y abrir el modal. */
const abrirProductos = async (factura) => {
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

/** Mismo flujo que el legacy para facturas de envío ya pagadas. */
const cambiarEstado = async (factura) => {
  setProcesando(factura.consecutivo);
  try {
    const cuerpo = new FormData();
    cuerpo.append('id', factura.consecutivo);

    const respuesta = await fetch('/facturacion/pendientes/changeStateFac', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.error === '00000') {
      await cargar();
      mostrarAviso(`Se actualizó el estado de la factura pendiente #${factura.consecutivo}`);
    } else {
      mostrarAviso('No se pudo actualizar el estado de la factura');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al actualizar la factura');
  } finally {
    setProcesando(null);
  }
};

const botonesAccion = (fila) => {
  const tipo = Number(fila.tipo);
  const cancelado = Number(fila.cancelado) === 1;
  const ocupado = procesando() === fila.consecutivo;

  return html`<div class="btn-group Editbuttons" role="group">
    ${tipo === 2 && !cancelado
      ? html`<button type="button" class="btn btn-primary btn-sm" title="Ver productos" data-accion="productos" data-id=${fila.consecutivo} disabled=${ocupado}>₡</button>`
      : null}
    <button type="button" class="btn btn-success btn-sm" title="Ver productos" data-accion="productos" data-id=${fila.consecutivo} disabled=${ocupado}>Ver</button>
    ${tipo === 2 && cancelado
      ? html`<button type="button" class="btn btn-info btn-sm" title="Actualizar estado" data-accion="estado" data-id=${fila.consecutivo} disabled=${ocupado}>✓</button>`
      : null}
  </div>`;
};

const columnas = [
  { key: 'consecutivo', label: '# factura', align: 'center', width: '110px', type: 'number' },
  { key: 'nombre', label: 'Cliente' },
  { key: 'tipo', label: 'Tipo', align: 'center', render: (fila) => TIPOS[Number(fila.tipo) - 1] || fila.tipo },
  { key: 'fecha', label: 'Fecha', align: 'center' },
  {
    key: 'cancelado',
    label: 'Pago (Envío)',
    align: 'center',
    render: (fila) => indicador(fila.cancelado, Number(fila.cancelado) === 1 ? 'Pago cancelado antes del envío' : 'Pago pendiente'),
  },
  { key: 'total', label: 'Total', align: 'center', type: 'number', render: (fila) => formatoMoneda(fila.total) },
  {
    key: 'fac_estado',
    label: 'Estado',
    align: 'center',
    render: (fila) => indicador(fila.fac_estado, Number(fila.fac_estado) === 1 ? 'Habilitado' : 'Inhabilitado'),
  },
  {
    key: 'acciones',
    label: 'Acción',
    width: '150px',
    sortable: false,
    render: botonesAccion,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const factura = items().find((fila) => String(fila.consecutivo) === String(boton.dataset.id));
  if (!factura) return;

  if (boton.dataset.accion === 'estado') cambiarEstado(factura);
  else abrirProductos(factura);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Facturas Pendientes</h1>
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
    <div role="dialog" aria-modal="true" aria-label="Productos de la factura pendiente" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Productos de la factura #${detalle().factura.consecutivo}</h2>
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
                  <th>#ID</th>
                  <th class="text-center">Cantidad</th>
                  <th>Descripción</th>
                  <th class="text-center">IVA</th>
                  <th class="text-center">Talla</th>
                  <th class="text-center">Precio</th>
                  <th class="text-center">Descuento</th>
                  <th class="text-center">Total</th>
                </tr>
              </thead>
              <tbody>
                ${__repeat(detalle().productos, (producto, __indice) => producto.idproducto + '-' + producto.codigo, (producto, __indice) => __html`
                  <tr>
                    <td>${producto.idproducto}</td>
                    <td class="text-center">${producto.cantidad}</td>
                    <td>${producto.descripcion}</td>
                    <td class="text-center">${indicador(producto.iva, 'Verde: tiene IVA | Gris: no tiene')}</td>
                    <td class="text-center">${producto.talla}</td>
                    <td class="text-center">${formatoMoneda(producto.precio)}</td>
                    <td class="text-center">${indicador(producto.descuento, 'Verde: tiene descuento | Gris: no tiene')}</td>
                    <td class="text-center">${formatoMoneda(producto.total)}</td>
                  </tr>
                `)}
              </tbody>
            </table>
          </div>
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
