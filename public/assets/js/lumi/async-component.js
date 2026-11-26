/**
 * Lumi · Componentes asíncronos
 * ------------------------------------------------------------------
 * Define una etiqueta que carga su implementación bajo demanda.
 *
 *   defineAsyncComponent('reportes-panel', () => import('./reportes.js'), {
 *     component: 'reportes-panel-real',
 *   });
 *
 * Mientras carga muestra un aviso; si falla, otro. El módulo puede exportar
 * `{ tag }`, `default` o `component`; si no exporta nada, se usa la opción
 * `component` (útil cuando el módulo solo registra el componente).
 */

import { defineComponent } from './element.js';
import { html } from './template.js';

export function defineAsyncComponent(tag, loader, options = {}) {
  defineComponent(tag, {
    state: () => ({ estado: 'cargando', error: null }),

    onConnected() {
      if (this._iniciado) return;
      this._iniciado = true;
      this._cargar();
    },

    methods: {
      async _cargar() {
        try {
          const module = await loader();
          const inner =
            (module && (module.tag || module.default || module.component)) || options.component;

          if (!inner) {
            throw new Error('defineAsyncComponent: el módulo no exporta un tag y no se indicó component');
          }

          this._inner = inner;
          this.state.estado = 'listo';
        } catch (error) {
          this.state.error = error;
          this.state.estado = 'error';
        }
      },
    },

    template() {
      if (this.state.estado === 'cargando') {
        return options.loading
          ? options.loading()
          : html`<p class="lumi-cargando" data-lumi-loading>Cargando…</p>`;
      }

      if (this.state.estado === 'error') {
        const error = this.state.error;
        return options.error
          ? options.error(error)
          : html`<p class="lumi-error" data-lumi-error>No se pudo cargar: ${error.message}</p>`;
      }

      const inner = this._inner;
      return html`<div
        ref=${(host) => {
          if (host.dataset.lumiAsync === inner) return;
          host.dataset.lumiAsync = inner;
          host.replaceChildren(document.createElement(inner));
        }}
      ></div>`;
    },
  });
}
