/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-categorias-tallas.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-admin-categorias-tallas", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeCrear = permisos.includes('cattalla_crear');
const puedeEditar = permisos.includes('cattalla_editar');

const [categorias, setCategorias] = signal([]);
const [tallas, setTallas] = signal([]);
const [cargando, setCargando] = signal(true);
const [modal, setModal] = signal(null); // 'categoria-nueva' | 'categoria-editar' | 'talla-nueva' | 'talla-editar'
const [editId, setEditId] = signal(null);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const formCategoria = createForm(
  { categoria: '' },
  { categoria: (valor) => (valor && valor.trim() ? '' : 'La categoría es obligatoria') }
);

const formTalla = createForm(
  { descripcion: '', talla: '' },
  {
    descripcion: (valor) => (valor && valor.trim() ? '' : 'La descripción es obligatoria'),
    talla: (valor) => (valor && valor.trim() ? '' : 'La talla es obligatoria'),
  }
);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

const exito = (datos) => Boolean(datos) && (datos.error === '00000' || datos.error === 0 || datos.estado === true);

const cargar = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/admin/categorias-tallas.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setCategorias(Array.isArray(datos.categorias) ? datos.categorias : []);
    setTallas(Array.isArray(datos.tallas) ? datos.tallas : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar categorías y tallas');
  } finally {
    setCargando(false);
  }
};
cargar();

const cerrar = () => setModal(null);

const abrirNuevaCategoria = () => {
  formCategoria.reset();
  setErrorGuardar('');
  setEditId(null);
  setModal('categoria-nueva');
};

const abrirEditarCategoria = (categoria) => {
  formCategoria.reset({ categoria: categoria.descripcion || '' });
  setEditId(categoria.idcategoria);
  setErrorGuardar('');
  setModal('categoria-editar');
};

const abrirNuevaTalla = () => {
  formTalla.reset();
  setErrorGuardar('');
  setEditId(null);
  setModal('talla-nueva');
};

const abrirEditarTalla = (talla) => {
  formTalla.reset({ descripcion: talla.descripcion || '', talla: talla.talla || '' });
  setEditId(talla.idtallas);
  setErrorGuardar('');
  setModal('talla-editar');
};

const guardarCategoria = async () => {
  if (!formCategoria.validate()) return;

  const valores = { ...formCategoria.values };
  const editando = modal() === 'categoria-editar';
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('categoria', valores.categoria);
    let url = '/admin/categoriastallas/AddCategoria';
    if (editando) {
      url = '/admin/categoriastallas/editCategoria';
      cuerpo.append('id', editId());
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      cerrar();
      mostrarAviso(editando ? 'Categoría actualizada' : 'Categoría agregada');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo guardar la categoría');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  }
};

const guardarTalla = async () => {
  if (!formTalla.validate()) return;

  const valores = { ...formTalla.values };
  const editando = modal() === 'talla-editar';
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('descripcion', valores.descripcion);
    // El legacy normaliza la talla a mayúsculas.
    cuerpo.append('talla', String(valores.talla || '').toUpperCase());
    let url = '/admin/categoriastallas/AddTalla';
    if (editando) {
      url = '/admin/categoriastallas/editTallas';
      cuerpo.append('id', editId());
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      cerrar();
      mostrarAviso(editando ? 'Talla actualizada' : 'Talla agregada');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo guardar la talla');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  }
};

const columnasCategorias = [
  { key: 'idcategoria', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'descripcion', label: 'Categoría' },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '100px',
    sortable: false,
    render: (categoria) =>
      puedeEditar
        ? html`<button type="button" class="btn btn-success btn-sm" data-tipo="categoria" data-id=${categoria.idcategoria}>Editar</button>`
        : '',
  },
];

const columnasTallas = [
  { key: 'idtallas', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'talla', label: 'Talla', align: 'center' },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '100px',
    sortable: false,
    render: (talla) =>
      puedeEditar
        ? html`<button type="button" class="btn btn-success btn-sm" data-tipo="talla" data-id=${talla.idtallas}>Editar</button>`
        : '',
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-tipo]') : null;
  if (!boton) return;

  if (boton.dataset.tipo === 'categoria') {
    const categoria = categorias().find((item) => String(item.idcategoria) === String(boton.dataset.id));
    if (categoria) abrirEditarCategoria(categoria);
    return;
  }

  const talla = tallas().find((item) => String(item.idtallas) === String(boton.dataset.id));
  if (talla) abrirEditarTalla(talla);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Categorías y tallas</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <section class="app-subseccion">
    <header class="app-subcabecera">
      <h2>Categorías de productos</h2>
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevaCategoria} class="btn btn-primary btn-sm">+ Nueva categoría</button>
      `)}
    </header>

    <lumi-table .columns=${columnasCategorias} .rows=${categorias()} row-key="idcategoria" .loading=${cargando()} empty="No hay categorías" sortable></lumi-table>
  </section>

  <section class="app-subseccion">
    <header class="app-subcabecera">
      <h2>Tallas de productos</h2>
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevaTalla} class="btn btn-primary btn-sm">+ Nueva talla</button>
      `)}
    </header>

    <lumi-table .columns=${columnasTallas} .rows=${tallas()} row-key="idtallas" .loading=${cargando()} empty="No hay tallas" sortable></lumi-table>
  </section>
</section>

${__when(modal() === 'categoria-nueva' || modal() === 'categoria-editar', () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de categoría" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'categoria-nueva' ? 'Nueva categoría' : 'Editar categoría'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Categoría *</span>
            <input .value=${formCategoria.values.categoria} @input=${formCategoria.input('categoria')} @blur=${formCategoria.blur('categoria')} class="form-control" />
            ${__when(formCategoria.errors.categoria, () => __html`<small class="app-error">${formCategoria.errors.categoria}</small>`)}
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardarCategoria} class="btn btn-primary btn-sm">Guardar cambios</button>
      </footer>
    </div>
  </div>
`)}

${__when(modal() === 'talla-nueva' || modal() === 'talla-editar', () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de talla" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'talla-nueva' ? 'Nueva talla' : 'Editar talla'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Descripción *</span>
            <input .value=${formTalla.values.descripcion} @input=${formTalla.input('descripcion')} @blur=${formTalla.blur('descripcion')} class="form-control" />
            ${__when(formTalla.errors.descripcion, () => __html`<small class="app-error">${formTalla.errors.descripcion}</small>`)}
          </label>

          <label class="app-campo">
            <span>Talla *</span>
            <input .value=${formTalla.values.talla} @input=${formTalla.input('talla')} @blur=${formTalla.blur('talla')} class="form-control" />
            ${__when(formTalla.errors.talla, () => __html`<small class="app-error">${formTalla.errors.talla}</small>`)}
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardarTalla} class="btn btn-primary btn-sm">Guardar cambios</button>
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
