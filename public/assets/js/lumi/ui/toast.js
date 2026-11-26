/**
 * Lumi · Toasts (avisos)
 * ------------------------------------------------------------------
 *   import { notify } from '/js/lumi/ui/index.js';
 *   notify('Cliente guardado', { tipo: 'exito' });
 *
 * El contenedor se crea solo la primera vez. Cada aviso se cierra al
 * hacer clic o pasado su tiempo.
 */

import { defineComponent } from '../element.js';
import { html, repeat, classMap, signal } from '../index.js';

const [toasts, setToasts] = signal([]);

let siguiente = 1;
let contenedor = null;
const timers = new Map();

const ESTILOS = `
.lumi-toast-caja { position: fixed; right: 16px; bottom: 16px; display: flex; flex-direction: column; gap: 8px; z-index: 1060; }
.lumi-toast { background: #111827; color: #fff; padding: 10px 14px; border-radius: 10px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2); font: 14px/1.4 system-ui, sans-serif; cursor: pointer; max-width: 360px; }
.lumi-toast-exito { background: #166534; }
.lumi-toast-error { background: #991b1b; }
.lumi-toast-aviso { background: #92400e; }
`;

function asegurarContenedor() {
  if (contenedor && contenedor.isConnected) return contenedor;
  contenedor = document.createElement('lumi-toasts');
  document.body.appendChild(contenedor);
  return contenedor;
}

export function notify(message, options = {}) {
  const id = siguiente++;
  const duracion = options.duracion === undefined ? 4000 : options.duracion;

  setToasts([...toasts(), { id, message, tipo: options.tipo || 'info' }]);
  asegurarContenedor();

  if (duracion > 0) {
    timers.set(
      id,
      setTimeout(() => dismiss(id), duracion)
    );
  }

  return id;
}

export function dismiss(id) {
  const timer = timers.get(id);
  if (timer) {
    clearTimeout(timer);
    timers.delete(id);
  }
  setToasts(toasts().filter((toast) => toast.id !== id));
}

export function clearToasts() {
  for (const timer of timers.values()) clearTimeout(timer);
  timers.clear();
  setToasts([]);
}

defineComponent('lumi-toasts', {
  styles: ESTILOS,
  template() {
    return html`
      <div class="lumi-toast-caja" role="status" aria-live="polite">
        ${repeat(
          toasts(),
          (toast) => toast.id,
          (toast) => html`<div
            class=${classMap({ 'lumi-toast': true, [`lumi-toast-${toast.tipo}`]: true })}
            @click=${() => dismiss(toast.id)}
          >${toast.message}</div>`
        )}
      </div>`;
  },
});
