/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-dashboard.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("pagina-dashboard", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const COLORES = ['#e11d48', '#0ea5e9', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'];

const [cargando, setCargando] = signal(true);
const [error, setError] = signal('');
const [top, setTop] = signal({ columns: [], cantidad: [] });
const [semana, setSemana] = signal({ columns: [], cantidad: [] });
const [totales, setTotales] = signal({ clientes: 0, productos: 0 });

const cargar = async () => {
  setCargando(true);
  setError('');

  try {
    const [topResp, semanaResp, clientesResp, productosResp] = await Promise.all([
      fetch('/estadisticas/getMoreSalesPerMonth', { method: 'POST', headers: { Accept: 'application/json' } }),
      fetch('/estadisticas/getLastWeekSales', { method: 'POST', headers: { Accept: 'application/json' } }),
      fetch('/clientes/lista.json?page=1&limit=1', { headers: { Accept: 'application/json' } }),
      fetch('/inventario/productos.json?page=1&limit=1&estado=1', { headers: { Accept: 'application/json' } }),
    ]);

    const datosTop = await topResp.json();
    const datosSemana = await semanaResp.json();
    const datosClientes = await clientesResp.json();
    const datosProductos = await productosResp.json();

    setTop({
      columns: Array.isArray(datosTop.columns) ? datosTop.columns : [],
      cantidad: Array.isArray(datosTop.cantidad) ? datosTop.cantidad.map(Number) : [],
    });
    setSemana({
      columns: Array.isArray(datosSemana.columns) ? datosSemana.columns : [],
      cantidad: Array.isArray(datosSemana.cantidad) ? datosSemana.cantidad.map(Number) : [],
    });
    setTotales({
      clientes: Number(datosClientes.total || 0),
      productos: Number(datosProductos.total || 0),
    });
  } catch (fallo) {
    setError('No se pudieron cargar las estadísticas. Intenta actualizar.');
  } finally {
    setCargando(false);
  }
};
cargar();

const suma = (lista) => (Array.isArray(lista) ? lista.reduce((total, valor) => total + (Number(valor) || 0), 0) : 0);

const totalTop = () => suma(top().cantidad);
const totalSemana = () => suma(semana().cantidad);

const formatoNumero = (valor) => Number(valor || 0).toLocaleString('es-CR');

const etiquetaCorta = (texto) => {
  const limpio = String(texto || '');
  return limpio.length > 26 ? `${limpio.slice(0, 26)}…` : limpio;
};

const segmentos = () => {
  const total = totalTop();
  if (!total) return [];
  let acumulado = 0;

  return top().cantidad.map((cantidad, indice) => {
    const porcentaje = (cantidad / total) * 100;
    const segmento = {
      color: COLORES[indice % COLORES.length],
      nombre: top().columns[indice] || `Producto ${indice + 1}`,
      cantidad,
      porcentaje,
      offset: 100 - acumulado,
    };
    acumulado += porcentaje;
    return segmento;
  });
};

const barras = () => {
  const valores = semana().cantidad;
  const maximo = Math.max(...valores, 1);

  return semana().columns.map((dia, indice) => ({
    dia,
    valor: Number(valores[indice] || 0),
    alto: Math.max(4, Math.round(((Number(valores[indice]) || 0) / maximo) * 100)),
  }));
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Dashboard</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} ?disabled=${cargando()} class="btn btn-outline-secondary btn-sm">
        ${cargando() ? 'Actualizando…' : 'Actualizar'}
      </button>
    </div>
  </header>

  ${__when(error(), () => __html`
    <div class="app-aviso app-aviso-error">${error()}</div>
  `)}

  <div class="app-tarjetas-resumen">
    <div class="app-resumen-card">
      <span>Clientes activos</span>
      <strong>${formatoNumero(totales().clientes)}</strong>
    </div>
    <div class="app-resumen-card">
      <span>Productos activos</span>
      <strong>${formatoNumero(totales().productos)}</strong>
    </div>
    <div class="app-resumen-card">
      <span>Unidades top 6 (30 días)</span>
      <strong>${formatoNumero(totalTop())}</strong>
    </div>
    <div class="app-resumen-card">
      <span>Ventas de la semana</span>
      <strong>${formatoNumero(totalSemana())}</strong>
    </div>
  </div>

  <div class="app-dashboard-paneles">
    <section class="app-panel">
      <header class="app-panel-cabecera">
        <h2>6 productos con más ventas (30 días)</h2>
      </header>

      ${__when(cargando(), () => __html`
        <p class="app-nota">Cargando estadísticas…</p>
      `, __when(segmentos().length === 0, () => __html`
        <p class="app-nota">Sin datos de ventas en el período.</p>
      `, () => __html`
        <div class="app-donut-contenedor">
          <svg viewBox="0 0 42 42" role="img" aria-label="Productos más vendidos" class="app-donut">
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="6"></circle>
            <g transform="rotate(-90 21 21)">
              ${__repeat(segmentos(), (segmento, __indice) => segmento.nombre, (segmento, __indice) => __html`
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke=${segmento.color} stroke-width="6" stroke-dasharray=${`${segmento.porcentaje} ${100 - segmento.porcentaje}`} stroke-dashoffset=${segmento.offset}></circle>
              `)}
            </g>
          </svg>

          <ul class="app-leyenda">
            ${__repeat(segmentos(), (segmento, __indice) => segmento.nombre, (segmento, __indice) => __html`
              <li>
                <span style=${`background: ${segmento.color}`} class="app-leyenda-color"></span>
                <span class="app-leyenda-nombre">${etiquetaCorta(segmento.nombre)}</span>
                <strong>${formatoNumero(segmento.cantidad)}</strong>
              </li>
            `)}
          </ul>
        </div>
      `))}
    </section>

    <section class="app-panel">
      <header class="app-panel-cabecera">
        <h2>Ventas diarias de la semana</h2>
      </header>

      ${__when(cargando(), () => __html`
        <p class="app-nota">Cargando estadísticas…</p>
      `, __when(barras().length === 0, () => __html`
        <p class="app-nota">Sin datos para esta semana.</p>
      `, () => __html`
        <div role="img" aria-label="Ventas diarias de la semana" class="app-barras">
          ${__repeat(barras(), (barra, __indice) => barra.dia, (barra, __indice) => __html`
            <div class="app-barra-columna">
              <div class="app-barra-valor">${barra.valor}</div>
              <div class="app-barra-fondo">
                <div style=${`height: ${barra.alto}%`} class="app-barra-relleno"></div>
              </div>
              <div class="app-barra-dia">${barra.dia}</div>
            </div>
          `)}
        </div>
      `))}
    </section>
  </div>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
