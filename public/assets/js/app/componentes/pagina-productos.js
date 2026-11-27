/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-productos.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm } from '/js/lumi/index.js';
import '/js/app/componentes/productos-tabla.js';

__defineComponent("pagina-productos", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeEliminar = permisos.includes('inv_eliminar');
const puedeCrear = permisos.includes('inv_crear');

const [catalogos, setCatalogos] = signal({
  db: '',
  dbName: '',
  categorias: [],
  categoriasPrecio: [],
  tallas: [],
  descuentos: [],
  ofertas: [],
});

const [modal, setModal] = signal(null); // 'nuevo' | 'editar' | 'imagenes'
const [productoId, setProductoId] = signal('');
const [productoTitulo, setProductoTitulo] = signal('');
const [imagenes, setImagenes] = signal([]);
const [guardando, setGuardando] = signal(false);
const [archivosImagen, setArchivosImagen] = signal([]);
const [imagenesActuales, setImagenesActuales] = signal([]);
const [imagenesEliminadas, setImagenesEliminadas] = signal([]);
const [codigoGenerando, setCodigoGenerando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const form = createForm(
  {
    descripcion: '',
    descripcion_short: '',
    marca: '',
    estilo: '',
    categoria: '0',
    categoriaPrecio: '0',
    talla: '0',
    descuento: '0',
    idOferta: '0',
    ivaValor: '0',
    iva: false,
    codigoBarras: '',
    estado: true,
  },
  {
    descripcion: (valor) => (valor && valor.trim() ? '' : 'La descripción es obligatoria'),
    descripcion_short: (valor) => (valor && valor.trim() ? '' : 'La descripción corta es obligatoria'),
    marca: (valor) => (valor && valor.trim() ? '' : 'La marca es obligatoria'),
    estilo: (valor) => (valor && valor.trim() ? '' : 'El estilo es obligatorio'),
    codigoBarras: (valor) => (valor && valor.trim() ? '' : 'El código de barras es obligatorio'),
  }
);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

fetch('/inventario/catalogos.json', { headers: { Accept: 'application/json' } })
  .then((respuesta) => respuesta.json())
  .then((datos) => setCatalogos(datos))
  .catch(() => mostrarAviso('No se pudieron cargar los catálogos de productos'));

const cerrar = () => {
  if (guardando()) return;
  setModal(null);
};

const alFondo = (evento) => {
  if (evento.target === evento.currentTarget) cerrar();
};

const abrirNuevo = () => {
  form.reset();
  setErrorGuardar('');
  setArchivosImagen([]);
  setImagenesActuales([]);
  setImagenesEliminadas([]);
  setModal('nuevo');
};

const agregarArchivos = (evento) => setArchivosImagen([...(evento.target.files || [])]);

const quitarImagenActual = (url) => {
  setImagenesActuales(imagenesActuales().filter((imagen) => imagen !== url));
  setImagenesEliminadas([...new Set([...imagenesEliminadas(), url])]);
};

const generarCodigoBarras = async () => {
  setCodigoGenerando(true);
  try {
    const respuesta = await fetch('/inventario/generar/codigobarras', { method: 'POST' });
    const datos = await respuesta.json();
    if (datos && datos.codigo) {
      form.reset({ ...form.values, codigoBarras: String(datos.codigo) });
      form.blur('codigoBarras');
    } else {
      setErrorGuardar('No se pudo generar el código de barras');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al generar el código');
  } finally {
    setCodigoGenerando(false);
  }
};

const abrirEditar = async (evento) => {
  const producto = evento.detail;
  if (!producto) return;

  setProductoId(producto.idproducto);
  setProductoTitulo(producto.descripcion || '');
  setErrorGuardar('');
  setArchivosImagen([]);
  setImagenesActuales([]);
  setImagenesEliminadas([]);
  setModal('editar');

  try {
    const cuerpo = new FormData();
    cuerpo.append('idproducto', producto.idproducto);
    const respuesta = await fetch('/inventario/getProductById', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const encontrado = Array.isArray(datos.data) ? datos.data[0] || {} : datos.data || {};
    setImagenesActuales(
      String(encontrado.image_url || '')
        .split(',')
        .map((url) => url.trim())
        .filter(Boolean)
    );

    form.reset({
      descripcion: String(encontrado.descripcion || '').trim(),
      descripcion_short: String(encontrado.descripcion_short || '').trim(),
      marca: String(encontrado.marca || '').trim(),
      estilo: String(encontrado.estilo || '').trim(),
      categoria: String(encontrado.idcategoria || '0'),
      categoriaPrecio: String(encontrado.categoriaPrecio || '0'),
      talla: String(encontrado.idtalla || '0'),
      descuento: String(encontrado.iddescuento || '0'),
      idOferta: String(encontrado.idOferta || '0'),
      ivaValor: String(encontrado.iva || '0'),
      iva: Number(encontrado.activado_iva) === 1,
      codigoBarras: String(encontrado.codigo || ''),
      estado: Number(encontrado.estado) === 1,
    });
  } catch (error) {
    setErrorGuardar('No se pudo cargar el producto');
  }
};

const abrirImagenes = (evento) => {
  const producto = evento.detail;
  if (!producto) return;

  const urls = String(producto.image_url || '')
    .split(',')
    .map((url) => url.trim())
    .filter(Boolean);

  setProductoTitulo(producto.descripcion || '');
  setImagenes(urls);
  setModal('imagenes');
};

const CLAVE_COLA_ETIQUETAS = 'lumi:etiquetas';

const leerColaEtiquetas = () => {
  try {
    const cola = JSON.parse(localStorage.getItem(CLAVE_COLA_ETIQUETAS) || '[]');
    return Array.isArray(cola) ? cola : [];
  } catch (error) {
    return [];
  }
};

/** Igual que el legacy: el botón de la tabla agrega el producto a la cola de impresión. */
const imprimir = (evento) => {
  const producto = evento && evento.detail ? evento.detail : evento;
  if (!producto || !producto.codigo) {
    location.assign('/app/inventario/etiquetas');
    return;
  }

  const cola = leerColaEtiquetas();
  if (cola.some((item) => String(item.codigo) === String(producto.codigo))) {
    mostrarAviso('Ese producto ya está en la cola de impresión');
    return;
  }

  cola.push({
    codigo: String(producto.codigo),
    producto: String(producto.descripcion || ''),
    precio: Number(producto.precio_venta || 0),
    estilo: String(producto.estilo || ''),
    talla: String(producto.talla || ''),
    cantidad: 1,
  });
  localStorage.setItem(CLAVE_COLA_ETIQUETAS, JSON.stringify(cola));
  mostrarAviso(`${producto.codigo} - ${producto.descripcion || ''} agregado a la cola de impresión`);
};

const irEtiquetas = () => location.assign('/app/inventario/etiquetas');

const guardar = async () => {
  if (!form.validate()) return;
  if (form.values.iva && Number(form.values.ivaValor) <= 0) {
    setErrorGuardar('Si el IVA está activo, el IVA % debe ser mayor a cero');
    return;
  }

  const valores = { ...form.values };
  const editando = modal() === 'editar';
  const catalogo = catalogos();
  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('descripcion', valores.descripcion);
    cuerpo.append('descripcion_short', valores.descripcion_short);
    cuerpo.append('marca', valores.marca);
    cuerpo.append('estilo', valores.estilo);
    cuerpo.append('codigoBarras', valores.codigoBarras);
    cuerpo.append('iva_valor', valores.ivaValor);
    if (valores.iva) cuerpo.append('iva', '1');
    if (valores.estado) cuerpo.append('estado', '1');

    for (const archivo of archivosImagen()) cuerpo.append('file[]', archivo);

    let url = '/inventario/addproduct';

    if (editando) {
      url = '/inventario/updateProduct';
      cuerpo.append('idproducto', productoId());
      cuerpo.append('categoria', valores.categoria);
      cuerpo.append('categoriaPrecio', valores.categoriaPrecio);
      cuerpo.append('talla', valores.talla);
      cuerpo.append('descuento', valores.descuento);
      cuerpo.append('idOferta', valores.idOferta);
      cuerpo.append('urlsToDelete', imagenesEliminadas().join(','));
    } else {
      const db = catalogo.dbName || '';
      cuerpo.append('dbs', db);
      cuerpo.append('combos', `${db},${valores.categoria},${valores.categoriaPrecio},${valores.talla}`);
      cuerpo.append('urls', '');
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos.error === 0 || String(datos.error) === '00000') {
      setModal(null);
      mostrarAviso(editando ? 'Producto actualizado' : 'Producto agregado');
      window.dispatchEvent(new CustomEvent('productos:actualizados'));
    } else {
      setErrorGuardar(datos.msg || 'No se pudo guardar el producto');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  } finally {
    setGuardando(false);
  }
};

/* ============================ traslados de inventario ============================ */

const [modalTraslado, setModalTraslado] = signal(false);
const [tabTraslado, setTabTraslado] = signal('lista');
const [tiendasTraslado, setTiendasTraslado] = signal([]);
const [listaTrasladosHtml, setListaTrasladosHtml] = signal('');
const [detalleTrasladoHtml, setDetalleTrasladoHtml] = signal('');
const [modalDetalleTraslado, setModalDetalleTraslado] = signal(false);
const [comentarioTraslado, setComentarioTraslado] = signal('');
const [tiendaTraslado, setTiendaTraslado] = signal('0');
const [filasTraslado, setFilasTraslado] = signal([]);
const [avisoTraslado, setAvisoTraslado] = signal('');
const [creandoTraslado, setCreandoTraslado] = signal(false);

const abrirTraslado = () => {
  setModalTraslado(true);
  setTabTraslado('lista');
  setComentarioTraslado('');
  setTiendaTraslado('0');
  setFilasTraslado([]);
  setAvisoTraslado('');
  setDetalleTrasladoHtml('');
  cargarTiendasTraslado();
  cargarTraslados();
};

const cargarTiendasTraslado = async () => {
  try {
    const respuesta = await fetch('/inventario/tiendas.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setTiendasTraslado(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    setAvisoTraslado('No se pudieron cargar las tiendas');
  }
};

const tablaTrasladosHtml = () =>
  '<table class="table"><thead><tr>' +
  '<th class="text-center">Id traslado</th><th>Tipo traslado</th><th>Tienda origen</th>' +
  '<th>Tienda a trasladar</th><th class="text-center">Fecha</th>' +
  '<th class="text-center">Estado</th><th class="text-center">Acción</th>' +
  '</tr></thead><tbody>' + listaTrasladosHtml() + '</tbody></table>';

const cargarTraslados = async () => {
  try {
    const respuesta = await fetch('/inventario/gettraslado', { method: 'POST' });
    setListaTrasladosHtml(await respuesta.text());
  } catch (error) {
    setAvisoTraslado('No se pudo cargar la lista de traslados');
  }
};

const alClicTraslados = async (evento) => {
  const accion = evento.target.closest
    ? evento.target.closest('.seeTrasladoDetalle, .acceptTrasladoOrDevolution, .cancelarTrasladoBtn, .devolucionTrasladoBtn')
    : null;
  if (!accion) return;

  const id = accion.dataset.id;
  try {
    if (accion.classList.contains('seeTrasladoDetalle')) {
      const cuerpo = new FormData();
      cuerpo.append('id', id);
      const respuesta = await fetch('/inventario/getTrasladobyId', { method: 'POST', body: cuerpo });
      setDetalleTrasladoHtml(await respuesta.text());
      setModalDetalleTraslado(true);
      return;
    }

    const oculto = document.getElementById(`id_traslado_items${id}`);
    const cuerpo = new FormData();
    cuerpo.append('id', id);
    cuerpo.append('dbOrigen', accion.dataset.dborigen);
    cuerpo.append('dbTraslado', accion.dataset.dbtraslado);
    cuerpo.append('codigos', oculto ? oculto.value : '');

    let url = '/inventario/acceptTraslado';
    if (accion.classList.contains('cancelarTrasladoBtn')) url = '/inventario/cancelarTraslado';
    if (accion.classList.contains('devolucionTrasladoBtn')) url = '/inventario/devolucionTrasladoBtn';

    await fetch(url, { method: 'POST', body: cuerpo });
    await cargarTraslados();
    setAvisoTraslado('Traslado actualizado');
  } catch (error) {
    setAvisoTraslado('No se pudo actualizar el traslado');
  }
};

const buscarProductoTraslado = async (evento) => {
  if (evento && evento.key && evento.key !== 'Enter') return;
  const input = document.getElementById('searchProductTrasladoAdd');
  const codigo = input ? input.value.trim() : '';
  if (!codigo) {
    setAvisoTraslado('Debes ingresar el código de un producto');
    return;
  }
  input.value = '';

  try {
    const cuerpo = new FormData();
    cuerpo.append('codigo', codigo);
    const respuesta = await fetch('/inventario/addtableProduct/getproductTraslado', { method: 'POST', body: cuerpo });
    const html = await respuesta.text();

    if (!html || html.trim() === '0') {
      setAvisoTraslado('No se encontró el código de producto');
      return;
    }

    // El server devuelve solo la fila (<tr>), hay que envolverla para que el parser no la descarte.
    const doc = new DOMParser().parseFromString(`<table><tbody>${html}</tbody></table>`, 'text/html');
    const celdas = doc.querySelectorAll('td');
    if (celdas.length < 6) {
      setAvisoTraslado('No se pudo leer el producto');
      return;
    }

    const existente = filasTraslado().find((fila) => fila.codigo === celdas[0].textContent.trim());
    if (existente) {
      setFilasTraslado(
        filasTraslado().map((fila) =>
          fila.codigo === existente.codigo ? { ...fila, cantidad: fila.cantidad + 1 } : fila
        )
      );
      return;
    }

    const cantidadInput = celdas[5].querySelector('input');
    setAvisoTraslado('');
    setFilasTraslado([
      ...filasTraslado(),
      {
        codigo: celdas[0].textContent.trim(),
        descripcion: celdas[1].textContent.trim(),
        marca: celdas[2].textContent.trim(),
        estilo: celdas[3].textContent.trim(),
        talla: celdas[4].textContent.trim(),
        cantidad: Number(cantidadInput ? cantidadInput.value : 1) || 1,
      },
    ]);
  } catch (error) {
    setAvisoTraslado('No se pudo buscar el producto');
  }
};

const cambiarCantidadTraslado = (codigo, valor) => {
  const cantidad = Math.max(1, Math.trunc(Number(valor) || 1));
  setFilasTraslado(filasTraslado().map((fila) => (fila.codigo === codigo ? { ...fila, cantidad } : fila)));
};

const quitarFilaTraslado = (codigo) => setFilasTraslado(filasTraslado().filter((fila) => fila.codigo !== codigo));

const crearTraslado = async () => {
  if (filasTraslado().length === 0) {
    setAvisoTraslado('No hay artículos agregados en el traslado');
    return;
  }
  if (String(tiendaTraslado()) === '0') {
    setAvisoTraslado('Selecciona la tienda a trasladar');
    return;
  }

  setCreandoTraslado(true);
  setAvisoTraslado('');
  try {
    const cuerpo = new FormData();
    cuerpo.append('tienda_traslado', tiendaTraslado());
    cuerpo.append('comentario', comentarioTraslado());
    cuerpo.append('productos', JSON.stringify(filasTraslado()));

    const respuesta = await fetch('/inventario/insertTraslado', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (datos && datos.dbTraslate === 'SUCCESS') {
      setModalTraslado(false);
      setFilasTraslado([]);
      window.dispatchEvent(new CustomEvent('productos:actualizados'));
      mostrarAviso('Traslado creado correctamente');
    } else {
      setAvisoTraslado('Hubo un error al guardar el traslado');
    }
  } catch (error) {
    setAvisoTraslado('Error de conexión al crear el traslado');
  } finally {
    setCreandoTraslado(false);
  }
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Productos</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo producto</button>
      `)}
      <button type="button" @click=${abrirTraslado} class="btn btn-success btn-sm">Traslado</button>
      <button type="button" @click=${irEtiquetas} class="btn btn-outline-secondary btn-sm">Imprimir etiquetas</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <productos-tabla .puedeEliminar=${puedeEliminar} @editar=${abrirEditar} @imagenes=${abrirImagenes} @imprimir=${imprimir}></productos-tabla>
</section>

${__when(modal() === 'nuevo' || modal() === 'editar', () => __html`
  <div @click=${alFondo} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de producto" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nuevo producto' : 'Editar producto'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Descripción *</span>
            <input .value=${form.values.descripcion} @input=${form.input('descripcion')} @blur=${form.blur('descripcion')} class="form-control" />
            ${__when(form.errors.descripcion, () => __html`<small class="app-error">${form.errors.descripcion}</small>`)}
          </label>

          <label class="app-campo ancho">
            <span>Descripción corta (máx. 30) *</span>
            <input maxlength="30" .value=${form.values.descripcion_short} @input=${form.input('descripcion_short')} @blur=${form.blur('descripcion_short')} class="form-control" />
            ${__when(form.errors.descripcion_short, () => __html`<small class="app-error">${form.errors.descripcion_short}</small>`)}
          </label>

          <label class="app-campo">
            <span>Marca *</span>
            <input .value=${form.values.marca} @input=${form.input('marca')} @blur=${form.blur('marca')} class="form-control" />
            ${__when(form.errors.marca, () => __html`<small class="app-error">${form.errors.marca}</small>`)}
          </label>

          <label class="app-campo">
            <span>Estilo *</span>
            <input .value=${form.values.estilo} @input=${form.input('estilo')} @blur=${form.blur('estilo')} class="form-control" />
            ${__when(form.errors.estilo, () => __html`<small class="app-error">${form.errors.estilo}</small>`)}
          </label>

          <label class="app-campo">
            <span>Categoría</span>
            <select .value=${form.values.categoria} @change=${form.input('categoria')} class="form-control">
              <option value="0">Seleccione una categoría…</option>
              ${__repeat(catalogos().categorias, (categoria, __indice) => categoria.idcategoria, (categoria, __indice) => __html`
                <option .value=${String(categoria.idcategoria)}>${categoria.descripcion}</option>
              `)}
            </select>
          </label>

          <label class="app-campo">
            <span>Categoría de precio</span>
            <select .value=${form.values.categoriaPrecio} @change=${form.input('categoriaPrecio')} class="form-control">
              <option value="0">Seleccione una categoría…</option>
              ${__repeat(catalogos().categoriasPrecio, (categoria, __indice) => categoria.idCategoriaPrecio, (categoria, __indice) => __html`
                <option .value=${String(categoria.idCategoriaPrecio)}>${categoria.descripcion}</option>
              `)}
            </select>
          </label>

          <label class="app-campo">
            <span>Talla</span>
            <select .value=${form.values.talla} @change=${form.input('talla')} class="form-control">
              <option value="0">Seleccione una talla…</option>
              ${__repeat(catalogos().tallas, (talla, __indice) => talla.idtallas, (talla, __indice) => __html`
                <option .value=${String(talla.idtallas)}>${talla.descripcion}</option>
              `)}
            </select>
          </label>

          ${__when(modal() === 'editar', () => __html`
            <label class="app-campo">
              <span>Descuento</span>
              <select .value=${form.values.descuento} @change=${form.input('descuento')} class="form-control">
                <option value="0">N/A</option>
                ${__repeat(catalogos().descuentos, (descuento, __indice) => descuento.iddescuento, (descuento, __indice) => __html`
                  <option .value=${String(descuento.iddescuento)}>${descuento.descripcion} (${descuento.descuento}%)</option>
                `)}
              </select>
            </label>

            <label class="app-campo">
              <span>Oferta</span>
              <select .value=${form.values.idOferta} @change=${form.input('idOferta')} class="form-control">
                <option value="0">N/A</option>
                ${__repeat(catalogos().ofertas, (oferta, __indice) => oferta.idOferta, (oferta, __indice) => __html`
                  <option .value=${String(oferta.idOferta)}>${oferta.nombreOferta} (${oferta.descuento}%)</option>
                `)}
              </select>
            </label>
          `)}

          <label class="app-campo ancho">
            <span>Código de barras *</span>
            <div class="input-group">
              <input .value=${form.values.codigoBarras} @input=${form.input('codigoBarras')} @blur=${form.blur('codigoBarras')} class="form-control" />
              <div class="input-group-append">
                <button type="button" @click=${generarCodigoBarras} ?disabled=${codigoGenerando()} class="btn btn-outline-secondary">${codigoGenerando() ? 'Generando…' : 'Generar'}</button>
              </div>
            </div>
            ${__when(form.errors.codigoBarras, () => __html`<small class="app-error">${form.errors.codigoBarras}</small>`)}
          </label>

          <div class="app-campo ancho">
            <span>Imágenes del producto</span>
            <input type="file" multiple accept="image/gif,image/jpeg,image/png" @change=${agregarArchivos} class="form-control" />
            ${__when(archivosImagen().length > 0, () => __html`
              <small class="app-nota">${archivosImagen().length} imagen(es) nueva(s) seleccionada(s)</small>
            `)}
            ${__when(imagenesActuales().length > 0, () => __html`
              <div class="app-galeria">
                ${__repeat(imagenesActuales(), (imagen, __indice) => imagen, (imagen, __indice) => __html`
                  <div class="app-galeria-item">
                    <img src=${imagen} alt="Imagen actual" />
                    <button type="button" @click=${() => quitarImagenActual(imagen)} class="btn btn-danger btn-sm">Quitar</button>
                  </div>
                `)}
              </div>
            `)}
          </div>

          <label class="app-campo">
            <span>IVA %</span>
            <input type="number" min="0" .value=${form.values.ivaValor} @input=${form.input('ivaValor')} class="form-control" />
          </label>

          <label class="app-campo app-campo-check">
            <input type="checkbox" ?checked=${form.values.iva} @change=${(evento) => { form.values.iva = evento.target.checked; }} />
            <span>Activar IVA</span>
          </label>

          <label class="app-campo app-campo-check">
            <input type="checkbox" ?checked=${form.values.estado} @change=${(evento) => { form.values.estado = evento.target.checked; }} />
            <span>Producto activo</span>
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} ?disabled=${guardando()} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardar} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Guardando…' : 'Guardar cambios'}
        </button>
      </footer>
    </div>
  </div>
`)}

${__when(modal() === 'imagenes', () => __html`
  <div @click=${alFondo} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Imágenes del producto" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Imágenes · ${productoTitulo()}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        ${__when(imagenes().length === 0, () => __html`
          <p class="app-nota">Este producto no tiene imágenes registradas.</p>
        `, () => __html`
          <div class="app-galeria">
            ${__repeat(imagenes(), (imagen, indice) => imagen, (imagen, indice) => __html`
              <a href=${imagen} target="_blank" rel="noopener">
                <img src=${imagen} alt=${'Imagen ' + (indice + 1)} />
              </a>
            `)}
          </div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}



${__when(modalTraslado(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Traslado de inventario" class="app-modal app-modal-ancho app-modal-traslado">
      <header class="app-modal-cabecera">
        <h2>Traslado de inventario</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalTraslado(false)} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div role="group" class="btn-group mb-3">
          <button type="button" @click=${() => setTabTraslado('lista')} class=${[`btn btn-sm`, (tabTraslado() === 'lista') ? 'btn-primary' : '', (tabTraslado() !== 'lista') ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>Lista de traslados</button>
          <button type="button" @click=${() => setTabTraslado('crear')} class=${[`btn btn-sm`, (tabTraslado() === 'crear') ? 'btn-primary' : '', (tabTraslado() !== 'crear') ? 'btn-outline-secondary' : ''].filter(Boolean).join(" ")}>Crear traslado</button>
        </div>

        ${__when(avisoTraslado(), () => __html`
          <div class="alert alert-info">${avisoTraslado()}</div>
        `)}

        ${__when(tabTraslado() === 'lista', () => __html`
          <div class="alert alert-info">
            <ul class="mb-0">
              <li>Los ingresos solo son informativos, deben agregarse manualmente al inventario de la tienda destino; el traslado se confirma con el botón verde.</li>
              <li>Los traslados modifican el inventario de la tienda de origen.</li>
              <li>Si se cancela en la tienda de origen el inventario se actualiza; si se cancela en la tienda de traslado, el inventario de origen se actualiza al confirmar la devolución.</li>
            </ul>
          </div>
          <div @click=${alClicTraslados} class="table-responsive app-traslados-tabla">
            ${__unsafeHTML(tablaTrasladosHtml())}
          </div>        `, () => __html`
          <div class="input-group mb-3">
            <div class="input-group-prepend"><span class="input-group-text">Tienda origen</span></div>
            <input type="text" .value=${sesion.db || ''} disabled class="form-control" />
          </div>

          <div class="input-group mb-3">
            <div class="input-group-prepend"><label class="input-group-text">Tienda traslado</label></div>
            <select .value=${tiendaTraslado()} @change=${(e) => { setTiendaTraslado(e.target.value); setAvisoTraslado(''); }} class="custom-select">
              <option value="0">Seleccione una tienda…</option>
              ${__repeat(tiendasTraslado(), (tienda, __indice) => tienda.db, (tienda, __indice) => __html`
                <option .value=${`${tienda.db};${tienda.nombre}`}>${tienda.nombre}</option>
              `)}
            </select>
          </div>

          <div class="form-group">
            <label for="traslado_comentario">Comentario:</label>
            <textarea id="traslado_comentario" rows="3" .value=${comentarioTraslado()} @input=${(e) => setComentarioTraslado(e.target.value)} class="form-control"></textarea>
          </div>

          <div class="input-group mb-3">
            <div class="input-group-prepend"><span class="input-group-text">Escanear producto</span></div>
            <input type="text" id="searchProductTrasladoAdd" placeholder="Código del producto y Enter" @keydown=${buscarProductoTraslado} class="form-control" />
          </div>

          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th class="text-center">Código</th>
                  <th>Descripción</th>
                  <th>Marca</th>
                  <th class="text-center">Estilo</th>
                  <th class="text-center">Talla</th>
                  <th class="text-center">Cantidad</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                ${__repeat(filasTraslado(), (fila, __indice) => fila.codigo, (fila, __indice) => __html`
                  <tr>
                    <td class="text-center">${fila.codigo}</td>
                    <td>${fila.descripcion}</td>
                    <td>${fila.marca}</td>
                    <td class="text-center">${fila.estilo}</td>
                    <td class="text-center">${fila.talla}</td>
                    <td class="text-center">
                      <input type="number" style="width:80px;margin:0 auto" min="1" .value=${String(fila.cantidad)} @change=${(e) => cambiarCantidadTraslado(fila.codigo, e.target.value)} class="form-control" />
                    </td>
                    <td>
                      <button type="button" @click=${() => quitarFilaTraslado(fila.codigo)} class="btn btn-danger btn-sm">X</button>
                    </td>
                  </tr>
                `)}
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end">
            <button type="button" @click=${crearTraslado} ?disabled=${creandoTraslado()} class="btn btn-primary">
              ${creandoTraslado() ? 'Creando…' : 'Crear traslado'}
            </button>
          </div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalTraslado(false)} class="btn btn-secondary btn-sm">Cerrar</button>
      </footer>
    </div>
  </div>
`)}

${__when(modalDetalleTraslado(), () => __html`
  <div class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Detalle del traslado" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>Detalle del traslado</h2>
        <button type="button" aria-label="Cerrar" @click=${() => setModalDetalleTraslado(false)} class="app-modal-cerrar">×</button>
      </header>
      <div class="app-modal-cuerpo">
        ${__unsafeHTML(detalleTrasladoHtml())}
      </div>
      <footer class="app-modal-pie">
        <button type="button" @click=${() => setModalDetalleTraslado(false)} class="btn btn-secondary btn-sm">Cerrar</button>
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
