/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/pagina-inicio.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';


__defineComponent("pagina-inicio", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const sesion = window.__LUMI_SESION__ || {};

    const __plantilla = () => __html`<section class="app-pagina">
  <header class="app-cabecera">
    <h1>Hola, ${sesion.nombre || sesion.usuario || 'bienvenido'}</h1>
  </header>

  <p>
    Lumiere ya corre como una SPA con componentes <code>.lumi</code>. El servidor
    entrega la sesión, el menú y los datos; las secciones se navegan con el router
    de Lumi sin recargar la página.
  </p>

  <div class="app-tarjetas">
    <a href="/app/clientes" class="app-tarjeta">
      <strong>Clientes</strong>
      <span>Búsqueda, alta, edición y eliminación lógica</span>
    </a>
    <div class="app-tarjeta">
      <strong>Inventario</strong>
      <span>En migración a componentes .lumi</span>
    </div>
    <div class="app-tarjeta">
      <strong>Facturación</strong>
      <span>En migración a componentes .lumi</span>
    </div>
    <div class="app-tarjeta">
      <strong>Admin</strong>
      <span>En migración a componentes .lumi</span>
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
