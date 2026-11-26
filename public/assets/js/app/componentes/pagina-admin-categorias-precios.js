/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-categorias-precios.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-admin-categorias-precios", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeCrear = permisos.includes('catpre_crear');
const puedeEditar = permisos.includes('catpre_editar');
const puedeEliminar = permisos.includes('catpre_eliminar');

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [modal, setModal] = signal(null); // 'nuevo' | 'editar'
const [editId, setEditId] = signal(null);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const form = createForm(
  { descripcion: '', factor: '0' },
  {
    descripcion: (valor) => (valor && valor.trim() ? '' : 'La descripción es obligatoria'),
    factor: (valor) => (Number.isFinite(Number(valor)) && Number(valor) >= 0 ? '' : 'Factor inválido'),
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
    const respuesta = await fetch('/admin/categorias-precios.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar las categorías de precios');
  } finally {
    setCargando(false);
  }
};
cargar();

const abrirNuevo = () => {
  form.reset();
  setEditId(null);
  setErrorGuardar('');
  setModal('nuevo');
};

const abrirEditar = (categoria) => {
  form.reset({
    descripcion: categoria.descripcion || '',
    factor: String(categoria.factor ?? '0'),
  });
  setEditId(categoria.idCategoriaPrecio);
  setErrorGuardar('');
  setModal('editar');
};

const cerrar = () => setModal(null);

const guardar = async () => {
  if (!form.validate()) return;

  const valores = { ...form.values };
  const editando = modal() === 'editar';
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('descripcion', valores.descripcion);
    cuerpo.append('factor', valores.factor);
    if (editando) {
      cuerpo.append('id', editId());
      var url = '/admin/categoriaprecios/edit';
    } else {
      var url = '/admin/categoriaprecios/add';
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

const eliminar = async (categoria) => {
  const nombre = categoria.descripcion || 'la categoría';
  if (!window.confirm(`¿Eliminar ${nombre}?`)) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('id', categoria.idCategoriaPrecio);
    const respuesta = await fetch('/admin/categoriaprecios/delete', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();
    if (exito(datos)) {
      mostrarAviso('Categoría eliminada');
      cargar();
    } else {
      mostrarAviso((datos && datos.msg) || 'No se pudo eliminar la categoría');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al eliminar');
  }
};

const columnas = [
  { key: 'idCategoriaPrecio', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'descripcion', label: 'Descripción' },
  {
    key: 'factor',
    label: 'Factor',
    align: 'center',
    render: (categoria) => Number(categoria.factor || 0).toFixed(2),
  },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '150px',
    sortable: false,
    render: (categoria) => html`
      <div class="app-acciones-fila">
        ${puedeEditar ? html`<button type="button" class="btn btn-success btn-sm" data-accion="editar" data-id=${categoria.idCategoriaPrecio}>Editar</button>` : ''}
        ${puedeEliminar ? html`<button type="button" class="btn btn-danger btn-sm" data-accion="eliminar" data-id=${categoria.idCategoriaPrecio}>Eliminar</button>` : ''}
      </div>`,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const categoria = items().find((item) => String(item.idCategoriaPrecio) === String(boton.dataset.id));
  if (!categoria) return;

  if (boton.dataset.accion === 'editar') abrirEditar(categoria);
  else eliminar(categoria);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Categorías de precios</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nueva categoría</button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <lumi-table .columns=${columnas} .rows=${items()} row-key="idCategoriaPrecio" .loading=${cargando()} empty="No hay categorías de precios" sortable></lumi-table>
</section>

${__when(modal(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de categoría de precio" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nueva categoría de precio' : 'Editar categoría de precio'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Descripción *</span>
            <input .value=${form.values.descripcion} @input=${form.input('descripcion')} @blur=${form.blur('descripcion')} class="form-control" />
            ${__when(form.errors.descripcion, () => __html`<small class="app-error">${form.errors.descripcion}</small>`)}
          </label>

          <label class="app-campo">
            <span>Factor *</span>
            <input type="number" step="0.01" min="0" .value=${form.values.factor} @input=${form.input('factor')} @blur=${form.blur('factor')} class="form-control" />
            ${__when(form.errors.factor, () => __html`<small class="app-error">${form.errors.factor}</small>`)}
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${guardar} class="btn btn-primary btn-sm">Guardar cambios</button>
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
