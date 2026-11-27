/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-historial-logs.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-historial-logs", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const fechaLocal = (diasAtras = 0) => {
  const fecha = new Date();
  fecha.setDate(fecha.getDate() - diasAtras);
  const mes = String(fecha.getMonth() + 1).padStart(2, '0');
  const dia = String(fecha.getDate()).padStart(2, '0');
  return `${fecha.getFullYear()}-${mes}-${dia}`;
};

const [inicio, setInicio] = signal(fechaLocal(7));
const [fin, setFin] = signal(fechaLocal(0));
const [accion, setAccion] = signal('');
const [modulo, setModulo] = signal('');
const [usuario, setUsuario] = signal('');
const [porPagina, setPorPagina] = signal('20');
const [items, setItems] = signal([]);
const [filtros, setFiltros] = signal({ acciones: [], modulos: [] });
const [pagina, setPagina] = signal(1);
const [hayMas, setHayMas] = signal(false);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 3500);
};
onCleanup(() => clearTimeout(temporizador));

const consulta = () => {
  const params = new URLSearchParams({
    startDate: inicio(),
    endDate: fin(),
    accion: accion(),
    modulo: modulo(),
    usuario: usuario(),
    perPage: porPagina(),
  });
  return params.toString();
};

const cargar = async (numeroPagina = 1, acumular = false) => {
  setCargando(true);
  try {
    const respuesta = await fetch(`/historial/logs.json?${consulta()}&page=${numeroPagina}`, {
      headers: { Accept: 'application/json' },
    });
    const datos = await respuesta.json();

    setFiltros({
      acciones: Array.isArray(datos.filtros?.acciones) ? datos.filtros.acciones : [],
      modulos: Array.isArray(datos.filtros?.modulos) ? datos.filtros.modulos : [],
    });

    const nuevos = Array.isArray(datos.items) ? datos.items : [];
    setItems(acumular ? [...items(), ...nuevos] : nuevos);
    setPagina(Number(datos.page || numeroPagina));
    setHayMas(Boolean(datos.hasMore));
  } catch (error) {
    mostrarAviso('No se pudieron cargar los registros');
  } finally {
    setCargando(false);
  }
};
cargar(1, false);

const cargarMas = () => cargar(pagina() + 1, true);

const buscar = () => {
  const idUsuario = usuario().trim();
  if (idUsuario !== '' && !/^\d+$/.test(idUsuario)) {
    setUsuario('');
    mostrarAviso('El campo usuario debe ser un número');
    return;
  }
  cargar(1, false);
};

const columnas = [
  { key: 'idlog', label: 'ID', align: 'center', width: '70px', type: 'number' },
  { key: 'accion', label: 'Acción', align: 'center' },
  { key: 'modulo', label: 'Módulo' },
  { key: 'detalle', label: 'Detalle' },
  {
    key: 'datos',
    label: 'Datos',
    sortable: false,
    render: (fila) => html`<pre class="app-log-datos">${String(fila.datos || '').slice(0, 400)}</pre>`,
  },
  {
    key: 'nombre',
    label: 'Usuario',
    render: (fila) => `${fila.nombre || ''} (id: ${fila.idusuario})`,
  },
  { key: 'creado_el', label: 'Fecha', align: 'center' },
];

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Historial de cambios</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${buscar} ?disabled=${cargando()} class="btn btn-primary btn-sm">Buscar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-filtros-fecha">
    <label class="app-campo">
      <span>Fecha inicio</span>
      <input type="date" .value=${inicio()} @change=${(evento) => setInicio(evento.target.value)} class="form-control" />
    </label>
    <label class="app-campo">
      <span>Fecha fin</span>
      <input type="date" .value=${fin()} @change=${(evento) => setFin(evento.target.value)} class="form-control" />
    </label>
    <label class="app-campo">
      <span>Acción</span>
      <select .value=${accion()} @change=${(evento) => setAccion(evento.target.value)} class="form-control">
        <option value="">Todas</option>
        ${__repeat(filtros().acciones, (opcion, __indice) => opcion.accion, (opcion, __indice) => __html`
          <option .value=${opcion.accion}>${opcion.accion}</option>
        `)}
      </select>
    </label>
    <label class="app-campo">
      <span>Módulo</span>
      <select .value=${modulo()} @change=${(evento) => setModulo(evento.target.value)} class="form-control">
        <option value="">Todos</option>
        ${__repeat(filtros().modulos, (opcion, __indice) => opcion.modulo, (opcion, __indice) => __html`
          <option .value=${opcion.modulo}>${opcion.modulo}</option>
        `)}
      </select>
    </label>
    <label class="app-campo">
      <span>ID usuario</span>
      <input .value=${usuario()} @input=${(evento) => setUsuario(evento.target.value)} class="form-control" />
    </label>
    <label class="app-campo">
      <span>Por página</span>
      <select .value=${porPagina()} @change=${(evento) => setPorPagina(evento.target.value)} class="form-control">
        <option value="20">20</option>
        <option value="50">50</option>
        <option value="100">100</option>
        <option value="200">200</option>
        <option value="500">500</option>
        <option value="1000">1000</option>
      </select>
    </label>
  </div>

  <lumi-table .columns=${columnas} .rows=${items()} row-key="idlog" .loading=${cargando() && items().length === 0} empty="No hay registros con esos filtros" sortable></lumi-table>

  ${__when(hayMas(), () => __html`
    <div class="app-cargar-mas">
      <button type="button" @click=${cargarMas} ?disabled=${cargando()} class="btn btn-outline-secondary btn-sm">
        ${cargando() ? 'Cargando…' : 'Cargar más'}
      </button>
    </div>
  `)}

  ${__when(items().length > Number(porPagina()), () => __html`
    <div class="app-cargar-mas">
      <button type="button" @click=${() => window.scrollTo({ top: 0, behavior: 'smooth' })} class="btn btn-outline-secondary btn-sm">Ir arriba</button>
    </div>
  `)}
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
