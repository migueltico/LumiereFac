/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-admin-gastos.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("pagina-admin-gastos", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeGuardar = permisos.includes('gastos_guardar');

const [items, setItems] = signal([]);
const [cargando, setCargando] = signal(true);
const [guardando, setGuardando] = signal(false);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');
const [meta, setMeta] = signal({ mes: '', nombre: '', fecha: '', efectivo: 0, tarjeta: 0, transferencia: 0, total: 0 });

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
    const respuesta = await fetch('/admin/gastos.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setItems(Array.isArray(datos.items) ? datos.items : []);
    setMeta({
      mes: datos.mes || '',
      nombre: datos.nombre || '',
      fecha: datos.fecha || '',
      efectivo: Number(datos.efectivo || 0),
      tarjeta: Number(datos.tarjeta || 0),
      transferencia: Number(datos.transferencia || 0),
      total: Number(datos.total || 0),
    });
  } catch (error) {
    mostrarAviso('No se pudieron cargar los gastos');
  } finally {
    setCargando(false);
  }
};
cargar();

const total = () => items().reduce((suma, fila) => suma + (Number(fila.valor) || 0), 0);

const agregarFila = () => {
  setItems([...items(), { nombre: '', valor: 0 }]);
};

const quitarFila = (indice) => {
  setItems(items().filter((_, posicion) => posicion !== indice));
};

const actualizar = (indice, campo, valor) => {
  setItems(
    items().map((fila, posicion) =>
      posicion === indice ? { ...fila, [campo]: campo === 'valor' ? valor : valor } : fila
    )
  );
};

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const guardar = async () => {
  const filas = items().filter((fila) => String(fila.nombre || '').trim() !== '');
  const gastos = filas.map((fila) => `${String(fila.nombre).trim()}:${Number(fila.valor) || 0}`).join(',');

  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('gastos', gastos);
    const respuesta = await fetch('/admin/gastos/saveGastos', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso('Gastos guardados');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudieron guardar los gastos');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al guardar');
  } finally {
    setGuardando(false);
  }
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Gastos</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeGuardar, () => __html`
        <button type="button" @click=${guardar} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Guardando…' : 'Guardar gastos'}
        </button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Recargar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  ${__when(meta().nombre || meta().fecha, () => __html`
    <p class="app-nota">
      Última modificación: <strong>${meta().nombre}</strong> · ${meta().fecha} ${meta().mes ? '· ' + meta().mes : ''}
    </p>
  `)}

  <div class="app-gastos-tarjetas">
    <div class="app-tarjeta-total">
      <span>Total gastos</span>
      <strong>${formatoMoneda(total())}</strong>
    </div>
    <div class="app-tarjeta-meta"><span>Efectivo (${meta().mes})</span><strong>${formatoMoneda(meta().efectivo)}</strong></div>
    <div class="app-tarjeta-meta"><span>Tarjeta (${meta().mes})</span><strong>${formatoMoneda(meta().tarjeta)}</strong></div>
    <div class="app-tarjeta-meta"><span>Transferencia (${meta().mes})</span><strong>${formatoMoneda(meta().transferencia)}</strong></div>
  </div>

  ${__when(cargando(), () => __html`
    <p class="app-nota">Cargando gastos…</p>
  `, () => __html`
    <div class="app-gastos-lista">
      ${__repeat(items(), (fila, indice) => indice, (fila, indice) => __html`
        <div class="app-gastos-fila">
          <input placeholder="Rubro" .value=${fila.nombre} @input=${(evento) => actualizar(indice, 'nombre', evento.target.value)} class="form-control" />
          <div class="app-gastos-monto">
            <span>₡</span>
            <input type="number" min="0" step="0.01" .value=${String(fila.valor)} @input=${(evento) => actualizar(indice, 'valor', evento.target.value)} class="form-control" />
          </div>
          <button type="button" @click=${() => quitarFila(indice)} class="btn btn-outline-danger btn-sm">Quitar</button>
        </div>
      `)}
    </div>

    <button type="button" @click=${agregarFila} class="btn btn-outline-secondary btn-sm">+ Agregar línea</button>

    ${__when(errorGuardar(), () => __html`
      <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
    `)}
  `)}
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
