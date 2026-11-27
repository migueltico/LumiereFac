/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-apartados.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import { imprimirHtml } from '/js/app/impresion.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-facturacion-apartados", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [detalle, setDetalle] = signal(null);
const [modalAbono, setModalAbono] = signal(null);
const [metodo, setMetodo] = signal('efectivo');
const [monto, setMonto] = signal('');
const [tarjeta, setTarjeta] = signal('');
const [banco, setBanco] = signal('');
const [referencia, setReferencia] = signal('');
const [guardando, setGuardando] = signal(false);
const [errorAbono, setErrorAbono] = signal('');
const [reciboAbono, setReciboAbono] = signal('');
const [totalAbono, setTotalAbono] = signal(0);
const sesion = window.__LUMI_SESION__ || {};

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const dinero = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const cargar = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/facturacion/apartados.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los apartados');
  } finally {
    setCargando(false);
  }
};
cargar();

const abonado = (factura) => Number(factura.fullAbono || 0);
const saldo = (factura) => Math.max(0, Number(factura.total || 0) - abonado(factura));

const abrirDetalle = (factura) => setDetalle(factura);
const cerrarDetalle = () => setDetalle(null);

const abrirAbono = (factura) => {
  setModalAbono(factura);
  setMetodo('efectivo');
  setMonto(String(saldo(factura).toFixed(2)));
  setTarjeta('');
  setBanco('');
  setReferencia('');
  setErrorAbono('');
};

const cerrarAbono = () => {
  if (guardando()) return;
  setModalAbono(null);
};

const enviarAbono = async () => {
  const factura = modalAbono();
  if (!factura) return;

  const valor = Number(monto() || 0);
  if (valor <= 0) {
    setErrorAbono('El monto debe ser mayor a cero');
    return;
  }
  if (valor > saldo(factura)) {
    setErrorAbono('El abono no puede superar el saldo pendiente');
    return;
  }
  if (metodo() === 'tarjeta' && !tarjeta().trim()) {
    setErrorAbono('Escribe el número de tarjeta');
    return;
  }
  if (metodo() === 'transferencia' && (!banco().trim() || !referencia().trim())) {
    setErrorAbono('Completa banco y referencia');
    return;
  }

  setGuardando(true);
  setErrorAbono('');
  try {
    const cuerpo = new FormData();
    cuerpo.append('idfactura', factura.consecutivo);
    cuerpo.append('efectivoMontoAbono', metodo() === 'efectivo' ? String(valor) : '0');
    cuerpo.append('tarjetaMontoAbono', metodo() === 'tarjeta' ? String(valor) : '0');
    cuerpo.append('bancoMontoAbono', metodo() === 'transferencia' ? String(valor) : '0');
    cuerpo.append('tarjetaAbono', tarjeta() || '0');
    cuerpo.append('banco', banco());
    cuerpo.append('referenciaAbono', referencia());
    cuerpo.append('cards', '');
    cuerpo.append('totalCards', '0');
    cuerpo.append('cliente', factura.cliente || 'Genérico');
    cuerpo.append('vendedor', sesion.nombre || '');

    const respuesta = await fetch('/facturacion/apartados/setAbono', { method: 'POST', body: cuerpo });
    const html = await respuesta.text();

    if (html && html.length > 100 && !html.includes('Fatal error')) {
      setModalAbono(null);
      setTotalAbono(valor);
      setReciboAbono(html);
      mostrarAviso(`Abono de ${dinero(valor)} registrado`);
      cargar();
    } else {
      setErrorAbono('No se pudo registrar el abono');
    }
  } catch (error) {
    setErrorAbono('Error de conexión al abonar');
  } finally {
    setGuardando(false);
  }
};

