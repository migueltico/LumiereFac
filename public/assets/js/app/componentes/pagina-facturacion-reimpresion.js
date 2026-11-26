/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-reimpresion.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal, html } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

__defineComponent("pagina-facturacion-reimpresion", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const TIPOS = ['Local', 'Envío', 'Apartado'];

const [facturas, setFacturas] = signal([]);
const [cargando, setCargando] = signal(true);
const [aviso, setAviso] = signal('');
const [busqueda, setBusqueda] = signal('');
const [reimprimiendo, setReimprimiendo] = signal(false);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const cargar = async () => {
  setCargando(true);
  try {
    const respuesta = await fetch('/facturacion/reprint.json', { headers: { Accept: 'application/json' } });
    const datos = await respuesta.json();
    setFacturas(Array.isArray(datos.items) ? datos.items : []);
  } catch (error) {
    mostrarAviso('No se pudieron cargar las facturas reimprimibles');
  } finally {
    setCargando(false);
  }
};
cargar();

const formatoMoneda = (valor) =>
  `₡ ${Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const abrirReporte = async (consecutivo) => {
  if (reimprimiendo()) return;
  setReimprimiendo(true);

  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', consecutivo);
    const respuesta = await fetch('/facturacion/searchFacByNumberGeneral', { method: 'POST', body: cuerpo });
    const htmlReporte = await respuesta.text();

    if (!htmlReporte || htmlReporte.includes('Fatal error')) {
      mostrarAviso('No se pudo generar el reporte de la factura');
      return;
    }

    const ventana = window.open('', '_blank');
    if (!ventana) {
      mostrarAviso('El navegador bloqueó la ventana de impresión');
      return;
    }

    ventana.document.open();
    ventana.document.write(htmlReporte);
    ventana.document.close();
    ventana.focus();
    setTimeout(() => ventana.print(), 400);
  } catch (error) {
    mostrarAviso('Error de conexión al generar la reimpresión');
  } finally {
    setReimprimiendo(false);
  }
};

const buscar = () => {
  const numero = busqueda().trim();
  if (!numero) {
    mostrarAviso('Escribe el número de factura a reimprimir');
    return;
  }
  if (!/^\d+$/.test(numero)) {
    mostrarAviso('El número de factura debe ser numérico');
    return;
  }
  abrirReporte(Number(numero));
};

const columnas = [
  { key: 'consecutivo', label: '# Factura', align: 'center', width: '110px', type: 'number' },
  { key: 'fechaFormat', label: 'Fecha', align: 'center' },
  { key: 'cliente', label: 'Cliente' },
  { key: 'tipo', label: 'Tipo', align: 'center', render: (fila) => TIPOS[Number(fila.tipo) - 1] || fila.tipo },
  { key: 'total', label: 'Total', align: 'right', type: 'number', render: (fila) => formatoMoneda(fila.total) },
  {
    key: 'acciones',
    label: 'Acción',
    width: '130px',
    sortable: false,
    render: (fila) =>
      html`<button type="button" class="btn btn-success btn-sm" data-accion="reimprimir" data-id=${fila.consecutivo}>Reimprimir</button>`,
  },
];

const alClicTabla = (evento) => {
  const boton = evento.target.closest ? evento.target.closest('button[data-accion]') : null;
  if (!boton) return;
  abrirReporte(Number(boton.dataset.id));
};

    const __plantilla = () => __html`<section @click=${alClicTabla} class="app-pagina">
  <header class="app-cabecera">
    <h1>Reimpresión de facturas</h1>
    <div class="app-cabecera-acciones">
      <button type="button" @click=${cargar} class="btn btn-outline-secondary btn-sm">Actualizar</button>
    </div>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-ayuda">
    <p>Puedes reimprimir cualquiera de tus últimas facturas o buscar una por número. El reporte se abre en una ventana lista para imprimir.</p>
  </div>

  <div style="margin-bottom: 14px" class="app-busqueda">
    <input placeholder="Buscar por # de factura" .value=${busqueda()} @input=${(evento) => setBusqueda(evento.target.value)} class="form-control" />
    <button type="button" @click=${buscar} ?disabled=${reimprimiendo()} class="btn btn-primary btn-sm">Buscar y reimprimir</button>
  </div>

  <lumi-table .columns=${columnas} .rows=${facturas()} row-key="consecutivo" .loading=${cargando()} empty="No hay facturas para reimprimir" sortable></lumi-table>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
