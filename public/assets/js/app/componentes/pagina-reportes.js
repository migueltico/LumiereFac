/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-reportes.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("pagina-reportes", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const REPORTES = {
  rxfacDia: {
    titulo: 'Reporte de facturas diarias',
    html: '/reportes/rxfacDia',
    pdf: '/reportes/rxfacDiaPDF',
  },
  rxfacDiaDetalle: {
    titulo: 'Reporte de facturas diarias detallado',
    html: '/reportes/rxfacDiaDetalle',
    pdf: '/reportes/rxfacDiaDetallePDF',
    excel: '/reportes/rxfacDiaDetalleExcel/',
  },
  rxfacDiaDetalleMetodoPago: {
    titulo: 'Reporte detallado por método de pago',
    html: '/reportes/rxfacDiaDetalleMetodoPago',
    pdf: '/reportes/rxfacDiaDetalleMetodoPagoPDF',
  },
  rxVentasCliente: {
    titulo: 'Reporte de facturas por cliente',
    html: '/reportes/rxFacturasXCliente',
    pdf: '/reportes/rxFacturasXClientePDF',
  },
};

const fechaLocal = () => {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');
  const dia = String(ahora.getDate()).padStart(2, '0');
  return `${ahora.getFullYear()}-${mes}-${dia}`;
};

const [tipo, setTipo] = signal('');
const [inicio, setInicio] = signal(fechaLocal());
const [fin, setFin] = signal(fechaLocal());
const [metodo, setMetodo] = signal('1');
const [contenido, setContenido] = signal('');
const [cargando, setCargando] = signal(false);
const [aviso, setAviso] = signal('');
const [generado, setGenerado] = signal(false);

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

const parametros = () => {
  const cuerpo = new FormData();
  cuerpo.append('dateInit', inicio());
  cuerpo.append('dateEnd', fin());
  if (tipo() === 'rxfacDiaDetalleMetodoPago') cuerpo.append('metodo', metodo());
  return cuerpo;
};

/**
 * El HTML de reportes trae el modal de detalle con atributos Bootstrap.
 * Dentro del iframe no hay Bootstrap/jQuery, así que agregamos un puente mínimo
 * que abre el detalle con el mismo endpoint del legacy.
 */
const prepararHtmlReporte = (html) => {
  const estilo = [
    '<style>',
    '.modal{display:none;position:fixed;inset:0;z-index:1050;overflow:auto;background:rgba(0,0,0,.5)}',
    '.modal.show{display:block}',
    '.modal-dialog{max-width:1100px;margin:30px auto;background:#fff;border-radius:6px}',
    '.modal-header,.modal-body,.modal-footer{padding:12px}',
    '.modal-header{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #dee2e6}',
    '.modal-footer{border-top:1px solid #dee2e6;text-align:right}',
    '.modal .close{background:none;border:0;font-size:24px;cursor:pointer}',
    '.modal-backdrop{display:none}',
    '</style>',
  ].join('');

  const codigo = [
    '(function(){',
    "var modal=document.getElementById('reportDetalleModal');",
    "function cerrar(){if(modal){modal.classList.remove('show');modal.style.display='none';}}",
    "document.addEventListener('click',function(event){",
    "var enlace=event.target.closest?event.target.closest('.getDataFacModal'):null;",
    "if(enlace){event.preventDefault();var fac=enlace.dataset.id;var cuerpo=new FormData();cuerpo.append('fac',fac);",
    "fetch('/facturacion/searchFacByNumberGeneral',{method:'POST',body:cuerpo}).then(function(r){return r.text();}).then(function(contenido){",
    "var cont=document.getElementById('reportDetalleContent');if(cont){cont.innerHTML=contenido;}",
    "if(modal){modal.classList.add('show');modal.style.display='block';}});return;}",
    "if(event.target.closest&&event.target.closest('[data-dismiss=\"modal\"], #reportDetalleModal .close')){cerrar();}",
    '});',
    '})();',
  ].join('');

  return html + estilo + '<scr' + 'ipt>' + codigo + '</scr' + 'ipt>';
};

const generar = async () => {
  if (!tipo()) {
    mostrarAviso('Selecciona un tipo de reporte');
    return;
  }

  setCargando(true);
  setContenido('');
  setGenerado(false);

  try {
    const respuesta = await fetch(REPORTES[tipo()].html, { method: 'POST', body: parametros() });
    const html = await respuesta.text();

    if (!html || html.includes('Fatal error')) {
      mostrarAviso('No se pudo generar el reporte');
      return;
    }

    setContenido(prepararHtmlReporte(html));
    setGenerado(true);
  } catch (error) {
    mostrarAviso('Error de conexión al generar el reporte');
  } finally {
    setCargando(false);
  }
};

const imprimir = async () => {
  if (!tipo()) {
    mostrarAviso('Selecciona un tipo de reporte');
    return;
  }

  try {
    const respuesta = await fetch(REPORTES[tipo()].pdf, { method: 'POST', body: parametros() });
    const html = await respuesta.text();

    if (!html || html.includes('Fatal error')) {
      mostrarAviso('No se pudo preparar la impresión');
      return;
    }

    const ventana = window.open('', '_blank');
    if (!ventana) {
      mostrarAviso('El navegador bloqueó la ventana de impresión');
      return;
    }

    ventana.document.open();
    ventana.document.write(html);
    ventana.document.close();
    ventana.focus();
    setTimeout(() => ventana.print(), 400);
  } catch (error) {
    mostrarAviso('Error de conexión al preparar la impresión');
  }
};

const descargarExcel = () => {
  if (tipo() !== 'rxfacDiaDetalle') {
    mostrarAviso('El Excel solo está disponible para el reporte detallado');
    return;
  }

  window.open(
    `${REPORTES.rxfacDiaDetalle.excel}?dateInit=${encodeURIComponent(inicio())}&dateEnd=${encodeURIComponent(fin())}`,
    '_blank'
  );
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Reportes</h1>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="app-campos">
    <label class="app-campo ancho">
      <span>Reporte</span>
      <select .value=${tipo()} @change=${(evento) => setTipo(evento.target.value)} class="form-control">
        <option value="">Seleccione un reporte…</option>
        <option value="rxfacDia">1 · Facturas diarias</option>
        <option value="rxfacDiaDetalle">2 · Facturas diarias detallado</option>
        <option value="rxfacDiaDetalleMetodoPago">3 · Detallado por método de pago</option>
        <option value="rxVentasCliente">4 · Facturas por cliente</option>
      </select>
    </label>

    <label class="app-campo">
      <span>Fecha inicio</span>
      <input type="date" .value=${inicio()} @change=${(evento) => setInicio(evento.target.value)} class="form-control" />
    </label>

    <label class="app-campo">
      <span>Fecha final</span>
      <input type="date" .value=${fin()} @change=${(evento) => setFin(evento.target.value)} class="form-control" />
    </label>

    ${__when(tipo() === 'rxfacDiaDetalleMetodoPago', () => __html`
      <label class="app-campo">
        <span>Método de pago</span>
        <select .value=${metodo()} @change=${(evento) => setMetodo(evento.target.value)} class="form-control">
          <option value="1">Efectivo</option>
          <option value="2">Tarjeta</option>
          <option value="3">Transferencia</option>
        </select>
      </label>
    `)}
  </div>

  <div class="app-botones-reporte">
    <button type="button" @click=${generar} ?disabled=${cargando()} class="btn btn-primary btn-sm">
      ${cargando() ? 'Generando…' : 'Generar'}
    </button>
    <button type="button" @click=${imprimir} class="btn btn-info btn-sm">Imprimir / PDF</button>
    ${__when(tipo() === 'rxfacDiaDetalle', () => __html`
      <button type="button" @click=${descargarExcel} class="btn btn-outline-secondary btn-sm">Excel</button>
    `)}
  </div>

  ${__when(generado() && contenido(), () => __html`
    <iframe title="Vista previa del reporte" .srcdoc=${contenido()} class="app-reporte-iframe"></iframe>
  `, __when(!cargando(), () => __html`
    <p class="app-nota">Selecciona un reporte y presiona Generar para ver la vista previa.</p>
  `))}
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "',\n    '.modal{display:none;position:fixed;inset:0;z-index:1050;overflow:auto;background:rgba(0,0,0,.5)}',\n    '.modal.show{display:block}',\n    '.modal-dialog{max-width:1100px;margin:30px auto;background:#fff;border-radius:6px}',\n    '.modal-header,.modal-body,.modal-footer{padding:12px}',\n    '.modal-header{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #dee2e6}',\n    '.modal-footer{border-top:1px solid #dee2e6;text-align:right}',\n    '.modal .close{background:none;border:0;font-size:24px;cursor:pointer}',\n    '.modal-backdrop{display:none}',\n    '",
});
