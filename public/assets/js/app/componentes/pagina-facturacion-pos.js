/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-pos.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';
import { imprimirHtml } from '/js/app/impresion.js';

__defineComponent("pagina-facturacion-pos", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const TIPOS = ['Local', 'Envío', 'Apartado'];

const [cargando, setCargando] = signal(true);
const [caja, setCaja] = signal(null);
const [usuario, setUsuario] = signal({ id: sesion.id || 0, nombre: sesion.nombre || '' });

// Carrito
const [filas, setFilas] = signal([]);
const [tipoVenta, setTipoVenta] = signal(1);
const [montoEnvio, setMontoEnvio] = signal('0.00');
const [cliente, setCliente] = signal({ id: '', nombre: '', idGenerico: String(sesion.idclienteGenerico || 24) });

// Producto / cliente
const [busquedaProducto, setBusquedaProducto] = signal('');
const [resultadosProducto, setResultadosProducto] = signal([]);
const [paginaProducto, setPaginaProducto] = signal(1);
const [paginasProducto, setPaginasProducto] = signal(1);
const [buscandoProducto, setBuscandoProducto] = signal(false);
const [modalProducto, setModalProducto] = signal(false);
const [scanCode, setScanCode] = signal('');

const [busquedaCliente, setBusquedaCliente] = signal('');
const [resultadosCliente, setResultadosCliente] = signal([]);
const [paginaCliente, setPaginaCliente] = signal(1);
const [paginasCliente, setPaginasCliente] = signal(1);
const [buscandoCliente, setBuscandoCliente] = signal(false);
const [modalCliente, setModalCliente] = signal(false);

// Descuentos
const [descuentos, setDescuentos] = signal([]);
const [descuentoActivo, setDescuentoActivo] = signal(false);
const [descuentoSeleccionado, setDescuentoSeleccionado] = signal('');
const [ofertasCatalogo, setOfertasCatalogo] = signal([]);
const [ofertasUso, setOfertasUso] = signal({});
const [cambios, setCambios] = signal(false);
const [modalCambios, setModalCambios] = signal(false);
const [busquedaCambio, setBusquedaCambio] = signal('');
const [facturaCambio, setFacturaCambio] = signal(null);
const [seleccionCambio, setSeleccionCambio] = signal({});
const [aplicandoCambio, setAplicandoCambio] = signal(false);

// Saldo por devoluciones (idéntico al legacy)
const [saldoInfo, setSaldoInfo] = signal(null);
const [saldoBusqueda, setSaldoBusqueda] = signal('');

// Abonar apartados existentes (idéntico al legacy)
const [abonoActivo, setAbonoActivo] = signal(false);
const [apartadosCliente, setApartadosCliente] = signal([]);
const [apartadoSeleccionado, setApartadoSeleccionado] = signal(null);
const [modalAbono, setModalAbono] = signal(false);
const [productosAbono, setProductosAbono] = signal([]);
const [formAbono, setFormAbono] = signal({ efectivo: '0.00', tarjeta: '0.00', transferencia: '0.00', tarjetaNumero: '', banco: '0', referencia: '' });
const [guardandoAbono, setGuardandoAbono] = signal(false);
const [errorAbono, setErrorAbono] = signal('');

// Alta rápida de cliente desde el POS
const [modalNuevoCliente, setModalNuevoCliente] = signal(false);
const [nuevoCliente, setNuevoCliente] = signal({ nombre: '', cedula: '', tel: '', email: '', direccion: '', direccion2: '' });
const [errorNuevoCliente, setErrorNuevoCliente] = signal('');

// Pago
const [modalPago, setModalPago] = signal(false);
const [multiPago, setMultiPago] = signal(false);
const [contraEntrega, setContraEntrega] = signal(false);
const [imprimir, setImprimir] = signal(true);
const [metodos, setMetodos] = signal({
  efectivo: { activo: true, monto: '0.00' },
  tarjeta: { activo: false, monto: '0.00', tarjeta: '' },
  transferencia: { activo: false, monto: '0.00', banco: '0', referencia: '' },
});
const [tarjetasExtra, setTarjetasExtra] = signal([]);
const [guardando, setGuardando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorPago, setErrorPago] = signal('');

// Reimpresión
const [modalReimpresion, setModalReimpresion] = signal(false);
const [reimpresionHtml, setReimpresionHtml] = signal('');
const [busquedaReimpresion, setBusquedaReimpresion] = signal('');

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4500);
};
onCleanup(() => clearTimeout(temporizador));

const exito = (datos) => Boolean(datos) && (datos.error === '00000' || datos.error === 0 || datos.estado === true);

const preparar = async () => {
  setCargando(true);
  try {
    const [estadoResp, descuentosResp, ofertasResp] = await Promise.all([
      fetch('/facturacion/pos/estado.json', { headers: { Accept: 'application/json' } }),
      fetch('/admin/descuentos.json', { headers: { Accept: 'application/json' } }),
      fetch('/admin/ofertas.json', { headers: { Accept: 'application/json' } }),
    ]);
    const estado = await estadoResp.json();
    const listaDescuentos = await descuentosResp.json();
    const listaOfertas = await ofertasResp.json();

    setCaja(estado.caja || null);
    setUsuario(estado.usuario || { id: sesion.id || 0, nombre: sesion.nombre || '' });
    setDescuentos((Array.isArray(listaDescuentos.items) ? listaDescuentos.items : []).filter((descuento) => Number(descuento.showFac) === 1));
    setOfertasCatalogo(
      (Array.isArray(listaOfertas.items) ? listaOfertas.items : []).map((oferta) => ({
        ...oferta,
        codigos: String(oferta.productos || '')
          .split(',')
          .map((codigo) => codigo.trim())
          .filter(Boolean),
      }))
    );
  } catch (error) {
    mostrarAviso('No se pudo preparar el punto de venta');
  } finally {
    setCargando(false);
  }
};
preparar();

/* ============================ helpers ============================ */

const dinero = (valor) =>
  Number(valor || 0)
    .toFixed(2)
    .replace(/\B(?=(\d{3})+(?!\d))/g, ',');

/** El legacy muestra los importes de las filas sin separador de miles. */
const numeroTexto = (valor) => Number(valor || 0).toFixed(2);

const numero = (valor) => Number(String(valor ?? '0').replace(/,/g, '')) || 0;

const subtotalFila = (fila) => numero(fila.precio) * (1 - numero(fila.descuento) / 100) * numero(fila.cantidad);

const totalFila = (fila) => {
  const subtotal = subtotalFila(fila);
  return subtotal + subtotal * (numero(fila.iva) / 100);
};

const totalProductos = () => filas().reduce((suma, fila) => suma + totalFila(fila), 0);
const totalFactura = () => totalProductos() + (tipoVenta() === 2 ? numero(montoEnvio()) : 0);
const lineas = () => filas().length;
const esGenerico = () => !cliente().id || String(cliente().id) === String(cliente().idGenerico);

const saldoDisponible = () => (saldoInfo() ? numero(saldoInfo().Saldo) : 0);
const saldoUsado = () => Math.min(saldoDisponible(), totalFactura());
const totalACobrar = () => Math.max(0, totalFactura() - saldoUsado());
const nuevoSaldo = () => Math.max(0, saldoDisponible() - totalFactura());

/* ============================ carrito ============================ */

const recalcular = () => setFilas([...filas()]);

const usosOferta = (idOferta) => Number(ofertasUso()[idOferta] || 0);

const incrementarUsoOferta = (idOferta) =>
  setOfertasUso({ ...ofertasUso(), [idOferta]: usosOferta(idOferta) + 1 });

const decrementarUsoOferta = (idOferta) =>
  setOfertasUso({ ...ofertasUso(), [idOferta]: Math.max(0, usosOferta(idOferta) - 1) });

/** Misma idea del legacy: descuento de la oferta mientras queden usos disponibles. */
const ofertaPara = (codigo) => {
  for (const oferta of ofertasCatalogo()) {
    if (!oferta.codigos.includes(String(codigo))) continue;

    const cantidad = Number(oferta.cantidad || 1);
    const maximo = Number(oferta.productoOrlista) === 1 ? cantidad * oferta.codigos.length : cantidad;
    if (usosOferta(oferta.idOferta) >= maximo) continue;

    return { idOferta: oferta.idOferta, descuento: Number(oferta.descuento || 0) };
  }

  return null;
};

const agregarFila = (producto) => {
  const existente = filas().find((fila) => String(fila.id) === String(producto.idproducto));
  if (existente) {
    cambiarCantidad(existente.id, existente.cantidad + 1);
    return;
  }

  const oferta = ofertaPara(producto.codigo);
  const ivaActivo = Number(producto.activado_iva) === 0 ? 0 : Number(producto.iva || 0);
  const descuentoBase = producto.descuento == null ? 0 : numero(producto.descuento);
  const descuento = oferta ? oferta.descuento : descuentoBase;

  setFilas([
    ...filas(),
    {
      id: producto.idproducto,
      codigo: producto.codigo,
      descripcion: producto.descripcion_short || producto.descripcion,
      marca: producto.marca || '',
      talla: producto.talla || '',
      iva: ivaActivo,
      cantidad: 1,
      stock: producto.stock,
      precio: numero(producto.precio_venta),
      descuento,
      descuentoPropio: descuento,
      descuentoDescripcion: oferta ? `Oferta id:${oferta.idOferta}` : (producto.descuento_descripcion || ''),
      ofertaId: oferta ? oferta.idOferta : null,
    },
  ]);

  if (oferta) incrementarUsoOferta(oferta.idOferta);
};

