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
  setModal('nuevo');
};

const abrirEditar = async (evento) => {
  const producto = evento.detail;
  if (!producto) return;

  setProductoId(producto.idproducto);
  setProductoTitulo(producto.descripcion || '');
  setErrorGuardar('');
  setModal('editar');

  try {
    const cuerpo = new FormData();
    cuerpo.append('idproducto', producto.idproducto);
    const respuesta = await fetch('/inventario/getProductById', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    const encontrado = Array.isArray(datos.data) ? datos.data[0] || {} : datos.data || {};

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

const imprimir = () => {
  mostrarAviso('La impresión de etiquetas se migra con Facturación. Por ahora usa la aplicación anterior para imprimir.');
};

const guardar = async () => {
  if (!form.validate()) return;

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

    let url = '/inventario/addproduct';

    if (editando) {
      url = '/inventario/updateProduct';
      cuerpo.append('idproducto', productoId());
      cuerpo.append('categoria', valores.categoria);
      cuerpo.append('categoriaPrecio', valores.categoriaPrecio);
      cuerpo.append('talla', valores.talla);
      cuerpo.append('descuento', valores.descuento);
      cuerpo.append('idOferta', valores.idOferta);
      cuerpo.append('urlsToDelete', '');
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

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Productos</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo producto</button>
      `)}
      <button type="button" @click=${imprimir} class="btn btn-outline-secondary btn-sm">Imprimir etiquetas</button>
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
            <span>Descripción corta (máx. 30)</span>
            <input maxlength="30" .value=${form.values.descripcion_short} @input=${form.input('descripcion_short')} class="form-control" />
          </label>

          <label class="app-campo">
            <span>Marca</span>
            <input .value=${form.values.marca} @input=${form.input('marca')} class="form-control" />
          </label>

          <label class="app-campo">
            <span>Estilo</span>
            <input .value=${form.values.estilo} @input=${form.input('estilo')} class="form-control" />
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
            <input .value=${form.values.codigoBarras} @input=${form.input('codigoBarras')} @blur=${form.blur('codigoBarras')} class="form-control" />
            ${__when(form.errors.codigoBarras, () => __html`<small class="app-error">${form.errors.codigoBarras}</small>`)}
          </label>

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
`)}`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
