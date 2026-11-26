/**
 * Lumi · Paginación
 * ------------------------------------------------------------------
 *   <lumi-pagination .page=${pagina} .total=${totalPaginas} .limit=${filas}
 *                     @cambio=${(e) => setPagina(e.detail.page)}
 *                     @limite=${(e) => setFilas(e.detail.limit)}></lumi-pagination>
 */

import { defineComponent } from '../element.js';
import { html, when, repeat, classMap, pageWindow } from '../index.js';

const LIMITES = [20, 50, 100, 500];

defineComponent('lumi-pagination', {
  props: {
    page: { type: Number, default: 1 },
    total: { type: Number, default: 1 },
    limit: { type: Number, default: 0 },
    limits: { type: Array, default: LIMITES },
    info: { type: Boolean, default: true },
  },

  template() {
    const totalPaginas = Math.max(1, Number(this.props.total) || 1);
    const actual = Math.min(Math.max(1, Number(this.props.page) || 1), totalPaginas);

    const ir = (destino) => (event) => {
      if (event) event.preventDefault();
      if (destino < 1 || destino > totalPaginas || destino === actual) return;
      this.emit('cambio', { page: destino });
    };

    return html`
      <div class="lumi-pagination d-flex align-items-center flex-wrap" style="gap: 12px">
        ${when(
          this.props.info,
          () => html`<span class="text-muted small">Página ${actual} de ${totalPaginas}</span>`
        )}

        <ul class="pagination mb-0">
          <li class=${classMap({ 'page-item': true, disabled: actual <= 1 })}>
            <a class="page-link" href="#" aria-label="Anterior" @click=${ir(actual - 1)}>‹</a>
          </li>

          ${repeat(
            pageWindow(actual, totalPaginas),
            (item, index) => `${index}-${item}`,
            (item) =>
              item === '…'
                ? html`<li class="page-item disabled"><span class="page-link">…</span></li>`
                : html`<li class=${classMap({ 'page-item': true, active: item === actual })}>
                    <a class="page-link" href="#" @click=${ir(item)}>${item}</a>
                  </li>`
          )}

          <li class=${classMap({ 'page-item': true, disabled: actual >= totalPaginas })}>
            <a class="page-link" href="#" aria-label="Siguiente" @click=${ir(actual + 1)}>›</a>
          </li>
        </ul>

        ${when(
          this.props.limit > 0,
          () => html`
            <select
              class="form-control form-control-sm"
              style="width: auto"
              aria-label="Filas por página"
              @change=${(event) => this.emit('limite', { limit: Number(event.target.value) })}
            >
              ${repeat(
                this.props.limits,
                (numero) => numero,
                (numero) => html`<option value=${numero} ?selected=${numero === this.props.limit}>
                  ${numero} por página
                </option>`
              )}
            </select>`
        )}
      </div>`;
  },
});
