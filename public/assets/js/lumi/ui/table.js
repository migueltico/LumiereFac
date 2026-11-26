/**
 * Lumi · Tabla
 * ------------------------------------------------------------------
 *   <lumi-table
 *     .columns=${[
 *       { key: 'nombre', label: 'Nombre' },
 *       { key: 'total', label: 'Total', align: 'right', render: (fila) => `₡${fila.total}` },
 *     ]}
 *     .rows=${filas}
 *     row-key="id"
 *     @fila=${(e) => abrir(e.detail.fila)}></lumi-table>
 *
 * Estados: cargando, vacío. Columnas con `render` reciben (fila, índice).
 */

import { defineComponent } from '../element.js';
import { html, when, repeat, classMap } from '../index.js';

defineComponent('lumi-table', {
  state: () => ({ ordenKey: '', ordenDir: 'asc' }),

  css: `
    & .lumi-th-orden { cursor: pointer; user-select: none; }
    & .lumi-th-orden:hover { color: #0192ec; }
    & .lumi-th-activa { color: #0192ec; }
  `,

  props: {
    columns: { type: Array, default: [] },
    rows: { type: Array, default: [] },
    rowKey: { type: String, default: '' },
    loading: { type: Boolean, default: false },
    empty: { type: String, default: 'Sin datos' },
    hover: { type: Boolean, default: true },
    striped: { type: Boolean, default: false },
    sortable: { type: Boolean, default: false },
  },

  methods: {
    ordenar(columna) {
      if (!this.props.sortable || columna.sortable === false) return;
      const key = columna.key;
      this.state.ordenDir = this.state.ordenKey === key && this.state.ordenDir === 'asc' ? 'desc' : 'asc';
      this.state.ordenKey = key;
      this.emit('orden', { key, dir: this.state.ordenDir });
    },
  },

  template() {
    const columns = Array.isArray(this.props.columns) ? this.props.columns : [];
    const filas = [...(Array.isArray(this.props.rows) ? this.props.rows : [])];
    const columnas = Math.max(1, columns.length);
    const ordenKey = this.state.ordenKey;

    if (this.props.sortable && ordenKey) {
      const columnaOrden = columns.find((columna) => columna.key === ordenKey);
      const tipo = columnaOrden ? columnaOrden.type : undefined;
      const direccion = this.state.ordenDir === 'desc' ? -1 : 1;

      filas.sort((a, b) => {
        const valorA = a ? a[ordenKey] : '';
        const valorB = b ? b[ordenKey] : '';
        if (tipo === 'number') return (Number(valorA) - Number(valorB)) * direccion;
        return String(valorA ?? '').localeCompare(String(valorB ?? ''), 'es', { numeric: true }) * direccion;
      });
    }

    const clave = (fila, indice) => {
      if (typeof this.props.rowKey === 'function') return this.props.rowKey(fila, indice);
      if (this.props.rowKey && fila) return fila[this.props.rowKey];
      return indice;
    };

    return html`
      <div class="table-responsive">
        <table
          class=${classMap({
            table: true,
            'table-hover': this.props.hover,
            'table-striped': this.props.striped,
            'mb-0': true,
            'lumi-table-ordenable': this.props.sortable,
          })}
        >
          <thead>
            <tr>
              ${repeat(
                columns,
                (columna, indice) => columna.key || indice,
                (columna) => html`<th
                  style=${columna.width ? `width:${columna.width}` : ''}
                  class=${classMap({
                    'lumi-th-orden': this.props.sortable && columna.sortable !== false,
                    'lumi-th-activa': ordenKey === columna.key,
                  })}
                  @click=${() => this.ordenar(columna)}
                >
                  ${columna.label || columna.key}
                  ${ordenKey === columna.key ? (this.state.ordenDir === 'asc' ? ' ▲' : ' ▼') : ''}
                </th>`
              )}
            </tr>
          </thead>
          <tbody>
            ${when(
              this.props.loading,
              () => html`<tr>
                <td colspan=${columnas} class="text-center text-muted py-4">Cargando…</td>
              </tr>`,
              () =>
                when(
                  filas.length === 0,
                  () => html`<tr>
                    <td colspan=${columnas} class="text-center text-muted py-4">${this.props.empty}</td>
                  </tr>`,
                  () => html`
                    ${repeat(
                      filas,
                      (fila, indice) => clave(fila, indice),
                      (fila, indice) => html`
                        <tr @click=${() => this.emit('fila', { fila, indice })}>
                          ${repeat(
                            columns,
                            (columna, posicion) => columna.key || posicion,
                            (columna) => html`<td style=${columna.align ? `text-align:${columna.align}` : ''}>
                              ${typeof columna.render === 'function'
                                ? columna.render(fila, indice)
                                : fila && fila[columna.key] != null
                                  ? fila[columna.key]
                                  : ''}
                            </td>`
                          )}
                        </tr>`
                    )}`
                )
            )}
          </tbody>
        </table>
      </div>`;
  },
});
