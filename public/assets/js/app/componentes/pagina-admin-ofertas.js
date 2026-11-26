/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-ofertas.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-admin-ofertas", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeCrear = permisos.includes('ofertas_modulo');

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [modal, setModal] = signal(null); // 'nuevo' | 'editar'
const [editId, setEditId] = signal(null);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');

const form = createForm(
  { nombreOferta: '', descuento: '0', cantidad: '1', productoOrlista: '1', unica: false, productos: '' },
  {
    nombreOferta: (valor) => (valor && valor.trim() ? '' : 'El nombre de la oferta es obligatorio'),
    descuento: (valor) => {
      const numero = Number(valor);
      return Number.isFinite(numero) && numero > 0 && numero <= 100 ? '' : 'El descuento debe estar entre 1 y 100';
    },
    cantidad: (valor) => (Number.isFinite(Number(valor)) && Number(valor) >= 1 ? '' : 'La cantidad debe ser al menos 1'),
    productos: (valor) => (valor && valor.trim() ? '' : 'Agrega al menos un código de producto'),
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
    const respuesta = await fetch('/admin/ofertas.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar las ofertas');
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

const abrirEditar = (oferta) => {
  form.reset({
    nombreOferta: oferta.nombreOferta || '',
    descuento: String(oferta.descuento ?? '0'),
    cantidad: String(oferta.cantidad ?? '1'),
    productoOrlista: String(oferta.productoOrlista ?? '1'),
    unica: Number(oferta.unica) === 1,
    productos: oferta.productos || '',
  });
  setEditId(oferta.idOferta);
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
    cuerpo.append('nombreOferta', valores.nombreOferta);
    cuerpo.append('descuento', valores.descuento);
    cuerpo.append('cantidad', valores.cantidad);
    cuerpo.append('productoOrlista', valores.productoOrlista);
    cuerpo.append('productos', valores.productos.replace(/\s+/g, ''));
    if (valores.unica) cuerpo.append('unica', '1');

    let url = '/admin/ofertas/addoferta';
    if (editando) {
      url = '/admin/ofertas/updateoferta';
      cuerpo.append('idOferta', editId());
    }

    const respuesta = await fetch(url, { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      cerrar();
      mostrarAviso(editando ? 'Oferta actualizada' : 'Oferta agregada');
      cargar();
    } else {
      setErrorGuardar((datos && (datos.msg || datos.error)) || 'No se pudo guardar la oferta');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  }
};

const eliminar = async (oferta) => {
  const nombre = oferta.nombreOferta || 'la oferta';
  if (!window.confirm(`¿Eliminar ${nombre}?`)) return;

  try {
    const cuerpo = new FormData();
    cuerpo.append('idOferta', oferta.idOferta);
    const respuesta = await fetch('/admin/ofertas/deleteoferta', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso('Oferta eliminada');
      cargar();
    } else {
      mostrarAviso((datos && datos.msg) || 'No se pudo eliminar la oferta');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al eliminar');
  }
};

const columnas = [
  { key: 'idOferta', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'nombreOferta', label: 'Nombre' },
  { key: 'descuento', label: 'Descuento', align: 'center', render: (fila) => `${Number(fila.descuento || 0)}%` },
  {
    key: 'unica',
    label: 'Oferta por factura',
    align: 'center',
    render: (fila) => (Number(fila.unica) === 1 ? 'Una sola' : 'Varias'),
  },
  {
    key: 'cantidad',
    label: 'Productos por oferta',
    render: (fila) =>
      `${fila.cantidad} ${Number(fila.productoOrlista) === 1 ? 'por cada producto en lista' : 'productos por oferta'}`,
  },
  { key: 'createAt', label: 'Creada el', align: 'center' },
  {
    key: 'acciones',
    label: 'Acciones',
    width: '150px',
    sortable: false,
    render: (fila) => html`
      <div class="app-acciones-fila">
        <button type="button" class="btn btn-success btn-sm" data-accion="editar" data-id=${fila.idOferta}>Editar</button>
        <button type="button" class="btn btn-danger btn-sm" data-accion="eliminar" data-id=${fila.idOferta}>Eliminar</button>
      </div>`,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;

  const oferta = items().find((item) => String(item.idOferta) === String(boton.dataset.id));
  if (!oferta) return;

  if (boton.dataset.accion === 'editar') abrirEditar(oferta);
  else eliminar(oferta);
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Ofertas</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNuevo} class="btn btn-primary btn-sm">+ Nueva oferta</button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-ayuda">
    <p><strong>Oferta por factura:</strong> una oferta puede ser válida una sola vez o varias veces según la cantidad de productos que incluyan la oferta en la misma factura.</p>
    <p><strong>Productos por oferta:</strong> cada oferta aplica una cantidad de veces por producto de la lista, o una cantidad limitada por oferta.</p>
  </div>

  <lumi-table .columns=${columnas} .rows=${items()} row-key="idOferta" .loading=${cargando()} empty="No hay ofertas" sortable></lumi-table>
</section>

${__when(modal(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Formulario de oferta" class="app-modal app-modal-ancho">
      <header class="app-modal-cabecera">
        <h2>${modal() === 'nuevo' ? 'Nueva oferta' : 'Editar oferta'}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Nombre de la oferta *</span>
            <input .value=${form.values.nombreOferta} @input=${form.input('nombreOferta')} @blur=${form.blur('nombreOferta')} class="form-control" />
            ${__when(form.errors.nombreOferta, () => __html`<small class="app-error">${form.errors.nombreOferta}</small>`)}
          </label>

          <label class="app-campo">
            <span>Descuento % *</span>
            <input type="number" min="1" max="100" step="0.01" .value=${form.values.descuento} @input=${form.input('descuento')} @blur=${form.blur('descuento')} class="form-control" />
            ${__when(form.errors.descuento, () => __html`<small class="app-error">${form.errors.descuento}</small>`)}
          </label>

          <label class="app-campo">
            <span>Cantidad *</span>
            <input type="number" min="1" .value=${form.values.cantidad} @input=${form.input('cantidad')} @blur=${form.blur('cantidad')} class="form-control" />
            ${__when(form.errors.cantidad, () => __html`<small class="app-error">${form.errors.cantidad}</small>`)}
          </label>

          <label class="app-campo">
            <span>Aplicación</span>
            <select .value=${form.values.productoOrlista} @change=${form.input('productoOrlista')} class="form-control">
              <option value="1">Por cada producto en la lista</option>
              <option value="0">Cantidad limitada por oferta</option>
            </select>
          </label>

          <label class="app-campo app-campo-check">
            <input type="checkbox" ?checked=${form.values.unica} @change=${(evento) => { form.values.unica = evento.target.checked; }} />
            <span>Válida una sola vez por factura</span>
          </label>

          <label class="app-campo ancho">
            <span>Códigos de producto (separados por coma) *</span>
            <textarea rows="3" .value=${form.values.productos} @input=${form.input('productos')} @blur=${form.blur('productos')} class="form-control"></textarea>
            ${__when(form.errors.productos, () => __html`<small class="app-error">${form.errors.productos}</small>`)}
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
