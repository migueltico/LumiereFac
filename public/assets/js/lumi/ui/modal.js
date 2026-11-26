/**
 * Lumi · Modal
 * ------------------------------------------------------------------
 *   <lumi-modal .open=${abierto} titulo="Editar"
 *               .content=${html`<p>Formulario…</p>`}
 *               @cerrar=${() => setAbierto(false)}></lumi-modal>
 *
 * Se dibuja en un portal (fuera del árbol), bloquea el scroll, cierra con
 * Escape o clic en el fondo, y enfoca la caja al abrir.
 * También acepta `.footer` con botones.
 */

import { defineComponent } from '../element.js';
import { html, when, classMap } from '../index.js';
import { portal } from '../portal.js';
import { watch } from '../reactivity.js';

const ESTILOS = `
.lumi-modal-fondo { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); display: flex; align-items: flex-start; justify-content: center; padding: 48px 16px; z-index: 1050; overflow: auto; }
.lumi-modal-caja { background: #fff; border-radius: 12px; width: 100%; max-width: 520px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25); outline: none; }
.lumi-modal-sm { max-width: 380px; }
.lumi-modal-lg { max-width: 820px; }
.lumi-modal-cabecera { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid #e5e7eb; }
.lumi-modal-cabecera h3 { margin: 0; font-size: 18px; }
.lumi-modal-cerrar { border: 0; background: transparent; font-size: 22px; line-height: 1; cursor: pointer; color: #64748b; }
.lumi-modal-cuerpo { padding: 20px; }
.lumi-modal-pie { padding: 14px 20px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; }
`;

defineComponent('lumi-modal', {
  props: {
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    content: null,
    footer: null,
    size: { type: String, default: '' },
    closeOnBackdrop: { type: Boolean, default: true },
    closeOnEscape: { type: Boolean, default: true },
  },

  styles: ESTILOS,

  setup({ onCleanup }) {
    const stop = watch(
      () => this.props.open,
      (abierto) => {
        document.body.style.overflow = abierto ? 'hidden' : '';
      }
    );

    onCleanup(() => {
      stop();
      document.body.style.overflow = '';
    });

    return {};
  },

  onConnected() {
    this._alTeclear = (event) => {
      if (event.key === 'Escape' && this.props.open && this.props.closeOnEscape) this.emit('cerrar');
    };
    document.addEventListener('keydown', this._alTeclear);
  },

  onDisconnected() {
    document.removeEventListener('keydown', this._alTeclear);
  },

  template() {
    if (!this.props.open) return html`<!--lumi-modal-cerrado-->`;

    const cerrar = () => this.emit('cerrar');

    return portal(
      html`
        <div
          class="lumi-modal-fondo"
          @click=${(event) => {
            if (event.target === event.currentTarget && this.props.closeOnBackdrop) cerrar();
          }}
        >
          <div
            class=${classMap({
              'lumi-modal-caja': true,
              [`lumi-modal-${this.props.size}`]: Boolean(this.props.size),
            })}
            role="dialog"
            aria-modal="true"
            ref=${(element) => {
              if (element && !element.dataset.lumiFoco) {
                element.dataset.lumiFoco = '1';
                element.setAttribute('tabindex', '-1');
                element.focus();
              }
            }}
          >
            <header class="lumi-modal-cabecera">
              <h3>${this.props.title}</h3>
              <button type="button" class="lumi-modal-cerrar" aria-label="Cerrar" @click=${cerrar}>
                ×
              </button>
            </header>

            <div class="lumi-modal-cuerpo">${this.props.content}</div>

            ${when(
              this.props.footer,
              () => html`<footer class="lumi-modal-pie">${this.props.footer}</footer>`
            )}
          </div>
        </div>
      `,
      'body'
    );
  },
});
