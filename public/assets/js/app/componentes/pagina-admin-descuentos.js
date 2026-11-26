/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-descuentos.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-admin-descuentos", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeCrear = permisos.includes('descuento_crear');
const puedeEditar = permisos.includes('descuento_editar');

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [modal, setModal] = signal(null); // 'nuevo' | 'editar'
const [editId, setEditId] = signal(null);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const form = createForm(
  { descripcion: '', descuento: '0', showFac: true, activo: true },
  {
    descripcion: (valor) => (valor && valor.trim() ? '' : 'La descripción es obligatoria'),
    descuento: (valor) => {
      const numero = Number(valor);
      return Number.isFinite(numero) && numero > 0 && numero <= 100 ? '' : 'El descuento debe estar entre 1 y 100';
    },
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
    const respuesta = await fetch('/admin/descuentos.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar los descuentos');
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

const abrirEditar = (descuento) => {
  form.reset({
    descripcion: descuento.descripcion || '',
    descuento: String(descuento.descuento ?? '0'),
    showFac: Number(descuento.showFac) === 1,
    activo: Number(descuento.activo) === 1,
  });
  setEditId(descuento.iddescuento);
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
    cuerpo.append('descuento', valores.descuento);
    if (valores.showFac) cuerpo.append('show', '1');
    else cuerpo.set('show', '');

    let url = '/admin/descuentos/addnewDescuento';
    if (editando) {
      url = '/admin/descuentos/EditarDescuento';
      cuerpo.append('id', editId());
      if (valores.activo) cuerpo.append('activo', '1');
      else cuerpo.set('activo', '');
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      cerrar();
      mostrarAviso(editando ? 'Descuento actualizado' : 'Descuento agregado');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo guardar el descuento');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  }
};

const columnas = [
  { key: 'iddescuento', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'descuento', label: 'Descuento', align: 'center', render: (fila) => `${Number(fila.descuento || 0)}%` },
  {
    key: 'showFac',
    label: 'Mostrar en factura',
    align: 'center',
    render: (fila) => html`<div class=${Number(fila.showFac) === 1 ? 'habilitado' : 'inhabilitado'}></div>`,
  },
  {
    key: 'activo',
    label: 'Activo',
    align: 'center',
    render: (fila) => html`<div class=${Number(fila.activo) === 1 ? 'habilitado' : 'inhabilitado'}></div>`,
  },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '100px',
    sortable: false,
    render: (fila) =>
      puedeEditar
        ? html`<button type="button" class="btn btn-success btn-sm" data-accion="editar" data-id=${fila.iddescuento}>Editar</button>`
        : '',
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const descuento = items().find((item) => String(item.iddescuento) === String(boton.dataset.id));
  if (descuento) abrirEditar(descuento);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Descuentos</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nuevo descuento</button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <lumi-table .columns=${columnas} .rows=${items()} row-key="iddescuento" .loading=${cargando()} empty="No hay descuentos" sortable></lumi-table>
</section>

${__when(modal(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de descuento" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nuevo descuento' : 'Editar descuento'}</h2>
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
            <span>Descuento % *</span>
            <input type="number" min="1" max="100" step="0.01" .value=${form.values.descuento} @input=${form.input('descuento')} @blur=${form.blur('descuento')} class="form-control" />
            ${__when(form.errors.descuento, () => __html`<small class="app-error">${form.errors.descuento}</small>`)}
          </label>

          <label class="app-campo app-campo-check">
            <input type="checkbox" ?checked=${form.values.showFac} @change=${(evento) => { form.values.showFac = evento.target.checked; }} />
            <span>Mostrar en factura</span>
          </label>

          ${__when(modal() === 'editar', () => __html`
            <label class="app-campo app-campo-check">
              <input type="checkbox" ?checked=${form.values.activo} @change=${(evento) => { form.values.activo = evento.target.checked; }} />
              <span>Activo</span>
            </label>
          `)}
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
