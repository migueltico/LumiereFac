/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-cajas.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, createForm, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-facturacion-cajas", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};
const permisos = Array.isArray(sesion.permisos) ? sesion.permisos : [];
const puedeCrear = permisos.includes('caja_crear_caja');
const puedeCerrar = permisos.includes('caja_cerrar_caja');
const puedeVerTotal = permisos.includes('caja_ver_total_facturado');
const usuarioActual = String(sesion.id || '');

const ESTADOS = ['Pendiente', 'Abierta', 'Cerrada'];

const fechaLocal = () => {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');
  const dia = String(ahora.getDate()).padStart(2, '0');
  return `${ahora.getFullYear()}-${mes}-${dia}`;
};

const [cajas, setCajas] = signal([]);
const [cajaslast, setCajaslast] = signal([]);
const [usuarios, setUsuarios] = signal([]);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [errorGuardar, setErrorGuardar] = signal('');
const [modal, setModal] = signal(null); // 'nuevo' | 'cerrar' | 'estado'
const [cajaSel, setCajaSel] = signal(null);
const [estadoInfo, setEstadoInfo] = signal(null);
const [guardando, setGuardando] = signal(false);

const formNuevo = createForm(
  { userId: '0', monto: '0', fecha: fechaLocal() },
  {
    userId: (valor) => (Number(valor) > 0 ? '' : 'Selecciona un usuario'),
    monto: (valor) => (String(valor ?? '').trim() !== '' && Number(valor) >= 0 ? '' : 'Monto inválido'),
  }
);

const formCerrar = createForm({ efectivo: '0', tarjeta: '0', transferencia: '0', comentario: '' });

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
    const respuesta = await fetch('/facturacion/cajas.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setCajas(Array.isArray(datos.cajas) ? datos.cajas : []);
    setCajaslast(Array.isArray(datos.cajaslast) ? datos.cajaslast : []);
    setUsuarios(Array.isArray(datos.users) ? datos.users : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar las cajas');
  } finally {
    setCargando(false);
  }
};
cargar();

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const esPropia = (caja) => String(caja.idvendedor) === usuarioActual;

const abrirNueva = () => {
  formNuevo.reset({ userId: '0', monto: '0', fecha: fechaLocal() });
  setErrorGuardar('');
  setModal('nuevo');
};

const crearCaja = async () => {
  if (!formNuevo.validate()) return;

  const valores = { ...formNuevo.values };
  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('userId', valores.userId);
    cuerpo.append('monto', valores.monto);
    cuerpo.append('fecha', valores.fecha);

    const respuesta = await fetch('/facturacion/cajas/abrirCaja', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      setModal(null);
      mostrarAviso('Caja creada');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo crear la caja');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al crear la caja');
  } finally {
    setGuardando(false);
  }
};

const abrirCajaExistente = async (caja) => {
  try {
    const cuerpo = new FormData();
    cuerpo.append('idcaja', caja.idcaja);
    const respuesta = await fetch('/facturacion/cajas/abrirCajaEstado', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      mostrarAviso('Caja abierta');
      cargar();
    } else {
      mostrarAviso((datos && datos.msg) || 'No se pudo abrir la caja');
    }
  } catch (error) {
    mostrarAviso('Error de conexión al abrir la caja');
  }
};

const consultarEstado = async (caja) => {
  const respuesta = await fetch(`/facturacion/cajas/estado.json?idcaja=${encodeURIComponent(caja.idcaja)}`, {
    headers: { Accept: 'application/json' },
  });
  return respuesta.json();
};

const verEstado = async (caja) => {
  try {
    const datos = await consultarEstado(caja);
    setEstadoInfo(datos);
    setCajaSel(caja);
    setModal('estado');
  } catch (error) {
    mostrarAviso('No se pudo consultar el estado de la caja');
  }
};

const abrirCerrar = async (caja) => {
  try {
    const datos = await consultarEstado(caja);
    setEstadoInfo(datos);
    setCajaSel(caja);
    formCerrar.reset({ efectivo: '0', tarjeta: '0', transferencia: '0', comentario: '' });
    setErrorGuardar('');
    setModal('cerrar');
  } catch (error) {
    mostrarAviso('No se pudo consultar el estado de la caja');
  }
};

const totalSistema = () =>
  Number(estadoInfo()?.efectivo || 0) + Number(estadoInfo()?.tarjeta || 0) + Number(estadoInfo()?.transferencia || 0);

/** El legacy compara el total contado contra el total del sistema incluyendo la caja base. */
const totalSistemaConBase = () => totalSistema() + Number(cajaSel()?.caja_base || 0);

const totalCaja = () =>
  Number(formCerrar.values.efectivo || 0) +
  Number(formCerrar.values.tarjeta || 0) +
  Number(formCerrar.values.transferencia || 0);

const diferenciaCaja = () => totalCaja() - totalSistemaConBase();

