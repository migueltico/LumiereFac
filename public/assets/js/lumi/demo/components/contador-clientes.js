/**
 * Componente de ejemplo que se registra solo al importarse.
 * Se usa desde demo/embed.html con data-lumi-module.
 */

import { html, defineComponent } from '../../index.js';

defineComponent('demo-contador-clientes', {
  props: { sucursal: '', total: 0, limite: 20 },

  html() {
    return html`
      <div class="contador-clientes">
        <div class="numero">${this.props.total}</div>
        <div class="detalle">
          <strong>clientes en ${this.props.sucursal}</strong>
          <span>límite de ${this.props.limite} por página</span>
        </div>
      </div>`;
  },
});