const columnas = [
  { key: 'consecutivo', label: '# Apartado', align: 'center', width: '110px', type: 'number' },
  { key: 'cliente', label: 'Cliente' },
  { key: 'fechaFormat', label: 'Fecha', align: 'center' },
  { key: 'fecha_final', label: 'Vence', align: 'center' },
  { key: 'total', label: 'Total', align: 'right', type: 'number', render: (fila) => dinero(fila.total) },
  { key: 'fullAbono', label: 'Abonado', align: 'right', type: 'number', render: (fila) => dinero(abonado(fila)) },
  { key: 'saldo', label: 'Saldo', align: 'right', type: 'number', render: (fila) => dinero(saldo(fila)) },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '210px',
    sortable: false,
    render: (fila) => html`<div style="display:flex;gap:6px">
      <button type="button" class="btn btn-success btn-sm" data-accion="detalle" data-id=${fila.consecutivo}>Ver</button>
      <button type="button" class="btn btn-primary btn-sm" data-accion="abonar" data-id=${fila.consecutivo}>Abonar</button>
    </div>`,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const factura = items().find((fila) => String(fila.consecutivo) === String(boton.dataset.id));
  if (!factura) return;

  if (boton.dataset.accion === 'abonar') abrirAbono(factura);
  else abrirDetalle(factura);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Apartados</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
      <a href="/app/facturacion/facturar" class="btn btn-primary btn-sm">Nuevo apartado</a>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <lumi-table .columns=${columnas} .rows=${items()} row-key="consecutivo" .loading=${cargando()} empty="No hay apartados vigentes" sortable></lumi-table>
</section>

${__when(detalle(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrarDetalle(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Detalle del apartado" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Apartado #${detalle().consecutivo} · ${detalle().cliente || 'Cliente genérico'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarDetalle} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-detalle-totales">
          <div><span>Total</span><strong>${dinero(detalle().total)}</strong></div>
          <div><span>Abonado</span><strong>${dinero(abonado(detalle()))}</strong></div>
          <div><span>Saldo</span><strong>${dinero(saldo(detalle()))}</strong></div>
          <div><span>Vence</span><strong>${detalle().fecha_final}</strong></div>
          <div><span>Caja ID</span><strong>${detalle().idcaja || '—'}</strong></div>
          <div><span>Monto Efectivo</span><strong>${dinero(detalle().monto_efectivo)}</strong></div>
          <div><span>Monto Tarjeta</span><strong>${dinero(detalle().monto_tarjeta)}</strong></div>
          <div><span>Monto Transferencia</span><strong>${dinero(detalle().monto_transferencia)}</strong></div>
        </div>

        ${__when(detalle().details && detalle().details.length > 0, () => __html`
          <div class="app-tabla-scroll">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Producto</th>
                  <th>Marca</th>
                  <th>Estilo</th>
                  <th class="text-right">Precio</th>
                  <th class="text-center">Cantidad</th>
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
                    <td class="text-right">${dinero(producto.precio)}</td>
                    <td class="text-center">${producto.cantidad}</td>
                    <td class="text-right">${dinero(producto.total)}</td>
                  </tr>
                `)}
              </tbody>
            </table>
          </div>
        `)}

        ${__when(detalle().recibos && detalle().recibos.length > 0, () => __html`
          <h3 class="app-subtitulo-detalle">Abonos registrados</h3>
          <ul class="app-lista-abonos">
            ${__repeat(detalle().recibos, (recibo, __indice) => recibo.idrecibo, (recibo, __indice) => __html`
              <li>
                ${recibo.fechaFormat} · ${dinero(recibo.abono)}
                <small class="app-nota">
                  Efectivo: ${dinero(recibo.monto_efectivo)} · Tarjeta: ${dinero(recibo.monto_tarjeta)} ·
                  Transferencia: ${dinero(recibo.monto_transferencia)}${recibo.numero_tarjeta ? ` · Tarjeta #${recibo.numero_tarjeta}` : ''}
                </small>
              </li>
            `)}
          </ul>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrarDetalle} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalAbono(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrarAbono(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Abonar apartado" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Abonar apartado #${modalAbono().consecutivo}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarAbono} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-detalle-totales">
          <div><span>Total</span><strong>${dinero(modalAbono().total)}</strong></div>
          <div><span>Saldo pendiente</span><strong>${dinero(saldo(modalAbono()))}</strong></div>
        </div>

        <div class="app-pos-metodos">
          <label class=${[(metodo() === 'efectivo') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
            <input type="radio" name="metodoAbono" ?checked=${metodo() === 'efectivo'} @change=${() => setMetodo('efectivo')} /> Efectivo
          </label>
          <label class=${[(metodo() === 'tarjeta') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
            <input type="radio" name="metodoAbono" ?checked=${metodo() === 'tarjeta'} @change=${() => setMetodo('tarjeta')} /> Tarjeta
          </label>
          <label class=${[(metodo() === 'transferencia') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
            <input type="radio" name="metodoAbono" ?checked=${metodo() === 'transferencia'} @change=${() => setMetodo('transferencia')} /> Transferencia
          </label>
        </div>

        <label style="margin-top: 10px" class="app-campo ancho">
          <span>Monto del abono</span>
          <input type="number" step="0.01" .value=${monto()} @input=${(evento) => setMonto(evento.target.value)} class="form-control" />
        </label>

        ${__when(metodo() === 'tarjeta', () => __html`
          <label class="app-campo ancho">
            <span>Número de tarjeta</span>
            <input .value=${tarjeta()} @input=${(evento) => setTarjeta(evento.target.value)} class="form-control" />
          </label>
        `)}

        ${__when(metodo() === 'transferencia', () => __html`
          <label class="app-campo ancho">
            <span>Banco</span>
            <input .value=${banco()} @input=${(evento) => setBanco(evento.target.value)} class="form-control" />
          </label>
          <label class="app-campo ancho">
            <span>Referencia</span>
            <input .value=${referencia()} @input=${(evento) => setReferencia(evento.target.value)} class="form-control" />
          </label>
        `)}

        ${__when(errorAbono(), () => __html`
          <div style="margin-top: 10px" class="app-error">${errorAbono()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrarAbono} ?disabled=${guardando()} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${enviarAbono} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Abonando…' : 'Registrar abono'}
        </button>
      </footer>
    </div>
  </div>
`)}

${__when(reciboAbono(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Comprobante de abono" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Abono registrado · ₡ ${dinero(totalAbono())}</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setReciboAbono('')} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <iframe title="Comprobante de abono" .srcdoc=${reciboAbono()} class="app-recibo-iframe"></iframe>
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setReciboAbono('')} class="btn btn-secondary btn-sm">Cerrar</button>
        <button type="button" @click=${() => imprimirHtml(reciboAbono())} class="btn btn-primary btn-sm">Imprimir comprobante</button>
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
