/**
 * Lumi · Portal
 * ------------------------------------------------------------------
 * Renderiza contenido fuera del árbol del componente (modales, toasts,
 * tooltips) para que no lo recorte un `overflow` ni lo tape un `z-index`.
 *
 *   ${portal(html`<div class="toast">Guardado</div>`, 'body')}
 *
 * El contenido se limpia solo cuando el componente que lo declara se quita.
 */

import { defineComponent } from './element.js';
import { html, render, update, unmount } from './template.js';
import { effect } from './reactivity.js';

defineComponent('lumi-portal', {
  props: { target: 'body', content: null },

  onConnected() {
    if (this._portalStop) return;

    // Se sigue el destino y el contenido: las propiedades pueden llegar
    // después de conectar (enlaces .prop de la plantilla del padre).
    this._portalStop = effect(() => {
      const target = this.props.target || 'body';
      const content = this.props.content;

      if (!this._portalHost || this._portalTarget !== target) {
        this.muevePortal(target);
      }

      this.pintaPortal(content);
    });
  },

  onDisconnected() {
    if (this._portalStop) {
      this._portalStop();
      this._portalStop = null;
    }
    if (this._portalInstance) {
      unmount(this._portalInstance);
      this._portalInstance = null;
    }
    if (this._portalHost) {
      this._portalHost.remove();
      this._portalHost = null;
    }
    this._portalTarget = null;
  },

  methods: {
    muevePortal(target) {
      if (this._portalInstance) {
        unmount(this._portalInstance);
        this._portalInstance = null;
      }
      if (this._portalHost) this._portalHost.remove();

      const host = typeof target === 'string' ? document.querySelector(target) : target;
      this._portalHost = document.createElement('div');
      this._portalHost.setAttribute('data-lumi-portal', '');
      (host || document.body).appendChild(this._portalHost);
      this._portalTarget = target;
    },

    pintaPortal(content) {
      if (content == null) {
        if (this._portalInstance) {
          unmount(this._portalInstance);
          this._portalInstance = null;
        }
        return;
      }

      if (!this._portalInstance) {
        this._portalInstance = render(this._portalHost, content);
      } else if (!update(this._portalInstance, content)) {
        unmount(this._portalInstance);
        this._portalInstance = render(this._portalHost, content);
      }
    },
  },

  template() {
    return html`<!--lumi-portal-->`;
  },
});

/** Atajo: devuelve la etiqueta del portal lista para usar en una plantilla. */
export function portal(content, target = 'body') {
  return html`<lumi-portal .content=${content} target=${target}></lumi-portal>`;
}