const cerrarCaja = async () => {
  if (!cajaSel()) return;

  const valores = { ...formCerrar.values };
  setGuardando(true);
  setErrorGuardar('');

  try {
    const cuerpo = new FormData();
    cuerpo.append('efectivo', valores.efectivo || '0');
    cuerpo.append('tarjeta', valores.tarjeta || '0');
    cuerpo.append('transferencia', valores.transferencia || '0');
    cuerpo.append('diferencia', String(diferenciaCaja()));
    cuerpo.append('comentario', valores.comentario || '');
    cuerpo.append('total_facturado', String(totalSistema()));
    cuerpo.append('id', cajaSel().idcaja);

    const respuesta = await fetch('/facturacion/cajas/cerrarcajafinal', { method: 'POST', body: cuerpo });
    const datos = await respuesta.json();

    if (exito(datos)) {
      setModal(null);
      mostrarAviso('Caja cerrada');
      cargar();
    } else {
      setErrorGuardar((datos && datos.msg) || 'No se pudo cerrar la caja');
    }
  } catch (error) {
    setErrorGuardar('Error de conexión al cerrar la caja');
  } finally {
    setGuardando(false);
  }
};

const cerrar = () => {
  if (guardando()) return;
  setModal(null);
};

const columnasUltimoMes = [
  { key: 'idcaja', label: '# Caja', align: 'center', width: '80px', type: 'number' },
  { key: 'nombre', label: 'Usuario' },
  ...(puedeVerTotal
    ? [{ key: 'total_facturado', label: 'Total facturado', align: 'right', render: (caja) => formatoMoneda(caja.total_facturado) }]
    : []),
  { key: 'caja_base', label: 'Monto base', align: 'right', render: (caja) => formatoMoneda(caja.caja_base) },
  { key: 'efectivo', label: 'Efectivo', align: 'right', render: (caja) => formatoMoneda(caja.efectivo) },
  { key: 'tarjetas', label: 'Tarjetas', align: 'right', render: (caja) => formatoMoneda(caja.tarjetas) },
  { key: 'transferencias', label: 'Transferencias', align: 'right', render: (caja) => formatoMoneda(caja.transferencias) },
  { key: 'diferencia', label: 'Diferencia', align: 'right', render: (caja) => formatoMoneda(caja.diferencia) },
  { key: 'comentario', label: 'Comentario', render: (caja) => caja.comentario || '—' },
  { key: 'fecha_init', label: 'Fecha', align: 'center' },
];

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Cajas</h1>
    <div class="app-cabecera-acciones">
      ${__when(puedeCrear, () => __html`
        <button type="button" @click=${abrirNueva} class="btn btn-primary btn-sm">+ Abrir nueva caja</button>
      `)}
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  ${__when(cargando(), () => __html`
    <p class="app-nota">Cargando cajas…</p>
  `, __when(cajas().length === 0, () => __html`
    <p class="app-nota">No hay cajas activas.</p>
  `, () => __html`
    <div class="app-cajas-grid">
      ${__repeat(cajas(), (caja, __indice) => caja.idcaja, (caja, __indice) => __html`
        <article class=${[`app-caja-card app-caja-card-${Number(caja.estado)}`].filter(Boolean).join(" ")}>
          <header>
            <strong>Caja #${caja.idcaja}</strong>
            <span>${ESTADOS[Number(caja.estado)] || '—'}</span>
          </header>
          <p>Cajero: <strong>${caja.nombre_vendedor}</strong></p>
          <p>Base: <strong>${formatoMoneda(caja.caja_base)}</strong></p>
          <p class="app-caja-fecha">${caja.fecha_init}</p>

          <div class="app-caja-acciones">
            ${__when(Number(caja.estado) === 0 && esPropia(caja), () => __html`
              <button type="button" @click=${() => abrirCajaExistente(caja)} class="btn btn-light btn-sm">Abrir caja</button>
            `)}
            ${__when(Number(caja.estado) === 1 && (esPropia(caja) || puedeCerrar), () => __html`
              <button type="button" @click=${() => abrirCerrar(caja)} class="btn btn-light btn-sm">Cerrar caja</button>
            `)}
            ${__when(Number(caja.estado) === 2 && esPropia(caja), () => __html`
              <button type="button" @click=${() => verEstado(caja)} class="btn btn-light btn-sm">Ver estado</button>
            `)}
          </div>
        </article>
      `)}
    </div>
  `))}

  <h2 class="app-subtitulo">Cajas del último mes</h2>
  <lumi-table .columns=${columnasUltimoMes} .rows=${cajaslast()} row-key="idcaja" .loading=${cargando()} empty="No hay cajas cerradas este mes" sortable></lumi-table>
</section>

