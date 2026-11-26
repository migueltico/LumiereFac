/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-pos.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("pagina-facturacion-pos", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const [cargando, setCargando] = signal(true);
const [caja, setCaja] = signal(null);
const [usuario, setUsuario] = signal({ id: 0, nombre: '' });
const [busquedaProducto, setBusquedaProducto] = signal('');
const [resultadosProducto, setResultadosProducto] = signal([]);
const [buscandoProducto, setBuscandoProducto] = signal(false);
const [carrito, setCarrito] = signal([]);
const [busquedaCliente, setBusquedaCliente] = signal('');
const [resultadosCliente, setResultadosCliente] = signal([]);
const [cliente, setCliente] = signal({ id: 24, nombre: 'Genérico' });
const [tipoVenta, setTipoVenta] = signal('1');
const [metodo, setMetodo] = signal('efectivo');
const [montoEnvio, setMontoEnvio] = signal('0');
const [pagoAhora, setPagoAhora] = signal(true);
const [montoAbono, setMontoAbono] = signal('');
const [montoRecibido, setMontoRecibido] = signal('');
const [tarjeta, setTarjeta] = signal('');
const [banco, setBanco] = signal('');
const [referencia, setReferencia] = signal('');
const [aviso, setAviso] = signal('');
const [guardando, setGuardando] = signal(false);
const [recibo, setRecibo] = signal('');
const [totalFactura, setTotalFactura] = signal(0);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 5000);
};
onCleanup(() => clearTimeout(temporizador));

const cargarEstado = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/facturacion/pos/estado.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setCaja(datos.caja || null);
    setUsuario(datos.usuario || { id: 0, nombre: '' });
  } catch (error) {
    mostrarAviso('No se pudo preparar el punto de venta');
  } finally {
    setCargando(false);
  }
};
cargarEstado();