const cambiarCantidad = (id, valor) => {
  const filaActual = filas().find((fila) => String(fila.id) === String(id));
  const cantidad = filaActual && filaActual.ofertaId
    ? 1
    : Math.max(1, Math.trunc(numero(valor)));
  setFilas(filas().map((fila) => (String(fila.id) === String(id) ? { ...fila, cantidad } : fila)));
};

const quitarFila = (id) => {
  const fila = filas().find((item) => String(item.id) === String(id));
  if (fila && fila.ofertaId) decrementarUsoOferta(fila.ofertaId);
  setFilas(filas().filter((item) => String(item.id) !== String(id)));
};

/* ============================ búsqueda producto ============================ */

const productos = async (texto, pagina) => {
  setBuscandoProducto(true);
  try {
    const cuerpo = new FormData();
    cuerpo.append('toSearch', texto || '');
    cuerpo.append('initLimit', String(pagina));
    cuerpo.append('limit', '20');

    const respuesta = await fetch('/facturacion/search/product/ctrlq', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    setResultadosProducto(Array.isArray(datos.data) ? datos.data : []);
    setPaginasProducto(Number(datos.paginacion?.paginas || 1));
    setPaginaProducto(pagina);
  } catch (error) {
    mostrarAviso('No se pudieron buscar productos');
  } finally {
    setBuscandoProducto(false);
  }
};

const abrirBuscarProducto = () => {
  // Igual que el legacy: el modal abre vacío y solo busca al presionar Buscar/Enter.
  setModalProducto(true);
  setBusquedaProducto('');
  setPaginaProducto(1);
  setPaginasProducto(0);
  setResultadosProducto([]);
};

// Atajo Ctrl+Q del legacy para abrir el buscador de productos.
const atajoBuscarProducto = (evento) => {
  if (evento.ctrlKey && (evento.key === 'q' || evento.key === 'Q')) {
    evento.preventDefault();
    abrirBuscarProducto();
  }
};
if (typeof window !== 'undefined') {
  window.addEventListener('keydown', atajoBuscarProducto);
  onCleanup(() => window.removeEventListener('keydown', atajoBuscarProducto));
}

/** Igual que el legacy: el código elegido pasa al input y se agrega con Enter. */
const seleccionarProducto = (producto) => {
  setScanCode(String(producto.codigo));
  setModalProducto(false);
  setTimeout(() => {
    const input = document.getElementById('ScanCode');
    if (input) {
      input.focus();
      input.setSelectionRange(0, input.value.length);
    }
  }, 100);
};

const agregarPorCodigo = async () => {
  const codigo = scanCode().trim();
  if (!codigo) {
    mostrarAviso('Debes ingresar el código de un producto');
    return;
  }

  try {
    const cuerpo = new FormData();
    cuerpo.append('toSearch', codigo);
    const respuesta = await fetch('/facturacion/search/product', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.rows > 0 && datos.data) {
      if (Number(datos.data.stock) <= 0) {
        mostrarAviso(Number(datos.data.stock) < 0 ? `Producto sin stock (${datos.data.stock})` : 'Producto sin stock');
        return;
      }
      agregarFila(datos.data);
      // Igual que el legacy: el código queda en el input y no aparece un aviso que mueva el layout.
      const input = document.getElementById('ScanCode');
      if (input) {
        input.focus();
        input.setSelectionRange(0, input.value.length);
      }
    } else {
      mostrarAviso((datos && datos.msg) || 'No se encontró el producto');
    }
  } catch (error) {
    mostrarAviso('No se pudo buscar el producto');
  }
};

/* ============================ búsqueda cliente ============================ */

const clientes = async (texto, pagina) => {
  setBuscandoCliente(true);
  try {
    const cuerpo = new FormData();
    cuerpo.append('toSearch', texto || '');
    cuerpo.append('initLimit', String(pagina));
    cuerpo.append('limit', '20');

    const respuesta = await fetch('/clientes/search/searchclient', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    setResultadosCliente(Array.isArray(datos.data) ? datos.data : []);
    setPaginasCliente(Number(datos.paginacion?.paginas || 1));
    setPaginaCliente(pagina);
  } catch (error) {
    mostrarAviso('No se pudieron buscar clientes');
  } finally {
    setBuscandoCliente(false);
  }
};

const abrirBuscarCliente = () => {
  // Igual que el legacy: el modal abre vacío y solo busca al presionar Buscar/Enter.
  setModalCliente(true);
  setBusquedaCliente('');
  setPaginaCliente(1);
  setPaginasCliente(0);
  setResultadosCliente([]);
};

const seleccionarCliente = (seleccionado) => {
  setCliente({ id: seleccionado.idcliente, nombre: seleccionado.nombre, idGenerico: cliente().idGenerico });
  setModalCliente(false);
  if (tipoVenta() === 3 && abonoActivo()) cargarApartadosCliente(seleccionado.idcliente);
};

const abrirNuevoCliente = () => {
  setModalCliente(false);
  setNuevoCliente({ nombre: '', cedula: '', tel: '', email: '', direccion: '', direccion2: '' });
  setErrorNuevoCliente('');
  setModalNuevoCliente(true);
};

const actualizarNuevoCliente = (campo, valor) => setNuevoCliente({ ...nuevoCliente(), [campo]: valor });

const guardarNuevoCliente = async () => {
  const datos = nuevoCliente();
  if (!String(datos.nombre).trim()) {
    setErrorNuevoCliente('El campo nombre no puede estar vacío.');
    return;
  }
  if (!String(datos.tel).trim()) {
    setErrorNuevoCliente('El campo teléfono no puede estar vacío.');
    return;
  }
  if (Number.isNaN(Number(String(datos.tel).trim()))) {
    setErrorNuevoCliente('El campo teléfono debe ser numérico.');
    return;
  }

  try {
    const cuerpo = new FormData();
    for (const [campo, valor] of Object.entries(datos)) cuerpo.append(campo, valor);

    const respuesta = await fetch('/clientes/addNewClient', { method: 'POST', body: cuerpo });
    const resultado = await respuesta.json();

    if (resultado && resultado.error === '00000') {
      const id = resultado.lastID || resultado.data?.lastID || resultado.id;
      setCliente({ id: id, nombre: datos.nombre, idGenerico: cliente().idGenerico });
      setModalNuevoCliente(false);
      mostrarAviso('Cliente agregado');
    } else {
      setErrorNuevoCliente((resultado && (resultado.msg || resultado.errorMsg)) || 'No se pudo agregar el cliente');
    }
  } catch (error) {
    setErrorNuevoCliente('Error de conexión al agregar el cliente');
  }
};

/* ============================ cambio / devoluciones ============================ */

const abrirCambios = () => {
  setModalCambios(true);
  setBusquedaCambio('');
  setFacturaCambio(null);
};

const consultarCambio = async () => {
  const numero = busquedaCambio().trim();
  if (!/^\d+$/.test(numero)) {
    mostrarAviso('Escribe un número de factura válido');
    return;
  }

  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', numero);
    const respuesta = await fetch('/facturacion/consultar/factura', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    setFacturaCambio(datos);

    const inicial = {};
    for (const detalle of datos.details || []) {
      inicial[detalle.idproducto] = { seleccionado: false, cantidad: 1, monto: numeroTexto(detalle.total) };
    }
    setSeleccionCambio(inicial);
  } catch (error) {
    mostrarAviso('No se pudo consultar la factura');
  }
};

const seleccionDeCambio = (idproducto) =>
  seleccionCambio()[idproducto] || { seleccionado: false, cantidad: 1, monto: '0.00' };

const actualizarCambio = (detalle, campo, valor) => {
  const actual = seleccionDeCambio(detalle.idproducto);
  let siguiente = { ...actual, [campo]: valor };

  if (campo === 'cantidad') {
    const cantidad = Math.min(Number(detalle.cantidad) || 1, Math.max(1, Math.trunc(numero(valor))));
    const unitario = numero(detalle.total) / (Number(detalle.cantidad) || 1);
    siguiente = { ...siguiente, cantidad, monto: (unitario * cantidad).toFixed(2) };
  }

  setSeleccionCambio({ ...seleccionCambio(), [detalle.idproducto]: siguiente });
};

const alternarCambio = (detalle) => {
  const actual = seleccionDeCambio(detalle.idproducto);
  setSeleccionCambio({ ...seleccionCambio(), [detalle.idproducto]: { ...actual, seleccionado: !actual.seleccionado } });
};

const totalNuevoSaldoCambio = () => {
  const factura = facturaCambio();
  const saldoBase = factura && factura.hasDevolution ? Number(factura.devolucion_details?.Saldo || 0) : 0;
  const devuelto = Object.values(seleccionCambio()).reduce(
    (suma, item) => suma + (item.seleccionado ? Number(item.monto || 0) : 0),
    0
  );
  return (saldoBase + devuelto).toFixed(2);
};

const aplicarCambio = async () => {
  if (!facturaCambio()) return;

  const items = (facturaCambio().details || [])
    .filter((detalle) => seleccionDeCambio(detalle.idproducto).seleccionado)
    .map((detalle) => {
      const seleccion = seleccionDeCambio(detalle.idproducto);
      return { idproducto: detalle.idproducto, cant: seleccion.cantidad, total: seleccion.monto };
    });

  if (items.length === 0) {
    mostrarAviso('Selecciona al menos un producto para la devolución');
    return;
  }

  setAplicandoCambio(true);
  try {
    const total = items.reduce((suma, item) => suma + numero(item.total), 0);
    const respuesta = await fetch('/facturacion/agregar/devolucion', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        items,
        fac: facturaCambio().consecutivo,
        fechaMax: facturaCambio().fecha_final,
        total: total.toFixed(2),
      }),
    });
    const datos = await respuesta.json();

    if (datos && (datos.estado === true || datos.error === '00000')) {
      mostrarAviso('Devolución aplicada correctamente');
      await consultarCambio();
    } else {
      mostrarAviso((datos && datos.msg) || 'No se pudo aplicar la devolución');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al aplicar la devolución');
  } finally {
    setAplicandoCambio(false);
  }
};

