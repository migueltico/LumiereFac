/**
 * Lumi · Pestañas
 * ------------------------------------------------------------------
 *   <lumi-tabs .tabs=${[
 *       { id: 'datos', label: 'Datos', content: html`<p>…</p>` },
 *       { id: 'historial', label: 'Historial', content: html`<p>…</p>` },
 *     ]}
 *     active="datos"
 *     @cambio=${(e) => setActiva(e.detail.id)}></lumi-tabs>
 */

import { defineComponent } from '../element.js';
import { html, repeat, classMap } from '../index.js';

const ESTILOS = `
.lumi-tabs-nav { display: flex; gap: 4px; border-bottom: 1px solid #e5e7eb; margin-bottom: 12px; }
.lumi-tab { border: 0; background: transparent; padding: 8px 12px; cursor: pointer; border-bottom: 2px solid transparent; color: #475569; font: inherit; }
.lumi-tab-activa { color: #0f172a; border-bottom-color: #0192ec; font-weight: 600; }
`;

defineComponent('lumi-tabs', {
  props: {
    tabs: { type: Array, default: [] },
    active: { type: String, default: '' },
  },

  styles: ESTILOS,

  template() {
    const tabs = Array.isArray(this.props.tabs) ? this.props.tabs : [];
    const activa = tabs.find((tab) => tab.id === this.props.active) || tabs[0];

    return html`
      <div class="lumi-tabs">
        <div class="lumi-tabs-nav" role="tablist">
          ${repeat(
            tabs,
            (tab) => tab.id,
            (tab) => html`<button
              type="button"
              role="tab"
              class=${classMap({ 'lumi-tab': true, 'lumi-tab-activa': Boolean(activa && tab.id === activa.id) })}
              aria-selected=${activa && tab.id === activa.id ? 'true' : 'false'}
              @click=${() => this.emit('cambio', { id: tab.id })}
            >${tab.label}</button>`
          )}
        </div>

        <div class="lumi-tabs-panel" role="tabpanel">
          ${activa ? activa.content : ''}
        </div>
      </div>`;
  },
});
