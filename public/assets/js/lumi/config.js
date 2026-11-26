/**
 * Lumi · configuración global y avisos de desarrollo
 * ------------------------------------------------------------------
 * `configure({ warnings: false })` silencia los avisos.
 * `configure({ autoBatch: true })` agrupa las escrituras síncronas y
 * renderiza una sola vez en el siguiente microtask (estilo React 18).
 */

const state = {
  warnings: true,
  autoBatch: false,
};

const warned = new Set();

export function configure(options = {}) {
  Object.assign(state, options);
  return { ...state };
}

export function getConfig() {
  return state;
}

/** Aviso que solo se muestra una vez por clave. */
export function warnOnce(key, message) {
  if (!state.warnings || warned.has(key)) return;
  warned.add(key);
  console.warn(message);
}

/** Aviso normal (respeta el interruptor global). */
export function warn(message) {
  if (!state.warnings) return;
  console.warn(message);
}