/* ============================ saldo por devolución ============================ */

const consultarSaldo = async () => {
  const factura = saldoBusqueda().trim();
  if (!/^\d+$/.test(factura)) {
    setSaldoInfo(null);
    mostrarAviso('Formato de factura incorrecto: usa solo números');
    return;
  }

  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', factura);
    const respuesta = await fetch('/facturacion/consultar/saldo', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.error === '00000' && datos.data) {
      setSaldoInfo({ ...datos.data, fac: factura });
      mostrarAviso(`Saldo ₡${datos.data.Saldo} · Fecha máxima: ${datos.data.fechaMaxReclamo}`);
    } else {
      setSaldoInfo(null);
      mostrarAviso(`No se encuentra saldo pendiente relacionado a la factura #${factura}`);
    }
  } catch (error) {
    mostrarAviso('No se pudo consultar el saldo');
  }
};

const resetSaldo = () => {
  setSaldoInfo(null);
  setSaldoBusqueda('');
};

/* ============================ abonar apartados ============================ */

const cargarApartadosCliente = async (idCliente) => {
  if (!idCliente) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('cliente', idCliente);
    const respuesta = await fetch('/facturacion/apartados/getApartadosHasClient', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const lista = datos && datos.error === '00000' && Array.isArray(datos.data) ? datos.data : [];
    setApartadosCliente(lista);
    setApartadoSeleccionado(null);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los apartados del cliente');
  }
};

const alternarAbono = (valor) => {
  setAbonoActivo(valor);
  if (valor) {
    if (!cliente().id) mostrarAviso('Selecciona un cliente para cargar sus apartados');
    else cargarApartadosCliente(cliente().id);
  } else {
    setApartadosCliente([]);
    setApartadoSeleccionado(null);
  }
};

const seleccionarApartado = (consecutivo) => {
  const encontrado = apartadosCliente().find((item) => String(item.consecutivo) === String(consecutivo));
  setApartadoSeleccionado(encontrado || null);
};

const saldoApartado = (apartado) => Math.max(0, numero(apartado.total) - numero(apartado.abonado));