${__when(modal() === 'nuevo', () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Nueva caja" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Abrir nueva caja</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-campos">
          <label class="app-campo ancho">
            <span>Usuario *</span>
            <select .value=${formNuevo.values.userId} @change=${formNuevo.input('userId')} class="form-control">
              <option value="0">Seleccione un usuario…</option>
              ${__repeat(usuarios(), (usuario, __indice) => usuario.idusuario, (usuario, __indice) => __html`
                <option .value=${String(usuario.idusuario)}>${usuario.nombre} (${usuario.roles})</option>
              `)}
            </select>
            ${__when(formNuevo.errors.userId, () => __html`<small class="app-error">${formNuevo.errors.userId}</small>`)}
          </label>

          <label class="app-campo">
            <span>Monto inicial *</span>
            <input type="number" min="0" step="0.01" .value=${formNuevo.values.monto} @input=${formNuevo.input('monto')} @blur=${formNuevo.blur('monto')} class="form-control" />
            ${__when(formNuevo.errors.monto, () => __html`<small class="app-error">${formNuevo.errors.monto}</small>`)}
          </label>

          <label class="app-campo">
            <span>Fecha inicial</span>
            <input type="date" .value=${formNuevo.values.fecha} @input=${formNuevo.input('fecha')} class="form-control" />
          </label>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} ?disabled=${guardando()} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${crearCaja} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Creando…' : 'Crear caja'}
        </button>
      </footer>
    </div>
  </div>
`)}

${__when(modal() === 'cerrar' && cajaSel(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Cerrar caja" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Cerrar caja #${cajaSel().idcaja}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-detalle-totales">
          <div><span>Base</span><strong>${formatoMoneda(cajaSel().caja_base)}</strong></div>
          <div><span>Efectivo sistema</span><strong>${formatoMoneda(estadoInfo()?.efectivo)}</strong></div>
          <div><span>Tarjeta sistema</span><strong>${formatoMoneda(estadoInfo()?.tarjeta)}</strong></div>
          <div><span>Transferencia sistema</span><strong>${formatoMoneda(estadoInfo()?.transferencia)}</strong></div>
        </div>

        <div class="app-campos">
          <label class="app-campo">
            <span>Efectivo contado</span>
            <input type="number" min="0" step="0.01" .value=${formCerrar.values.efectivo} @input=${formCerrar.input('efectivo')} class="form-control" />
          </label>
          <label class="app-campo">
            <span>Tarjeta contado</span>
            <input type="number" min="0" step="0.01" .value=${formCerrar.values.tarjeta} @input=${formCerrar.input('tarjeta')} class="form-control" />
          </label>
          <label class="app-campo">
            <span>Transferencia contado</span>
            <input type="number" min="0" step="0.01" .value=${formCerrar.values.transferencia} @input=${formCerrar.input('transferencia')} class="form-control" />
          </label>
          <label class="app-campo ancho">
            <span>Comentario</span>
            <textarea rows="4" .value=${formCerrar.values.comentario} @input=${formCerrar.input('comentario')} class="form-control"></textarea>
          </label>
        </div>

        <div style="margin-top: 12px" class="app-detalle-totales">
          <div><span>Total sistema</span><strong>${formatoMoneda(totalSistemaConBase())}</strong></div>
          <div><span>Total caja</span><strong>${formatoMoneda(totalCaja())}</strong></div>
          <div><span>Diferencia</span><strong>${formatoMoneda(diferenciaCaja())}</strong></div>
        </div>

        ${__when(errorGuardar(), () => __html`
          <div style="margin-top: 12px" class="app-error">${errorGuardar()}</div>
        `)}
      </div>

      <footer class="app-modal-pie">
        <button type="button" @click=${cerrar} ?disabled=${guardando()} class="btn btn-secondary btn-sm">Cancelar</button>
        <button type="button" @click=${cerrarCaja} ?disabled=${guardando()} class="btn btn-primary btn-sm">
          ${guardando() ? 'Cerrando…' : 'Cerrar caja'}
        </button>
      </footer>
    </div>
  </div>
`)}

${__when(modal() === 'estado' && cajaSel(), () => __html`
  <div @click=${(evento) => { if (evento.target === evento.currentTarget) cerrar(); }} class="app-modal-fondo">
    <div role="dialog" aria-modal="true" aria-label="Estado de caja" class="app-modal">
      <header class="app-modal-cabecera">
        <h2>Estado caja #${cajaSel().idcaja}</h2>
        <button type="button" aria-label="Cerrar" @click=${cerrar} class="app-modal-cerrar">×</button>
      </header>

      <div class="app-modal-cuerpo">
        <div class="app-detalle-totales">
          <div><span>Base</span><strong>${formatoMoneda(cajaSel().caja_base)}</strong></div>
          <div><span>Efectivo</span><strong>${formatoMoneda(estadoInfo()?.efectivo)}</strong></div>
          <div><span>Tarjeta</span><strong>${formatoMoneda(estadoInfo()?.tarjeta)}</strong></div>
          <div><span>Transferencia</span><strong>${formatoMoneda(estadoInfo()?.transferencia)}</strong></div>
        </div>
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
