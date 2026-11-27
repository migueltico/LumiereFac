/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-historial.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-facturacion-historial", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const TIPOS = ['Local', 'Envío', 'Apartado'];

const fechaLocal = () => {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');
  const dia = String(ahora.getDate()).padStart(2, '0');
  return `${ahora.getFullYear()}-${mes}-${dia}`;
};

const [inicio, setInicio] = signal(fechaLocal());
const [fin, setFin] = signal(fechaLocal());
const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [detalle, setDetalle] = signal(null);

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
    const respuesta = await fetch(
      `/facturacion/historial.json?start=${encodeURIComponent(inicio())}&end=${encodeURIComponent(fin())}`,
      { headers: { Accept: 'application/json' } }
    );
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudo cargar el historial');
  } finally {
    setCargando(false);
  }
};
cargar();

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const totales = () => {
  const lista = items();
  return {
    facturas: lista.length,
    total: lista.reduce((suma, fila) => suma + (Number(fila.total) || 0), 0),
  };
};

const cerrarDetalle = () => setDetalle(null);

const abrirDetalle = (factura) => setDetalle(factura);

const totalDetalle = () =>
  (detalle()?.details || []).reduce((suma, producto) => suma + (Number(producto.total) || 0), 0);

const columnas = [
  { key: 'consecutivo', label: '# Factura', align: 'center', width: '100px', type: 'number' },
  { key: 'fechaFormat', label: 'Fecha', align: 'center' },
  { key: 'cliente', label: 'Cliente' },
  { key: 'tipo', label: 'Tipo', align: 'center', render: (fila) => TIPOS[Number(fila.tipo) - 1] || fila.tipo },
  { key: 'total', label: 'Total', align: 'right', type: 'number', render: (fila) => formatoMoneda(fila.total) },
  {
    key: 'estado',
    label: 'Estado',
    align: 'center',
    render: (fila) => (Number(fila.estado) === 0 ? 'Pendiente' : 'Pagada'),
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
    <h1>Historial de facturas</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-filtros-fecha">
    <label class="app-campo">
      <span>Desde</span>
      <input type="date" .value=${inicio()} @change=${(evento) => setInicio(evento.target.value)} class="form-control" />
    </label>
    <label class="app-campo">
      <span>Hasta</span>
      <input type="date" .value=${fin()} @change=${(evento) => setFin(evento.target.value)} class="form-control" />
    </label>
    <div class="app-resumen-inline">
      <span>${totales().facturas} facturas</span>
      <strong>${formatoMoneda(totales().total)}</strong>
    </div>
  </div>

  <lumi-table .columns=${columnas} .rows=${items()} row-key="consecutivo" .loading=${cargando()} empty="No hay facturas en el rango seleccionado" sortable></lumi-table>
</section>

${__when(detalle(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrarDetalle(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Detalle de factura" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Factura #${detalle().consecutivo} · ${detalle().cliente || 'Cliente genérico'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarDetalle} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-detalle-totales">
          <div><span>Total</span><strong>${formatoMoneda(detalle().total)}</strong></div>
          <div><span>Impuesto</span><strong>${formatoMoneda(detalle().impuesto)}</strong></div>
          <div><span>Descuento</span><strong>${formatoMoneda(detalle().descuento)}</strong></div>
          <div><span>Envío</span><strong>${formatoMoneda(detalle().monto_envio)}</strong></div>
          <div><span>Caja ID</span><strong>${detalle().idcaja || '—'}</strong></div>
          <div><span>Saldo</span><strong>${formatoMoneda(detalle().saldo)}</strong></div>
          <div><span>Monto Efectivo</span><strong>${formatoMoneda(detalle().monto_efectivo)}</strong></div>
          <div><span>Monto Tarjeta</span><strong>${formatoMoneda(detalle().monto_tarjeta)}</strong></div>
          <div><span>Monto Transferencia</span><strong>${formatoMoneda(detalle().monto_transferencia)}</strong></div>
          <div><span>Tarjetas</span><strong>${detalle().numero_tarjeta || '—'}</strong></div>
          <div><span>Transferencia</span><strong>${detalle().banco_transferencia ? `${detalle().banco_transferencia} | ${detalle().referencia_transferencia || ''}` : '—'}</strong></div>
        </div>

        ${__when(detalle().details && detalle().details.length > 0, () => __html`
          <div class="app-tabla-scroll">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Descripción</th>
                  <th>Marca</th>
                  <th>Estilo</th>
                  <th>Talla</th>
                  <th class="text-right">Precio</th>
                  <th class="text-center">Cantidad</th>
                  <th class="text-center">Desc.</th>
                  <th class="text-center">IVA</th>
                  <th class="text-right">Total</th>
                </tr>
              </thead>
              <tbody>
                ${__repeat(detalle().details, (producto, __indice) => producto.idproducto + '-' + producto.codigo, (producto, __indice) => __html`
                  <tr>
                    <td>${producto.codigo}</td>
                    <td>${producto.descripcion}</td>
                    <td>${producto.marca || '—'}</td>
                    <td>${producto.estilo || '—'}</td>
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
        `, () => __html`
          <p class="app-nota">Esta factura no tiene productos registrados.</p>
        `)}

        ${__when(detalle().recibos && detalle().recibos.length > 0, () => __html`
          <h3 class="app-subtitulo-detalle">Abonos</h3>
          <ul class="app-lista-abonos">
            ${__repeat(detalle().recibos, (recibo, __indice) => recibo.idrecibo, (recibo, __indice) => __html`
              <li>${recibo.fechaFormat} · ${formatoMoneda(recibo.abono)}</li>
            `)}
          </ul>
        `)}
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