const abrirAbono = async () => {
  const apartado = apartadoSeleccionado();
  if (!apartado) {
    mostrarAviso('Selecciona un apartado');
    return;
  }

  setErrorAbono('');
  setFormAbono({ efectivo: '0.00', tarjeta: '0.00', transferencia: '0.00', tarjetaNumero: '', banco: '0', referencia: '' });
  setModalAbono(true);
  setProductosAbono([]);

  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', apartado.consecutivo);
    const respuesta = await fetch('/facturacion/apartados/getProductsFromApartado', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    setProductosAbono(datos && datos.error === '00000' && Array.isArray(datos.data) ? datos.data : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los productos del apartado');
  }
};

const actualizarFormAbono = (campo, valor) => setFormAbono({ ...formAbono(), [campo]: valor });

const enviarAbono = async () => {
  const apartado = apartadoSeleccionado();
  if (!apartado) return;

  const valores = formAbono();
  const total = numero(valores.efectivo) + numero(valores.tarjeta) + numero(valores.transferencia);
  if (total <= 0) {
    setErrorAbono('Debes ingresar al menos un monto');
    return;
  }
  if (total > saldoApartado(apartado) + 0.01) {
    setErrorAbono(`El abono no puede superar el saldo pendiente (₡${saldoApartado(apartado).toFixed(2)})`);
    return;
  }

  const bancos = { '0': '', '1': 'BCR', '2': 'BNCR', '3': 'BAC' };
  setGuardandoAbono(true);
  setErrorAbono('');
  try {
    const cuerpo = new FormData();
    cuerpo.append('idfactura', apartado.consecutivo);
    cuerpo.append('efectivoMontoAbono', valores.efectivo || '0');
    cuerpo.append('tarjetaMontoAbono', valores.tarjeta || '0');
    cuerpo.append('bancoMontoAbono', valores.transferencia || '0');
    cuerpo.append('tarjetaAbono', valores.tarjetaNumero || '0');
    cuerpo.append('banco', bancos[valores.banco] || '');
    cuerpo.append('referenciaAbono', valores.referencia || '');
    cuerpo.append('cards', '');
    cuerpo.append('totalCards', '0');
    cuerpo.append('cliente', cliente().nombre);
    cuerpo.append('vendedor', usuario().nombre);

    const respuesta = await fetch('/facturacion/apartados/setAbono', { method: 'POST', body: cuerpo });
    const html = await respuesta.text();

    if (html && html.length > 100 && !html.includes('Fatal error')) {
      setModalAbono(false);
      mostrarAviso(`Abono registrado para el apartado #${apartado.consecutivo}`);
      imprimirRecibo(html);
      cargarApartadosCliente(cliente().id);
    } else {
      setErrorAbono('No se pudo registrar el abono');
    }
  } catch (error) {
    setErrorAbono('Error de conexión al registrar el abono');
  } finally {
    setGuardandoAbono(false);
  }
};

/* ============================ tipos de venta ============================ */

const cambiarTipo = (tipo) => {
  // Igual que el legacy: se puede cambiar el tipo sin cliente; la validación se hace al facturar.
  setTipoVenta(tipo);
  if (tipo !== 2) setMontoEnvio('0.00');
  if (tipo !== 3) {
    setAbonoActivo(false);
    setApartadosCliente([]);
    setApartadoSeleccionado(null);
  }
};

/* ============================ descuentos ============================ */

const alternarDescuento = (activo) => {
  setDescuentoActivo(activo);
  if (!activo) {
    setDescuentoSeleccionado('');
    setFilas(filas().map((fila) => ({ ...fila, descuento: fila.descuentoPropio || 0 })));
  }
};

/** Igual que el legacy: el descuento global solo aplica a filas sin descuento propio. */
const aplicarDescuento = (valor) => {
  setDescuentoSeleccionado(valor);
  const porcentaje = numero(valor);
  setFilas(
    filas().map((fila) => ({
      ...fila,
      descuento: numero(fila.descuentoPropio) > 0 ? fila.descuentoPropio : porcentaje,
    }))
  );
};

/* ============================ pago ============================ */

const montoAbonoInicial = () => (tipoVenta() === 3 ? Math.ceil(totalACobrar() / 3 / 100) * 100 : totalACobrar());

const abrirPago = () => {
  if (filas().length === 0) {
    mostrarAviso('Asegúrese de tener algún producto a facturar');
    return;
  }
  if (!cliente().id) {
    mostrarAviso('Asegúrese de tener un cliente seleccionado');
    return;
  }
  if ((tipoVenta() === 2 || tipoVenta() === 3) && esGenerico()) {
    mostrarAviso('Tipo de venta requiere Cliente: debes seleccionar un cliente diferente al genérico');
    return;
  }

  const monto = montoAbonoInicial();
  setMultiPago(false);
  setContraEntrega(false);
  setImprimir(true);
  setErrorPago('');
  setMetodos({
    efectivo: { activo: true, monto: dinero(monto) },
    tarjeta: { activo: false, monto: dinero(monto), tarjeta: '' },
    transferencia: { activo: false, monto: dinero(monto), banco: '0', referencia: '' },
  });
  setTarjetasExtra([]);
  setModalPago(true);
};

/** Igual que multiState del legacy: al activar multipago muestra switches, desactiva todos y deja montos en 0. */
const aplicarModoPagoMultiple = (activo) => {
  const base = tipoVenta() === 3 ? Math.ceil(totalACobrar() / 3 / 100) * 100 : 0;
  setMultiPago(activo);
  setErrorPago('');

  if (activo) {
    setMetodos({
      efectivo: { ...metodos().efectivo, activo: false, monto: dinero(base) },
      tarjeta: { ...metodos().tarjeta, activo: false, monto: dinero(base) },
      transferencia: { ...metodos().transferencia, activo: false, monto: dinero(base) },
    });
    setTarjetasExtra([]);
    return;
  }

  const monto = montoAbonoInicial();
  setMetodos({
    efectivo: { ...metodos().efectivo, activo: true, monto: dinero(monto) },
    tarjeta: { ...metodos().tarjeta, activo: false, monto: dinero(monto) },
    transferencia: { ...metodos().transferencia, activo: false, monto: dinero(monto) },
  });
};

const actualizarMetodo = (nombre, campo, valor) => {
  setMetodos({ ...metodos(), [nombre]: { ...metodos()[nombre], [campo]: valor } });
};

const seleccionarMetodo = (nombre) => {
  if (multiPago()) return;
  setMetodos({
    efectivo: { ...metodos().efectivo, activo: nombre === 'efectivo' },
    tarjeta: { ...metodos().tarjeta, activo: nombre === 'tarjeta' },
    transferencia: { ...metodos().transferencia, activo: nombre === 'transferencia' },
  });
};

/** El switch del legacy selecciona el método; en multipago lo activa/desactiva. */
const alternarSwitchMetodo = (nombre) => {
  if (!multiPago()) {
    seleccionarMetodo(nombre);
    return;
  }
  setMetodos({ ...metodos(), [nombre]: { ...metodos()[nombre], activo: !metodos()[nombre].activo } });
};

const metodosActivos = () => Object.entries(metodos()).filter(([, metodo]) => metodo.activo);

const totalMetodos = () =>
  metodosActivos().reduce((suma, [, metodo]) => suma + numero(metodo.monto), 0) +
  tarjetasExtra().reduce((suma, tarjeta) => suma + numero(tarjeta.monto), 0);

const agregarTarjetaExtra = () => setTarjetasExtra([...tarjetasExtra(), { tarjeta: '', monto: '0.00' }]);
const quitarTarjetaExtra = (indice) => setTarjetasExtra(tarjetasExtra().filter((_, i) => i !== indice));
const actualizarTarjetaExtra = (indice, campo, valor) =>
  setTarjetasExtra(tarjetasExtra().map((tarjeta, i) => (i === indice ? { ...tarjeta, [campo]: valor } : tarjeta)));

const construirMetodosPago = () => {
  const lista = [];

  for (const [nombre, metodo] of metodosActivos()) {
    const base = { tipo: nombre, monto: numero(metodo.monto), montoWithFormat: dinero(metodo.monto) };
    if (nombre === 'tarjeta') {
      base.tarjeta = numero(metodo.tarjeta);
      if (tarjetasExtra().length > 0) {
        base.hasMore = true;
        base.totalExtraCards = tarjetasExtra().reduce((suma, tarjeta) => suma + numero(tarjeta.monto), 0);
        base.extraCards = tarjetasExtra().map((tarjeta) => ({
          tarjeta: numero(tarjeta.tarjeta),
          monto: numero(tarjeta.monto),
          tipo: 'tarjeta',
        }));
      }
    }
    if (nombre === 'transferencia') {
      const bancos = { '0': 'Seleccione', '1': 'BCR', '2': 'BNCR', '3': 'BAC' };
      base.banco = bancos[metodo.banco] || metodo.banco;
      base.referencia = metodo.referencia;
    }
    lista.push({ methods: base, state: true });
  }

  return lista;
};

const generarVenta = async () => {
  const pagoContraEntrega = tipoVenta() === 2 && contraEntrega();
  const montoEsperado = montoAbonoInicial();

  if (!pagoContraEntrega) {
    const activos = metodosActivos();
    if (activos.length === 0) {
      setErrorPago('Selecciona al menos un método de pago');
      return;
    }
    for (const [nombre, metodo] of activos) {
      if (numero(metodo.monto) <= 0) {
        setErrorPago(`El monto de ${nombre} debe ser mayor a cero`);
        return;
      }
      if (nombre === 'tarjeta' && String(metodo.tarjeta || '').trim() === '') {
        setErrorPago('Escribe los últimos 4 dígitos de la tarjeta');
        return;
      }
      if (nombre === 'transferencia' && (String(metodo.banco) === '0' || String(metodo.referencia).trim() === '')) {
        setErrorPago('Completa banco y referencia de la transferencia');
        return;
      }
    }

    if (tarjetasExtra().length > 0) {
      if (!metodos().tarjeta.activo) {
        setErrorPago('Activa el método tarjeta para usar tarjetas adicionales');
        return;
      }
      for (const [indice, tarjeta] of tarjetasExtra().entries()) {
        if (!String(tarjeta.tarjeta).trim()) {
          setErrorPago(`Escribe los últimos 4 dígitos de la tarjeta adicional ${indice + 1}`);
          return;
        }
        if (numero(tarjeta.monto) <= 0) {
          setErrorPago(`El monto de la tarjeta adicional ${indice + 1} debe ser mayor a cero`);
          return;
        }
      }
    }
    if (Math.abs(totalMetodos() - montoEsperado) > 0.01) {
      setErrorPago(`Los montos deben sumar ${dinero(montoEsperado)}`);
      return;
    }
  }

  setGuardando(true);
  setErrorPago('');

  try {
    const activos = pagoContraEntrega ? [] : metodosActivos();
    const items = filas().map((fila) => ({
      cod: fila.codigo,
      id: fila.id,
      descripcion: fila.descripcion,
      talla: fila.talla,
      cantidad: fila.cantidad,
      iva: fila.iva,
      descuento: `${fila.descuento}%`,
      precio: dinero(fila.precio),
      subtotal: dinero(subtotalFila(fila)),
      total_iva: dinero(totalFila(fila)),
    }));

    const granSubtotal = filas().reduce((suma, fila) => suma + numero(fila.precio) * numero(fila.cantidad), 0);
    const granSubtotalDescuento = filas().reduce((suma, fila) => suma + subtotalFila(fila), 0);
    const totalBruto = totalACobrar();
    const ivaTotal = totalBruto - granSubtotalDescuento - (tipoVenta() === 2 ? numero(montoEnvio()) : 0);
    const usaSaldo = saldoInfo() !== null && saldoUsado() > 0;

    const payload = {
      items,
      total: dinero(totalBruto),
      subtotal_descuento: dinero(granSubtotalDescuento),
      descuento: dinero(granSubtotal - granSubtotalDescuento),
      iva: ivaTotal,
      idCliente: cliente().id,
      nameCliente: cliente().nombre,
      idVendedor: usuario().id,
      nameVendedor: usuario().nombre,
      methodPay: construirMetodosPagoParaEnvio(pagoContraEntrega),
      cantidadArticulos: filas().reduce((suma, fila) => suma + fila.cantidad, 0),
      tipoVenta: tipoVenta(),
      monto_envio: tipoVenta() === 2 ? dinero(montoEnvio()) : '0.00',
      firstAbono: tipoVenta() === 3 ? 1 : 0,
      sendFac: imprimir() ? 1 : 0,
      estado: tipoVenta() === 1 ? 1 : 0,
      hasPay: pagoContraEntrega ? false : true,
      hasSaldo: usaSaldo,
      saldo: usaSaldo ? saldoUsado() : false,
      saldo_ref: usaSaldo ? saldoInfo().fac : '',
      new_saldo: usaSaldo ? nuevoSaldo().toFixed(2) : '',
      wasPayTarjeta: activos.some(([nombre]) => nombre === 'tarjeta'),
    };

    const respuesta = await fetch('/facturacion/facturaVenta', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const html = await respuesta.text();

    if (!html || html.length < 100 || html.includes('Fatal error')) {
      setErrorPago('No se pudo generar la venta. Revisa la caja y los datos.');
      return;
    }

    setModalPago(false);
    if (imprimir()) imprimirRecibo(html);
    mostrarAviso(`Venta generada correctamente (${TIPOS[tipoVenta() - 1]})`);

    setFilas([]);
    setCliente({ id: '', nombre: '', idGenerico: cliente().idGenerico });
    setTipoVenta(1);
    setMontoEnvio('0.00');
    setDescuentoActivo(false);
    setDescuentoSeleccionado('');
    setSaldoInfo(null);
    setSaldoBusqueda('');
    setOfertasUso({});
  } catch (error) {
    setErrorPago('Error de conexión al generar la venta');
  } finally {
    setGuardando(false);
  }
};

const construirMetodosPagoParaEnvio = (pagoContraEntrega) => {
  if (pagoContraEntrega) return [];
  return construirMetodosPago();
};

const imprimirRecibo = (html) => imprimirHtml(html);

/* ============================ reimpresión ============================ */

const abrirReimpresion = async () => {
  setModalReimpresion(true);
  setBusquedaReimpresion('');
  await cargarUltimasImpresiones();
};

const cargarUltimasImpresiones = async () => {
  try {
    const respuesta = await fetch('/facturacion/getlast/prints', { method: 'POST' });
    setReimpresionHtml(await respuesta.text());
  } catch (error) {
    mostrarAviso('No se pudieron cargar las facturas reimprimibles');
  }
};

const buscarReimpresion = async (evento) => {
  if (evento && evento.key && evento.key !== 'Enter') return;
  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', busquedaReimpresion());
    const respuesta = await fetch('/facturacion/searchFacByNumber', { method: 'POST', body: cuerpo });
    setReimpresionHtml(await respuesta.text());
  } catch (error) {
    mostrarAviso('No se pudo buscar la factura');
  }
};

const alClicReimpresion = async (evento) => {
  // El HTML del servidor trae acordeones Bootstrap; sin Bootstrap en el SPA los abrimos a mano.
  const cabecera = evento.target.closest ? evento.target.closest('.app-reimpresion .card-header button[data-target]') : null;
  if (cabecera) {
    const destino = document.querySelector(cabecera.dataset.target);
    if (destino) {
      destino.classList.toggle('show');
      cabecera.setAttribute('aria-expanded', destino.classList.contains('show') ? 'true' : 'false');
    }
    return;
  }

  const boton = evento.target.closest ? evento.target.closest('.execute_reprint') : null;
  if (!boton) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', boton.dataset.fac);
    const respuesta = await fetch('/facturacion/reprintFact', { method: 'POST', body: cuerpo });
    imprimirRecibo(await respuesta.text());
  } catch (error) {
    mostrarAviso('No se pudo reimprimir la factura');
  }
};