const dinero = (valor) =>
  Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const buscarProducto = async () => {
  const texto = busquedaProducto().trim();
  if (!texto) {
    mostrarAviso('Escribe un código o descripción para buscar');
    return;
  }

  setBuscandoProducto(true);
  try {
    const respuesta = await fetch(
      `/inventario/productos.json?page=1&limit=12&estado=1&search=${encodeURIComponent(texto)}`,
      { headers: { Accept: 'application/json' } }
    );
    const datos = await respuesta.json();
    setResultadosProducto(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron buscar productos');
  } finally {
    setBuscandoProducto(false);
  }
};

const agregarProducto = (producto) => {
  const existente = carrito().find((linea) => String(linea.id) === String(producto.idproducto));

  if (existente) {
    cambiarCantidad(existente.id, existente.cantidad + 1);
  } else {
    setCarrito([
      ...carrito(),
      {
        id: producto.idproducto,
        codigo: producto.codigo,
        descripcion: producto.descripcion,
        talla: producto.talla,
        precio: Number(producto.precio_venta || 0),
        iva: Number(producto.iva || 0),
        cantidad: 1,
      },
    ]);
  }

  setBusquedaProducto('');
  setResultadosProducto([]);
};

const cambiarCantidad = (id, valor) => {
  const cantidad = Math.max(1, Math.trunc(Number(valor) || 1));
  setCarrito(carrito().map((linea) => (String(linea.id) === String(id) ? { ...linea, cantidad } : linea)));
};

const quitarLinea = (id) => setCarrito(carrito().filter((linea) => String(linea.id) !== String(id)));

const subtotalLinea = (linea) => Number(linea.precio) * Number(linea.cantidad);

const subtotal = () => carrito().reduce((suma, linea) => suma + subtotalLinea(linea), 0);

const ivaTotal = () =>
  carrito().reduce((suma, linea) => {
    const base = subtotalLinea(linea);
    const porcentaje = Number(linea.iva || 0);
    return suma + (porcentaje > 0 ? base - base / (1 + porcentaje / 100) : 0);
  }, 0);

const total = () => subtotal() + envio();

const esApartado = () => tipoVenta() === '3';
const esEnvio = () => tipoVenta() === '2';
const esVentaLocal = () => tipoVenta() === '1';
const cobraAhora = () => !esEnvio() || pagoAhora();

const envio = () => (esEnvio() ? Math.max(0, Number(montoEnvio() || 0)) : 0);

const abono = () => {
  if (!esApartado()) return total();
  const valor = Number(montoAbono() || 0);
  return valor > 0 ? valor : total();
};

const vuelto = () => (metodo() === 'efectivo' && !esApartado() ? Number(montoRecibido() || 0) - total() : 0);

const buscarCliente = async () => {
  const texto = busquedaCliente().trim();
  if (!texto) {
    setResultadosCliente([]);
    return;
  }

  try {
    const respuesta = await fetch(
      `/clientes/lista.json?page=1&limit=12&search=${encodeURIComponent(texto)}`,
      { headers: { Accept: 'application/json' } }
    );
    const datos = await respuesta.json();
    setResultadosCliente(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron buscar clientes');
  }
};

const seleccionarCliente = (seleccionado) => {
  setCliente({ id: Number(seleccionado.idcliente), nombre: seleccionado.nombre });
  setResultadosCliente([]);
  setBusquedaCliente('');
};

const construirPayload = () => {
  const items = carrito().map((linea) => {
    const base = subtotalLinea(linea);
    const porcentaje = Number(linea.iva || 0);
    return {
      cod: linea.codigo,
      id: linea.id,
      descripcion: linea.descripcion,
      talla: linea.talla,
      cantidad: linea.cantidad,
      iva: porcentaje,
      descuento: 0,
      precio: Number(linea.precio).toFixed(2),
      subtotal: base.toFixed(2),
      total_iva: base.toFixed(2),
    };
  });

  const totalFactura = total();
  const impuesto = ivaTotal();
  const metodoPago = metodo();
  const ventaLocal = esVentaLocal();

  const methodMethods = {
    tipo: metodoPago,
    monto: Number((ventaLocal ? totalFactura : abono()).toFixed(2)),
    montoWithFormat: (ventaLocal ? totalFactura : abono()).toFixed(2),
  };

  if (metodoPago === 'tarjeta') methodMethods.tarjeta = Number(tarjeta() || 0);
  if (metodoPago === 'transferencia') {
    methodMethods.banco = banco();
    methodMethods.referencia = referencia();
  }

  const formaPago = cobraAhora() ? [{ methods: methodMethods, state: true }] : [];

  return {
    items,
    total: totalFactura.toFixed(2),
    subtotal_descuento: totalFactura.toFixed(2),
    descuento: '0.00',
    iva: Number(impuesto.toFixed(2)),
    idCliente: cliente().id,
    nameCliente: cliente().nombre,
    idVendedor: usuario().id,
    nameVendedor: usuario().nombre,
    methodPay: formaPago,
    cantidadArticulos: carrito().reduce((suma, linea) => suma + linea.cantidad, 0),
    tipoVenta: ventaLocal ? 1 : (esApartado() ? 3 : 2),
    monto_envio: String(envio().toFixed(2)),
    firstAbono: esApartado() ? 1 : 0,
    sendFac: 1,
    estado: ventaLocal ? 1 : 0,
    hasPay: cobraAhora(),
    hasSaldo: false,
    saldo: false,
    saldo_ref: '',
    new_saldo: '',
    wasPayTarjeta: metodoPago === 'tarjeta',
  };
};

const guardarFactura = async () => {
  if (!caja()) {
    mostrarAviso('Necesitas una caja abierta para facturar');
    return;
  }
  if (carrito().length === 0) {
    mostrarAviso('Agrega al menos un producto');
    return;
  }
  if (cobraAhora() && metodo() === 'tarjeta' && !tarjeta().trim()) {
    mostrarAviso('Escribe el número de tarjeta');
    return;
  }
  if (cobraAhora() && metodo() === 'transferencia' && (!banco().trim() || !referencia().trim())) {
    mostrarAviso('Completa banco y referencia de la transferencia');
    return;
  }
  if (esApartado()) {
    const valorAbono = Number(montoAbono() || 0);
    if (valorAbono <= 0) {
      mostrarAviso('Escribe el abono inicial del apartado');
      return;
    }
    if (valorAbono > total()) {
      mostrarAviso('El abono no puede ser mayor al total del apartado');
      return;
    }
  }

  setGuardando(true);
  try {
    const cuerpo = construirPayload();
    const respuesta = await fetch('/facturacion/facturaVenta', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(cuerpo),
    });
    const html = await respuesta.text();

    if (!html || html.length < 100 || html.includes('Fatal error')) {
      mostrarAviso('No se pudo generar la factura. Revisa la caja y los datos.');
      return;
    }

    const eraApartado = esApartado();
    const eraEnvio = esEnvio();
    setRecibo(html);
    setTotalFactura(eraApartado ? abono() : total());
    setCarrito([]);
    setMontoRecibido('');
    setMontoAbono('');
    setMontoEnvio('0');
    setPagoAhora(true);
    setTarjeta('');
    setBanco('');
    setReferencia('');
    setTipoVenta('1');
    mostrarAviso(
      eraApartado ? 'Apartado creado correctamente' : (eraEnvio ? 'Envío creado correctamente' : 'Factura generada correctamente')
    );
  } catch (error) {
    mostrarAviso('Error de conexión al guardar la factura');
  } finally {
    setGuardando(false);
  }
};

const imprimirRecibo = () => {
  if (!recibo()) return;
  const ventana = window.open('', '_blank');
  if (!ventana) {
    mostrarAviso('El navegador bloqueó la ventana de impresión');
    return;
  }
  ventana.document.open();
  ventana.document.write(recibo());
  ventana.document.close();
  ventana.focus();
  setTimeout(() => ventana.print(), 400);
};

const cerrarRecibo = () => setRecibo('');

const resultadosProductos = () => resultadosProducto();

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Facturar</h1>
    <div class="app-cabecera-acciones">
      ${__when(caja(), () => __html`<span class="app-chip">Caja #${caja().idcaja}</span>`)}
      <span class="app-chip">${usuario().nombre}</span>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  ${__when(cargando(), () => __html`
    <p class="app-nota">Preparando punto de venta…</p>
  `, __when(!caja(), () => __html`
    <div class="app-aviso app-aviso-error">
      No tienes una caja abierta para hoy. Abre una caja en <a href="/app/facturacion/cajas">Cajas</a> antes de facturar.
    </div>
  `, () => __html`
    <div class="app-pos">
      <div class="app-pos-principal">
        <div class="app-pos-tipos">
          <button type="button" @click=${() => setTipoVenta('1')} class=${[`btn btn-sm`, (esVentaLocal()) ? 'btn-primary' : '', (!esVentaLocal()) ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>Venta local</button>
          <button type="button" @click=${() => setTipoVenta('2')} class=${[`btn btn-sm`, (esEnvio()) ? 'btn-primary' : '', (!esEnvio()) ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>Envío</button>
          <button type="button" @click=${() => setTipoVenta('3')} class=${[`btn btn-sm`, (esApartado()) ? 'btn-primary' : '', (!esApartado()) ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>Apartado</button>
        </div>

        ${__when(esEnvio(), () => __html`
          <div class="app-pos-envio">
            <label class="app-campo">
              <span>Monto de envío</span>
              <input type="number" min="0" step="0.01" .value=${montoEnvio()} @input=${(evento) => setMontoEnvio(evento.target.value)} class="form-control" />
            </label>
            <label class="app-pos-pago-ahora">
              <input type="checkbox" ?checked=${pagoAhora()} @change=${(evento) => setPagoAhora(evento.target.checked)} />
              Pago ahora (si lo desmarcas queda contra entrega)
            </label>
          </div>
        `)}

        <div class="app-pos-busqueda">
          <input placeholder="Código o descripción del producto" .value=${busquedaProducto()} @input=${(evento) => setBusquedaProducto(evento.target.value)} @keydown=${(evento) => { if (evento.key === 'Enter') buscarProducto(); }} class="form-control" />
          <button type="button" @click=${buscarProducto} ?disabled=${buscandoProducto()} class="btn btn-primary btn-sm">
            ${buscandoProducto() ? 'Buscando…' : 'Buscar'}
          </button>
        </div>

        ${__when(resultadosProducto().length > 0, () => __html`
          <div class="app-pos-resultados">
            ${__repeat(resultadosProductos(), (producto, __indice) => producto.idproducto, (producto, __indice) => __html`
              <button type="button" @click=${() => agregarProducto(producto)} class="app-pos-resultado">
                <span>${producto.descripcion}</span>
                <small>${producto.codigo} · ${producto.talla} · ₡ ${dinero(producto.precio_venta)} · stock ${producto.stock}</small>
              </button>
            `)}
          </div>
        `)}

        <div class="app-tabla-scroll">
          <table class="table table-sm app-pos-tabla">
            <thead>
              <tr>
                <th>Código</th>
                <th>Producto</th>
                <th>Talla</th>
                <th class="text-right">Precio</th>
                <th class="text-center">Cantidad</th>
                <th class="text-right">Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              ${__when(carrito().length === 0, () => __html`
                <tr><td colspan="7" class="text-center app-nota">Agrega productos para facturar</td></tr>
              `, () => __html`
                ${__repeat(carrito(), (linea, __indice) => linea.id, (linea, __indice) => __html`
                  <tr>
                    <td>${linea.codigo}</td>
                    <td>${linea.descripcion}</td>
                    <td>${linea.talla}</td>
                    <td class="text-right">₡ ${dinero(linea.precio)}</td>
                    <td class="text-center">
                      <input type="number" min="1" .value=${String(linea.cantidad)} @change=${(evento) => cambiarCantidad(linea.id, evento.target.value)} class="form-control app-input-cantidad" />
                    </td>
                    <td class="text-right">₡ ${dinero(subtotalLinea(linea))}</td>
                    <td class="text-center">
                      <button type="button" @click=${() => quitarLinea(linea.id)} class="btn btn-outline-danger btn-sm">Quitar</button>
                    </td>
                  </tr>
                `)}
              `)}
            </tbody>
          </table>
        </div>

        <div class="app-pos-totales">
          <div><span>Artículos</span><strong>${carrito().reduce((suma, linea) => suma + linea.cantidad, 0)}</strong></div>
          <div><span>Subtotal</span><strong>₡ ${dinero(subtotal())}</strong></div>
          ${__when(esEnvio(), () => __html`<div><span>Envío</span><strong>₡ ${dinero(envio())}</strong></div>`)}
          <div><span>IVA incluido</span><strong>₡ ${dinero(ivaTotal())}</strong></div>
          <div class="app-pos-total-grande"><span>Total</span><strong>₡ ${dinero(total())}</strong></div>
        </div>
      </div>

      <aside class="app-pos-lateral">
        <section class="app-subseccion">
          <header class="app-subcabecera"><h2>Cliente</h2></header>
          <p style="display:inline-block" class="app-chip">${cliente().nombre}</p>
          <div class="app-pos-busqueda">
            <input placeholder="Buscar cliente" .value=${busquedaCliente()} @input=${(evento) => setBusquedaCliente(evento.target.value)} @keydown=${(evento) => { if (evento.key === 'Enter') buscarCliente(); }} class="form-control" />
            <button type="button" @click=${buscarCliente} class="btn btn-outline-secondary btn-sm">Buscar</button>
          </div>
          ${__when(resultadosCliente().length > 0, () => __html`
            <div class="app-pos-resultados">
              ${__repeat(resultadosCliente(), (opcion, __indice) => opcion.idcliente, (opcion, __indice) => __html`
                <button type="button" @click=${() => seleccionarCliente(opcion)} class="app-pos-resultado">
                  <span>${opcion.nombre}</span>
                  <small>${opcion.telefono || 'sin teléfono'}</small>
                </button>
              `)}
            </div>
          `)}
        </section>

        <section class="app-subseccion">
          <header class="app-subcabecera"><h2>Pago</h2></header>
          ${__when(cobraAhora(), () => __html`
          <div class="app-pos-metodos">
            <label class=${[(metodo() === 'efectivo') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
              <input type="radio" name="metodo" ?checked=${metodo() === 'efectivo'} @change=${() => setMetodo('efectivo')} /> Efectivo
            </label>
            <label class=${[(metodo() === 'tarjeta') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
              <input type="radio" name="metodo" ?checked=${metodo() === 'tarjeta'} @change=${() => setMetodo('tarjeta')} /> Tarjeta
            </label>
            <label class=${[(metodo() === 'transferencia') ? 'app-pos-metodo-activo' : ''].filter(Boolean).join(" ")}>
              <input type="radio" name="metodo" ?checked=${metodo() === 'transferencia'} @change=${() => setMetodo('transferencia')} /> Transferencia
            </label>
          </div>

          ${__when(esApartado(), () => __html`
            <label style="margin-top: 10px" class="app-campo ancho">
              <span>Abono inicial *</span>
              <input type="number" step="0.01" placeholder=${String(total().toFixed(2))} .value=${montoAbono()} @input=${(evento) => setMontoAbono(evento.target.value)} class="form-control" />
            </label>
            <p class="app-nota">Saldo pendiente: ₡ ${dinero(total() - abono())}</p>
          `, __when(metodo() === 'efectivo', () => __html`
            <label style="margin-top: 10px" class="app-campo ancho">
              <span>Monto recibido</span>
              <input type="number" step="0.01" placeholder=${String(total().toFixed(2))} .value=${montoRecibido()} @input=${(evento) => setMontoRecibido(evento.target.value)} class="form-control" />
            </label>
            ${__when(Number(montoRecibido() || 0) > 0, () => __html`
              <p class="app-pos-vuelto">Vuelto: <strong>₡ ${dinero(vuelto())}</strong></p>
            `)}
          `))}

          ${__when(metodo() === 'tarjeta', () => __html`
            <label style="margin-top: 10px" class="app-campo ancho">
              <span>Número de tarjeta</span>
              <input .value=${tarjeta()} @input=${(evento) => setTarjeta(evento.target.value)} class="form-control" />
            </label>
          `)}

          ${__when(metodo() === 'transferencia', () => __html`
            <label style="margin-top: 10px" class="app-campo ancho">
              <span>Banco</span>
              <input .value=${banco()} @input=${(evento) => setBanco(evento.target.value)} class="form-control" />
            </label>
            <label class="app-campo ancho">
              <span>Referencia</span>
              <input .value=${referencia()} @input=${(evento) => setReferencia(evento.target.value)} class="form-control" />
            </label>
          `)}
          `, () => __html`
            <p class="app-nota">Pago contra entrega: la factura queda pendiente y se cobra al entregar.</p>
          `)}

          <button type="button" @click=${guardarFactura} ?disabled=${guardando()} class="btn btn-primary btn-lg app-pos-boton-facturar">
            ${guardando()
              ? 'Guardando…'
              : (esApartado()
                ? `Crear apartado ₡ ${dinero(abono())}`
                : (esEnvio() ? `Crear envío ₡ ${dinero(total())}` : `Facturar ₡ ${dinero(total())}`))}
          </button>
        </section>
      </aside>
    </div>
  `))}
</section>

${__when(recibo(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Recibo de factura" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Comprobante generado · ₡ ${dinero(totalFactura())}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrarRecibo} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <iframe title="Recibo" .srcdoc=${recibo()} class="app-recibo-iframe"></iframe>
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${cerrarRecibo} class="btn btn-secondary btn-sm">Cerrar</button>
        <button type="button" @click=${imprimirRecibo} class="btn btn-primary btn-sm">Imprimir recibo</button>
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
