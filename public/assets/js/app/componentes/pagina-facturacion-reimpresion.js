/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-facturacion-reimpresion.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';
import { imprimirHtml } from '/js/app/impresion.js';

__defineComponent("pagina-facturacion-reimpresion", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const [busqueda, setBusqueda] = signal('');
const [contenido, setContenido] = signal('');
const [cargando, setCargando] = signal(false);
const [aviso, setAviso] = signal('');

let temporizador = null;
const mostrarAviso = (texto) => {
  setAviso(texto);
  clearTimeout(temporizador);
  temporizador = setTimeout(() => setAviso(''), 4000);
};
onCleanup(() => clearTimeout(temporizador));

/** Mismo flujo del legacy: buscar por #; vacío lista las últimas 100 del usuario. */
const buscar = async () => {
  setCargando(true);
  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', busqueda().trim());
    const respuesta = await fetch('/facturacion/searchFacByNumber', { method: 'POST', body: cuerpo });
    setContenido(await respuesta.text());
  } catch (error) {
    mostrarAviso('No se pudieron buscar las facturas');
  } finally {
    setCargando(false);
  }
};

const imprimirCopia = async (fac) => {
  try {
    const cuerpo = new FormData();
    cuerpo.append('fac', fac);
    const respuesta = await fetch('/facturacion/reprintFact', { method: 'POST', body: cuerpo });
    const html = await respuesta.text();

    if (!html || html.includes('Fatal error')) {
      mostrarAviso('No se pudo generar la copia de la factura');
      return;
    }

    imprimirHtml(html);
  } catch (error) {
    mostrarAviso('Error de conexión al reimprimir');
  }
};

const alClicContenido = (evento) => {
  // El HTML del servidor trae acordeones Bootstrap; sin Bootstrap los abrimos a mano.
  const cabecera = evento.target.closest ? evento.target.closest('.app-reimpresion .card-header button[data-target]') : null;
  if (cabecera) {
    const destino = document.querySelector(cabecera.dataset.target);
    if (destino) {
      destino.classList.toggle('show');
      cabecera.setAttribute('aria-expanded', destino.classList.contains('show') ? 'true' : 'false');
    }
    return;
  }

  const boton = evento.target.closest ? evento.target.closest('.execute_reprint') : null;
  if (!boton) return;
  imprimirCopia(boton.dataset.fac);
};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Reimpresión de facturas</h1>
  </header>

  ${__when(aviso(), () => __html`
    <div class="app-aviso">${aviso()}</div>
  `)}

  <div class="card mb-3">
    <div class="card-body">
      <h3>Busqueda por #factura</h3>
      <hr />
      <div class="input-group mb-3">
        <div class="input-group-prepend">
          <label type="button" @click=${buscar} class="btn btn-outline-secondary">Buscar</label>
        </div>
        <input type="text" autocomplete="off" placeholder="Buscar por # de Factura" .value=${busqueda()} @input=${(e) => setBusqueda(e.target.value)} @keydown=${(e) => { if (e.key === 'Enter') buscar(); }} class="form-control" />
      </div>

      <div class="alert alert-warning">
        Recibos de abonos o apartados no estan disponibles para una impresion correcta
      </div>

      ${__when(cargando(), () => __html`
        <p class="app-nota">Buscando…</p>
      `, __when(contenido(), () => __html`
        <div @click=${alClicContenido} class="row p-2 app-reimpresion">
          ${__unsafeHTML(contenido())}
        </div>
      `, () => __html`
        <p class="app-nota">Escribe un número de factura y presiona Buscar. Déjalo vacío para ver las últimas 100 facturas.</p>
      `))}
    </div>
  </div>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
