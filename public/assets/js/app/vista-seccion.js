/**
 * Vista de sección para el shell PHP.
 * ------------------------------------------------------------------
 * Mientras cada sección termina de migrarse a componentes Lumi, esta vista
 * pide el fragmento HTML al endpoint POST de siempre y lo inyecta con jQuery
 * (para que se ejecuten los <script> internos, como hacía loadPage).
 *
 * Cuando una sección ya es 100% Lumi, su ruta puede apuntar directamente al
 * componente en lugar de a esta vista.
 */

import { defineComponent, html } from '/js/lumi/index.js';

defineComponent('vista-seccion', {
  props: { endpoint: '' },

  css: `
    & .vista-cargando { padding: 24px; color: #64748b; }
    & .vista-error { margin: 16px; }
  `,

  script() {
    let contenedor = null;
    let peticion = 0;

    const cargar = async () => {
      if (!contenedor || !this.props.endpoint) return;
      const actual = ++peticion;

      contenedor.innerHTML = '<div class="vista-cargando">Cargando…</div>';

      try {
        const respuesta = await fetch(this.props.endpoint, { method: 'POST' });
        if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
        const markup = await respuesta.text();
        if (actual !== peticion || !contenedor) return;

        if (window.jQuery) window.jQuery(contenedor).html(markup);
        else contenedor.innerHTML = markup;
      } catch (error) {
        if (actual !== peticion || !contenedor) return;
        contenedor.innerHTML =
          '<div class="alert alert-danger vista-error">No se pudo cargar la sección. ' +
          '<a href="/dashboard" class="alert-link">Volver al inicio</a></div>';
        console.error('[vista-seccion]', this.props.endpoint, error);
      }
    };

    return {
      conectar: (elemento) => {
        contenedor = elemento;
        cargar();
      },
    };
  },

  template() {
    return html`<div class="vista-seccion" ref=${this.setup.conectar}></div>`;
  },
});
