/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/seccion-pendiente.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';


__defineComponent("seccion-pendiente", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Sección en migración</h1>
  </header>

  <p>
    Esta sección todavía no tiene su componente <code>.lumi</code>. Sigue disponible
    en la aplicación anterior mientras se migra.
  </p>

  <p>
    <a href="/app/inicio" class="btn btn-primary btn-sm">Volver al inicio</a>
    <a href="/dashboard" class="btn btn-outline-secondary btn-sm">Abrir aplicación anterior</a>
  </p>
</section>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "",
});