const cambiarDescuento = (valor) => aplicarDescuento(valor);

const recargarPaginaProducto = (pagina) => productos(busquedaProducto(), pagina);
const recargarPaginaCliente = (pagina) => clientes(busquedaCliente(), pagina);

/** Paginación con números y elipsis, como el legacy. */
const paginasNumeradas = (actual, total) => {
  const numeros = [...new Set([1, total, actual - 1, actual, actual + 1])]
    .filter((pagina) => pagina >= 1 && pagina <= total)
    .sort((a, b) => a - b);

  const resultado = [];
  let anterior = 0;
  for (const pagina of numeros) {
    if (pagina - anterior > 1) resultado.push('...');
    resultado.push(pagina);
    anterior = pagina;
  }
  return resultado;
};

    const __plantilla = () => __html`<section class="app-pagina">
  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  ${__when(cargando(), () => __html`
    <p class="app-nota">Preparando punto de venta…</p>
  `, __when(!caja(), () => __html`
    <div class="card mb-2"><div class="card-body">
      <div class="alert alert-danger mb-0">No tienes una caja abierta para hoy. Abre una caja en <a href="/app/facturacion/cajas">Cajas</a> antes de facturar.</div>
    </div></div>
  `, () => __html`
    <div class="row">
      <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-2">
          <div class="card-body">
            <div class="row">
              <div class="col-lg-3 col-md-6 col-sm-12">
                <div class="input-group mb-3">
                  <div class="input-group-prepend"><button type="button" class="btn btn-outline-secondary">Cajero</button></div>
                  <input type="text" disabled .value=${usuario().nombre} class="form-control text-right" />
                </div>
                <div class="input-group mb-3">
                  <div class="input-group-prepend"><button type="button" class="btn btn-outline-secondary"># caja</button></div>
                  <input type="text" disabled .value=${caja().idcaja} class="form-control text-right" />
                </div>
                <div class="input-group mb-3">
                  <div class="input-group-prepend"><button type="button" @click=${abrirBuscarCliente} class="btn btn-outline-primary">Cliente</button></div>
                  <input type="text" disabled placeholder="Cliente" .value=${cliente().nombre} class="form-control text-right" />
                </div>
                <div class="input-group mb-3">
                  <div class="input-group-prepend"><label type="button" class="btn btn-outline-secondary">Fecha</label></div>
                  <input type="text" disabled .value=${(() => {
                    const fecha = new Date();
                    const dia = String(fecha.getDate()).padStart(2, '0');
                    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
                    return `${dia}-${mes}-${fecha.getFullYear()}`;
                  })()} class="form-control text-right" />
                </div>

                <div class="input-group mb-3">
                  <div class="input-group-prepend">
                    <span class="input-group-text"><input type="checkbox" ?checked=${descuentoActivo()} @change=${(e) => alternarDescuento(e.target.checked)} /></span>
                  </div>
                  <select ?disabled=${!descuentoActivo()} .value=${descuentoSeleccionado()} @change=${(e) => cambiarDescuento(e.target.value)} class="custom-select">
                    <option value="" disabled>Seleccione un descuento</option>
                    ${__repeat(descuentos(), (descuento, __indice) => descuento.iddescuento || descuento.id, (descuento, __indice) => __html`
                      <option .value=${String(descuento.descuento)}>${descuento.descripcion}</option>
                    `)}
                  </select>
                </div>
              </div>

              <div class="col-lg-4 col-md-6 col-sm-12">
                <div role="group" id="group_type_fac" class="btn-group">
                  <button type="button" @click=${() => cambiarTipo(1)} class=${[`btn`, (tipoVenta() === 1) ? 'btn-primary' : '', (tipoVenta() !== 1) ? 'btn-info' : ''].filter(Boolean).join(" ")}>Local</button>
                  <button type="button" @click=${() => cambiarTipo(2)} class=${[`btn`, (tipoVenta() === 2) ? 'btn-primary' : '', (tipoVenta() !== 2) ? 'btn-info' : ''].filter(Boolean).join(" ")}>Envio</button>
                  <button type="button" @click=${() => cambiarTipo(3)} class=${[`btn`, (tipoVenta() === 3) ? 'btn-primary' : '', (tipoVenta() !== 3) ? 'btn-info' : ''].filter(Boolean).join(" ")}>Apartado</button>
                  <div id="ckCambiosWrapper" class="custom-control custom-switch mt-2 ml-3">
                    <input type="checkbox" id="ckCambios" ?checked=${cambios()} @change=${(e) => setCambios(e.target.checked)} class="custom-control-input" />
                    <label for="ckCambios" class="custom-control-label">Cambio o devoluciones</label>
                  </div>
                  ${__when(tipoVenta() === 3, () => __html`
                    <div id="ckAbonoSwWrapper" class="custom-control custom-switch mt-2 ml-3">
                      <input type="checkbox" id="ckAbonoSw" ?checked=${abonoActivo()} @change=${(e) => alternarAbono(e.target.checked)} class="custom-control-input" />
                      <label for="ckAbonoSw" class="custom-control-label">Abono</label>
                    </div>
                  `)}
                </div>

                ${__when(tipoVenta() === 2, () => __html`
                  <div id="precioEnvioWrapper" style="max-width:300px" class="input-group mb-3 mt-3">
                    <div class="input-group-prepend"><label type="button" class="btn btn-outline-secondary">Precio Envio</label></div>
                    <input type="text" id="precioEnvio" .value=${montoEnvio()} @input=${(e) => setMontoEnvio(e.target.value)} class="form-control text-right" />
                  </div>
                `)}

                ${__when(tipoVenta() === 3 && abonoActivo(), () => __html`
                  <div id="apartadosWrapper" class="input-group mb-3 mt-3">
                    <div class="input-group-prepend">
                      <button data-factura="0" id="btnMakeAbono" type="button" @click=${abrirAbono} class="btn btn-outline-secondary">Apartados 👁</button>
                    </div>
                    <select id="apartadosSelect" .value=${apartadoSeleccionado() ? String(apartadoSeleccionado().consecutivo) : ''} @change=${(e) => seleccionarApartado(e.target.value)} class="custom-select">
                      <option value="" disabled>Seleccione un apartado</option>
                      ${__repeat(apartadosCliente(), (apartado, __indice) => apartado.consecutivo, (apartado, __indice) => __html`
                        <option .value=${String(apartado.consecutivo)}>
                          Fac# ${apartado.consecutivo} (Saldo: ${saldoApartado(apartado).toFixed(2)}) (Total:${apartado.total})
                        </option>
                      `)}
                    </select>
                  </div>
                `)}

                ${__when(cambios(), () => __html`
                  <div id="groupCambiosBtn" class="form-group p-2 pr-4 pt-3 mr-3 mt-3">
                    <div class="input-group mb-3">
                      <div class="input-group mb-3">
                        <div class="input-group-prepend mr-2">
                          <span id="btnCambios_fac" type="button" @click=${abrirCambios} class="btn btn-info">Devoluciones</span>
                        </div>
                        <input id="inputSearchFacSaldo" type="text" placeholder="# factura para cambio o devolucion" .value=${saldoBusqueda()} @input=${(e) => setSaldoBusqueda(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') consultarSaldo(); }} class="form-control p-3" />
                        <button id="resetSaldostatus" type="button" title="Cancelar uso de saldo" @click=${resetSaldo} class="btn btn-secondary">✖</button>
                      </div>
                    </div>

                    ${__when(saldoInfo(), () => __html`
                      <div class="input-group mb-3 hiddenSaldosInput">
                        <div class="input-group mb-3 col-6">
                          <div class="input-group-prepend mr-2"><span class="btn"><strong>Saldo Actual:</strong></span></div>
                          <input id="inputFacSaldoNow" type="text" .value=${saldoInfo().Saldo} disabled class="form-control p-3" />
                        </div>
                      </div>
                      <div class="input-group mb-3 hiddenSaldosInput">
                        <div class="input-group mb-3 col-6">
                          <div class="input-group-prepend mr-2"><span class="btn"><strong>Nuevo Saldo:</strong></span></div>
                          <input id="inputFacNewSaldoNow" type="text" .value=${nuevoSaldo().toFixed(2)} disabled class="form-control p-3" />
                        </div>
                      </div>
                    `)}
                  </div>
                `)}
              </div>

              <div class="col-lg-5 col-md-12 col-sm-12">
                <div style="max-height:150px" id="totalFactAmount" data-amount=${dinero(totalACobrar())} class="totalFactAmount">${dinero(totalACobrar())}</div>
              </div>
            </div>

            <hr />

            <div class="row">
              <div class="input-group mb-3 col-lg-6 col-md-6 col-sm-8">
                <div class="input-group-prepend">
                  <label type="button" @click=${abrirBuscarProducto} class="btn btn-outline-secondary">Buscar</label>
                </div>
                <input type="text" id="ScanCode" autocomplete="on" placeholder="Escanea o Digita el codigo" .value=${scanCode()} @input=${(e) => setScanCode(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') { e.preventDefault(); agregarPorCodigo(); } }} class="form-control" />
              </div>

              <div class="input-group mb-3 col-lg-6 col-md-6 col-sm-4">
                <button type="button" id="PrintFactBtn" @click=${abrirPago} class="btn btn-info">FACTURAR</button>
                <button type="button" id="rePrintFactBtn" @click=${abrirReimpresion} class="btn btn-primary ml-5"><i class="bi bi-printer-fill"></i> Reimprimir Fac</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-5">
      <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-3">
          <div class="card-body responsiveTableHeigth">
            <div class="table-responsive">
              <table class="table table-striped">
                <thead class="bg-primary text-white">
                  <tr>
                    <th scope="col">Codigo</th>
                    <th scope="col">Descripcion</th>
                    <th scope="col">Talla</th>
                    <th scope="col">IVA</th>
                    <th scope="col">Cantidad</th>
                    <th scope="col">Stock</th>
                    <th scope="col">Precio</th>
                    <th scope="col">Descuento</th>
                    <th scope="col">SubTotal</th>
                    <th scope="col">Total IVA</th>
                    <th scope="col"></th>
                  </tr>
                </thead>
                <tbody id="appendItemRowProduct">
                  ${__repeat(filas(), (fila, __indice) => fila.id, (fila, __indice) => __html`
                    <tr class="productRowFac">
                      <td scope="row">${fila.codigo}</td>
                      <td scope="row">
                        ${__when(fila.ofertaId, () => __html`(- OFERTA ${fila.ofertaId}-) `)}${fila.descripcion} | ${fila.marca}
                      </td>
                      <td scope="row">${fila.talla}</td>
                      <td scope="row">${fila.iva}</td>
                      <td scope="row">
                        <input type="number" min="1" style="width:43px;text-align:center" max=${fila.ofertaId ? '1' : undefined} ?disabled=${Boolean(fila.ofertaId)} .value=${String(fila.cantidad)} @change=${(e) => cambiarCantidad(fila.id, e.target.value)} class="cantInputFact" />
                      </td>
                      <td scope="row">${fila.stock}</td>
                      <td scope="row">${numeroTexto(fila.precio)}</td>
                      <td scope="row" title=${fila.descuentoDescripcion}>
                        ${fila.descuento == null || fila.descuento == 0 ? 'N/A' : `${fila.descuento}%`}
                      </td>
                      <td scope="row">${numeroTexto(subtotalFila(fila))}</td>
                      <td scope="row">${numeroTexto(totalFila(fila))}</td>
                      <td scope="row">
                        <button type="button" @click=${() => quitarFila(fila.id)} class="btn btn-danger btn-sm">X</button>
                      </td>
                    </tr>
                  `)}
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer bg-transparent">
            <h3>Cantidad de Lineas: ${lineas()}</h3>
          </div>
        </div>
      </div>
    </div>
  `))}
</section>

${__when(modalProducto(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Buscar producto" class="app-modal app-modal-ancho app-modal-buscarproducto">
      <header class="app-modal-cabecera">
        <h2>Buscar Producto por descripcion</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalProducto(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div class="input-group mb-3">
          <div class="input-group-prepend"><label type="button" @click=${() => productos(busquedaProducto(), 1)} class="btn btn-outline-secondary">Buscar</label></div>
          <input type="text" placeholder="Buscar producto" autofocus .value=${busquedaProducto()} @input=${(e) => setBusquedaProducto(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') productos(busquedaProducto(), 1); }} class="form-control" />
        </div>

        ${__when(buscandoProducto(), () => __html`
          <p class="app-nota">Buscando…</p>
        `, () => __html`
          <div class="row p-2">
            ${__repeat(resultadosProducto(), (producto, __indice) => producto.idproducto, (producto, __indice) => __html`
              <div class="col-6">
                <div style="width:100%;cursor:pointer" @click=${() => seleccionarProducto(producto)} class="card mb-3">
                  <div class="row no-gutters">
                    <div class="col-md-4 cardImgBody">
                      <img src=${producto.imagen || '/public/assets/img/not-found.png'} alt=${producto.descripcion} class="card-img" />
                    </div>
                    <div class="col-md-8">
                      <div class="card-body">
                        <h6 class="card-title">${producto.descripcion}</h6>
                        <p style=${numero(producto.precio_venta) < 1 ? 'color:red' : ''} class="card-text">
                          ₡ ${numeroTexto(producto.precio_venta)} | Stock: ${producto.stock}
                        </p>
                        <p class="card-text"><span class="mr-2">▮▮▮▮</span>${producto.codigo}</p>
                        <p class="card-text"><small>Marca: ${producto.marca} | Categoria: ${producto.categoria} | Talla: ${producto.talla}</small></p>
                        <p class="card-text"><small>Estado: ${Number(producto.estado) === 1 ? 'Activo' : 'Inactivo'}</small></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            `)}
          </div>

          ${__when(paginasProducto() > 0, () => __html`
          <div class="app-paginacion">
            <button type="button" ?disabled=${paginaProducto() <= 1} @click=${() => recargarPaginaProducto(paginaProducto() - 1)} class="btn btn-outline-secondary btn-sm">‹</button>
            ${__repeat(paginasNumeradas(paginaProducto(), paginasProducto()), (numeroPagina, __indice) => numeroPagina, (numeroPagina, __indice) => __html`
              ${__when(numeroPagina === '...', () => __html`
                <span>…</span>
              `, () => __html`
                <button type="button" @click=${() => recargarPaginaProducto(numeroPagina)} class=${[`btn btn-sm`, (numeroPagina === paginaProducto()) ? 'btn-primary' : '', (numeroPagina !== paginaProducto()) ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>${numeroPagina}</button>
              `)}
            `)}
            <button type="button" ?disabled=${paginaProducto() >= paginasProducto()} @click=${() => recargarPaginaProducto(paginaProducto() + 1)} class="btn btn-outline-secondary btn-sm">›</button>
          </div>
        `)}
        `)}
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalProducto(false)} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalCliente(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Buscar cliente" class="app-modal app-modal-ancho app-modal-buscarcliente">
      <header class="app-modal-cabecera">
        <h2>Buscar Cliente</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalCliente(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div class="input-group mb-3">
          <div class="input-group-prepend"><label type="button" @click=${() => clientes(busquedaCliente(), 1)} class="btn btn-outline-secondary">Buscar</label></div>
          <input type="text" placeholder="Buscar Cliente" autofocus .value=${busquedaCliente()} @input=${(e) => setBusquedaCliente(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') clientes(busquedaCliente(), 1); }} class="form-control" />
        </div>

        ${__when(buscandoCliente(), () => __html`
          <p class="app-nota">Buscando…</p>
        `, () => __html`
          <div class="row p-2">
            ${__repeat(resultadosCliente(), (resultado, __indice) => resultado.idcliente, (resultado, __indice) => __html`
              <div class="col-6">
                <div style="width:100%;cursor:pointer" @click=${() => seleccionarCliente(resultado)} class="card mb-2">
                  <div class="card-body">
                    <h5 class="card-title">${resultado.nombre}</h5>
                    <p class="card-text">${resultado.email}</p>
                    <p class="card-text"><strong>Tel: </strong>${resultado.telefono}</p>
                  </div>
                </div>
              </div>
            `)}
          </div>

          ${__when(paginasCliente() > 0, () => __html`
          <div class="app-paginacion">
            <button type="button" ?disabled=${paginaCliente() <= 1} @click=${() => recargarPaginaCliente(paginaCliente() - 1)} class="btn btn-outline-secondary btn-sm">‹</button>
            ${__repeat(paginasNumeradas(paginaCliente(), paginasCliente()), (numeroPagina, __indice) => numeroPagina, (numeroPagina, __indice) => __html`
              ${__when(numeroPagina === '...', () => __html`
                <span>…</span>
              `, () => __html`
                <button type="button" @click=${() => recargarPaginaCliente(numeroPagina)} class=${[`btn btn-sm`, (numeroPagina === paginaCliente()) ? 'btn-primary' : '', (numeroPagina !== paginaCliente()) ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>${numeroPagina}</button>
              `)}
            `)}
            <button type="button" ?disabled=${paginaCliente() >= paginasCliente()} @click=${() => recargarPaginaCliente(paginaCliente() + 1)} class="btn btn-outline-secondary btn-sm">›</button>
          </div>
        `)}
        `)}
      </div>
      <footer style="justify-content:space-between" class="app-modal-pie">
        <button type="button" @click=${abrirNuevoCliente} class="btn btn-info btn-sm">Agregar Nuevo Cliente</button>
        <button type="button" @click=${() => setModalCliente(false)} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalPago(), () => __html`
  <div class="app-modal-fondo">
    <div style="max-width:800px;width:800px" role="dialog" aria-modal="true" aria-label="Método de pago" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Metodo de Pago | Monto a pagar: <span style="color:#0b5ed7;font-weight:700">${dinero(montoAbonoInicial())}</span></h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalPago(false)} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" id="MultiTipoPagoFact" ?checked=${multiPago()} @change=${(e) => aplicarModoPagoMultiple(e.target.checked)} class="custom-control-input" />
          <label for="MultiTipoPagoFact" class="custom-control-label">Habilitar Seleccion Multiple</label>
        </div>

        ${__when(tipoVenta() === 2, () => __html`
          <div class="custom-control custom-switch mb-3 ml-2">
            <input type="checkbox" id="pagoContraEntrega" ?checked=${contraEntrega()} @change=${(e) => setContraEntrega(e.target.checked)} class="custom-control-input" />
            <label for="pagoContraEntrega" class="custom-control-label">Pago Contra Entrega</label>
          </div>
        `)}

        ${__repeat([['efectivo', 'Efectivo'], ['tarjeta', 'Tarjeta'], ['transferencia', 'Transferencia']], ([nombre, etiqueta]) => nombre, ([nombre, etiqueta]) => __html`
          <div class="card mb-2">
            <div @click=${(evento) => {
                   if (evento.target.closest('input, label, select, button')) return;
                   if (multiPago()) alternarSwitchMetodo(nombre);
                   else seleccionarMetodo(nombre);
                 }} class=${[`cardHeaderSwitch`, (metodos()[nombre].activo) ? 'selectedMethodPay' : ''].filter(Boolean).join(" ")}>
              <h5>${etiqueta}</h5>
              <div class="inputGroupFact">
                <input type="radio" name="tipoVenta" ?checked=${metodos()[nombre].activo} style=${multiPago() ? 'display:none' : 'display:block'} @change=${() => seleccionarMetodo(nombre)} class="fact_rbRadiosBtns" />
                <div style=${multiPago() ? 'display:block' : 'display:none'} class="custom-control custom-switch fact_switchBtns">
                  <input type="checkbox" id=${`multi_${nombre}`} ?checked=${metodos()[nombre].activo} @change=${() => alternarSwitchMetodo(nombre)} class="custom-control-input" />
                  <label for=${`multi_${nombre}`} class="custom-control-label"></label>
                </div>
              </div>
            </div>
            <div class="card-body">
              <div class="row">
                ${__when(nombre === 'efectivo', () => __html`
                  <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
                    <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
                    <input type="text" .value=${metodos()[nombre].monto} ?disabled=${!multiPago() && tipoVenta() !== 3} @input=${(e) => actualizarMetodo(nombre, 'monto', e.target.value)} class="form-control lbMontoToPay" />
                  </div>
                `, __when(nombre === 'tarjeta', () => __html`
                  <div class="col-12">
                    <label for="addNewTarjeta">Añadir mas tarjetas</label>
                    <button id="addNewTarjeta" type="button" @click=${agregarTarjetaExtra} class="btn btn-warning btn-sm ml-2">+</button>
                  </div>
                  <div class="input-group mb-3 mt-3 col-lg-5 col-md-5 col-sm-11">
                    <div class="input-group-prepend"><span class="input-group-text"># Tarjeta</span></div>
                    <input type="text" maxlength="4" placeholder="Ultimos 4 Digitos" .value=${metodos()[nombre].tarjeta} @input=${(e) => actualizarMetodo('tarjeta', 'tarjeta', e.target.value)} class="form-control" />
                  </div>
                  <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
                    <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
                    <input type="text" .value=${metodos()[nombre].monto} ?disabled=${!multiPago() && tipoVenta() !== 3} @input=${(e) => actualizarMetodo(nombre, 'monto', e.target.value)} class="form-control lbMontoToPay" />
                  </div>
                    ${__repeat(tarjetasExtra(), (tarjetaExtra, indice) => indice, (tarjetaExtra, indice) => __html`
                      <div class="row">
                        <div class="input-group mb-2 mt-2 col-lg-5 col-md-5 col-sm-11">
                          <div class="input-group-prepend"><span class="input-group-text"># Tarjeta</span></div>
                          <input type="text" maxlength="4" placeholder="Ultimos 4 Digitos" .value=${tarjetaExtra.tarjeta} @input=${(e) => actualizarTarjetaExtra(indice, 'tarjeta', e.target.value)} class="form-control" />
                        </div>
                        <div class="input-group mb-2 mt-2 col-lg-6 col-md-6 col-sm-12">
                          <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
                          <input type="text" .value=${tarjetaExtra.monto} @input=${(e) => actualizarTarjetaExtra(indice, 'monto', e.target.value)} class="form-control" />
                        </div>
                        <div class="col-1 mt-2">
                          <button type="button" @click=${() => quitarTarjetaExtra(indice)} class="btn btn-danger btn-sm">X</button>
                        </div>
                      </div>
                    `)}
                  </div>
                `, () => __html`
                  <div class="input-group mb-3 mt-3 col-lg-3 col-md-6 col-sm-12">
                    <div class="input-group-prepend"><label class="input-group-text">Banco</label></div>
                    <select .value=${metodos()[nombre].banco} @change=${(e) => actualizarMetodo('transferencia', 'banco', e.target.value)} class="custom-select">
                      <option value="0">Seleccione</option>
                      <option value="1">BCR</option>
                      <option value="2">BNCR</option>
                      <option value="3">BAC</option>
                    </select>
                  </div>
                  <div class="input-group mb-3 mt-3 col-lg-4 col-md-6 col-sm-12">
                    <div class="input-group-prepend"><span class="input-group-text"># Referencia</span></div>
                    <input type="text" .value=${metodos()[nombre].referencia} @input=${(e) => actualizarMetodo('transferencia', 'referencia', e.target.value)} class="form-control" />
                  </div>
                  <div class="input-group mb-3 mt-3 col-lg-4 col-md-6 col-sm-12">
                    <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
                    <input type="text" .value=${metodos()[nombre].monto} ?disabled=${!multiPago() && tipoVenta() !== 3} @input=${(e) => actualizarMetodo(nombre, 'monto', e.target.value)} class="form-control lbMontoToPay" />
                  </div>
                `))}
              </div>
            </div>
          </div>
        `)}

        ${__when(errorPago(), () => __html`
          <div class="alert alert-danger">${errorPago()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <div style="margin-right:auto" class="custom-control custom-switch">
          <input type="checkbox" id="SendFactBoolean" ?checked=${imprimir()} @change=${(e) => setImprimir(e.target.checked)} class="custom-control-input" />
          <label for="SendFactBoolean" class="custom-control-label">Imprimir</label>
        </div>
        <button type="button" @click=${generarVenta} ?disabled=${guardando()} class="btn btn-lg btn-info">
          ${guardando() ? 'Generando…' : 'Generar Venta'}
        </button>
        <button type="button" @click=${() => setModalPago(false)} class="btn btn-lg btn-secondary">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalReimpresion(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Reimpresión de facturas" class="app-modal app-modal-ancho app-modal-reimpresion app-reimpresion">
      <header class="app-modal-cabecera">
        <h2>Reimpresion de facturas</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalReimpresion(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div @click=${alClicReimpresion} class="input-group mb-3">
          <div class="input-group-prepend"><label type="button" @click=${buscarReimpresion} class="btn btn-outline-secondary">Buscar</label></div>
          <input type="text" placeholder="Buscar por # de Factura" .value=${busquedaReimpresion()} @input=${(e) => setBusquedaReimpresion(e.target.value)} @keydown=${(e) => buscarReimpresion(e)} class="form-control" />
        </div>
        <div class="alert alert-warning">Solo mostraran facturas de venta local y envios relacionadas al usuario actual, recibos de abonos o apartados no estan disponibles</div>
        <div @click=${alClicReimpresion} class="row p-2">
          ${__unsafeHTML(reimpresionHtml())}
        </div>
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalReimpresion(false)} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalNuevoCliente(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Nuevo cliente" class="app-modal app-modal-nuevocliente">
      <header class="app-modal-cabecera">
        <h2>Nuevo cliente</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalNuevoCliente(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Nombre</span></div>
          <input type="text" .value=${nuevoCliente().nombre} @input=${(e) => actualizarNuevoCliente('nombre', e.target.value)} class="form-control p-3" />
          <div class="input-group-append"><span style="color:#dc3545;border:0;background:transparent" class="input-group-text">*</span></div>
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Cedula</span></div>
          <input type="text" .value=${nuevoCliente().cedula} @input=${(e) => actualizarNuevoCliente('cedula', e.target.value)} class="form-control p-3" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Telefono</span></div>
          <input type="text" .value=${nuevoCliente().tel} @input=${(e) => actualizarNuevoCliente('tel', e.target.value)} class="form-control p-3" />
          <div class="input-group-append"><span style="color:#dc3545;border:0;background:transparent" class="input-group-text">*</span></div>
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Correo</span></div>
          <input type="text" .value=${nuevoCliente().email} @input=${(e) => actualizarNuevoCliente('email', e.target.value)} class="form-control p-3" />
        </div>
        <div class="input-group mb-3">
          <div class="input-group-prepend"><span class="input-group-text">Direccion</span></div>
          <input type="text" .value=${nuevoCliente().direccion} @input=${(e) => actualizarNuevoCliente('direccion', e.target.value)} class="form-control p-3" />
        </div>
        <div class="input-group mb-3">
          <input type="text" placeholder="Direccion..." .value=${nuevoCliente().direccion2} @input=${(e) => actualizarNuevoCliente('direccion2', e.target.value)} class="form-control p-3" />
        </div>
        ${__when(errorNuevoCliente(), () => __html`
          <div class="alert alert-danger">${errorNuevoCliente()}</div>
        `)}
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalNuevoCliente(false)} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardarNuevoCliente} class="btn btn-primary btn-sm">Agregar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalCambios(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Devoluciones y cambios" class="app-modal app-modal-ancho app-modal-devoluciones">
      <header class="app-modal-cabecera">
        <h2>Devoluciones/Cambios por factura</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalCambios(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div class="input-group mb-3">
          <div class="input-group-prepend"><label type="button" @click=${consultarCambio} class="btn btn-outline-secondary">Buscar</label></div>
          <input type="text" placeholder="Buscar Factura" .value=${busquedaCambio()} @input=${(e) => setBusquedaCambio(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') consultarCambio(); }} class="form-control" />
        </div>

        <div class="alert alert-primary d-flex justify-content-between">
          <div class="col-4"><strong>Fecha Venta:</strong> ${facturaCambio() ? facturaCambio().fechaFormat || '' : ''}</div>
          <div class="col-4"><strong>Saldo:</strong> ${facturaCambio() && facturaCambio().hasDevolution ? facturaCambio().devolucion_details?.Saldo : '0.00'}</div>
          <div class="col-4"><strong>Fecha Max. Devol.:</strong> ${facturaCambio() ? facturaCambio().fecha_final || '' : ''}</div>
        </div>

        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>Codigo</th>
                <th>Descripcion</th>
                <th>Cant</th>
                <th>Precio</th>
                <th>Desc.</th>
                <th>IVA</th>
                <th>Total</th>
                <th>Cant. Cambio</th>
                <th>Seleccionar</th>
                <th>Monto</th>
              </tr>
            </thead>
            <tbody>
              ${__repeat(((facturaCambio() && facturaCambio().details) || []), (detalle, __indice) => detalle.idproducto, (detalle, __indice) => __html`
                <tr>
                  <td class="align-middle">${detalle.codigo}</td>
                  <td class="align-middle">${detalle.descripcion_short || detalle.descripcion}</td>
                  <td class="align-middle">${detalle.cantidad}</td>
                  <td class="align-middle">${numeroTexto(detalle.precio)}</td>
                  <td class="align-middle">${detalle.descuento}</td>
                  <td class="align-middle">${detalle.iva}</td>
                  <td class="align-middle">${numeroTexto(detalle.total)}</td>
                  <td class="align-middle">
                    <input type="number" style="width:90px" min="1" max=${detalle.cantidad} .value=${String(seleccionDeCambio(detalle.idproducto).cantidad)} @input=${(e) => actualizarCambio(detalle, 'cantidad', e.target.value)} class="form-control" />
                  </td>
                  <td class="align-middle text-center">
                    <input type="checkbox" ?checked=${seleccionDeCambio(detalle.idproducto).seleccionado} @change=${() => alternarCambio(detalle)} />
                  </td>
                  <td class="align-middle">
                    <input type="text" style="width:110px" .value=${seleccionDeCambio(detalle.idproducto).monto} @input=${(e) => actualizarCambio(detalle, 'monto', e.target.value)} class="form-control" />
                  </td>
                </tr>
              `)}
            </tbody>
          </table>
        </div>

        <div class="mt-2"><strong>Total Nuevo Saldo: </strong>${totalNuevoSaldoCambio()}</div>
      </div>
      <footer style="justify-content:space-between" class="app-modal-pie">
        <button type="button" @click=${() => setModalCambios(false)} class="btn btn-secondary btn-sm">Cerrar</button>
        <button type="button" @click=${aplicarCambio} ?disabled=${aplicandoCambio() || !facturaCambio()} class="btn btn-primary btn-sm">
          ${aplicandoCambio() ? 'Aplicando…' : 'Aplicar'}
        </button>
      </footer>
    </div>
  </div>
`)}

${__when(modalAbono() && apartadoSeleccionado(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Abonar apartado" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Factura#: ${apartadoSeleccionado().consecutivo}</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalAbono(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        <div class="alert alert-primary">
          <strong>Total factura: </strong> ₡${dinero(apartadoSeleccionado().total)} |
          <strong>Total Abonado: </strong> ₡${dinero(apartadoSeleccionado().abonado)} |
          <strong>Saldo Pendiente: </strong> ₡${dinero(saldoApartado(apartadoSeleccionado()))}<br />
          <strong>Fecha Inicio: </strong> ${apartadoSeleccionado().fecha} |
          <strong>Fecha Final: </strong> ${apartadoSeleccionado().fecha_final}
        </div>

        <h4>Productos</h4>
        <div style="width:100%" class="card mb-5">
          <ul class="list-group list-group-flush">
            ${__repeat(productosAbono(), (producto, __indice) => producto.idproducto, (producto, __indice) => __html`
              <li class="list-group-item">
                ${String(producto.descripcion_short || '').toUpperCase()} |
                <strong class="text-primary">Precio:</strong> ${numeroTexto(producto.precio)}
                ${__when(numero(producto.iva) > 0, () => __html` | <strong class="text-primary">IVA:</strong> ${producto.iva}`)}
                | <strong class="text-primary">Cant:</strong> ${producto.cantidad}
                | <strong class="text-primary">Total:</strong> ${numeroTexto(producto.total)}
              </li>
            `)}
          </ul>
        </div>

        <div class="card">
          <div class="cardHeaderAbono selectedMethodPayAbono"><h5>Efectivo</h5></div>
          <div class="card-body">
            <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
              <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
              <input type="text" .value=${formAbono().efectivo} @input=${(e) => actualizarFormAbono('efectivo', e.target.value)} class="form-control abonoMontosModal" />
            </div>
          </div>
        </div>

        <div class="card">
          <div class="cardHeaderAbono selectedMethodPayAbono"><h5>Tarjeta</h5></div>
          <div class="card-body">
            <div class="input-group mb-3 mt-3 col-lg-5 col-md-5 col-sm-11">
              <div class="input-group-prepend"><span class="input-group-text"># Tarjeta</span></div>
              <input type="text" maxlength="4" placeholder="Ultimos 4 Digitos" .value=${formAbono().tarjetaNumero} @input=${(e) => actualizarFormAbono('tarjetaNumero', e.target.value)} class="form-control" />
            </div>
            <div class="input-group mb-3 mt-3 col-lg-6 col-md-6 col-sm-12">
              <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
              <input type="text" .value=${formAbono().tarjeta} @input=${(e) => actualizarFormAbono('tarjeta', e.target.value)} class="form-control abonoMontosModal" />
            </div>
          </div>
        </div>

        <div class="card">
          <div class="cardHeaderAbono selectedMethodPayAbono"><h5>Transferencia</h5></div>
          <div class="card-body">
            <div class="input-group mb-3 mt-3 col-lg-3 col-md-6 col-sm-12">
              <div class="input-group-prepend"><label class="input-group-text">Banco</label></div>
              <select .value=${formAbono().banco} @change=${(e) => actualizarFormAbono('banco', e.target.value)} class="custom-select">
                <option value="0">Seleccione</option>
                <option value="1">BCR</option>
                <option value="2">BNCR</option>
                <option value="3">BAC</option>
              </select>
            </div>
            <div class="input-group mb-3 mt-3 col-lg-4 col-md-6 col-sm-12">
              <div class="input-group-prepend"><span class="input-group-text"># Referencia</span></div>
              <input type="text" .value=${formAbono().referencia} @input=${(e) => actualizarFormAbono('referencia', e.target.value)} class="form-control" />
            </div>
            <div class="input-group mb-3 mt-3 col-lg-4 col-md-6 col-sm-12">
              <div class="input-group-prepend"><span class="input-group-text">Monto</span></div>
              <input type="text" .value=${formAbono().transferencia} @input=${(e) => actualizarFormAbono('transferencia', e.target.value)} class="form-control abonoMontosModal" />
            </div>
          </div>
        </div>

        ${__when(errorAbono(), () => __html`
          <div class="alert alert-danger">${errorAbono()}</div>
        `)}
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalAbono(false)} ?disabled=${guardandoAbono()} class="btn btn-secondary btn-sm">Cerrar</button>
        <button type="button" @click=${enviarAbono} ?disabled=${guardandoAbono()} class="btn btn-primary btn-sm">
          ${guardandoAbono() ? 'Abonando…' : 'Abonar'}
        </button>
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
