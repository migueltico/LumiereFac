/**
 * Lumi · Contexto (provide / inject)
 * ------------------------------------------------------------------
 * Evita pasar props por varios niveles. Un ancestro provee un valor y
 * cualquier descendiente lo busca subiendo por el DOM (y cruzando Shadow DOM).
 *
 *   // en el ancestro
 *   this.provide('usuario', { nombre: 'Admin' });
 *
 *   // en el descendiente
 *   const usuario = this.inject('usuario');
 *
 * Para valores que cambian, provee una señal o un objeto reactivo: se
 * comparte la misma referencia y las lecturas siguen siendo reactivas.
 */

const providers = new WeakMap();

function parentOf(node) {
  if (!node) return null;
  if (node.parentElement) return node.parentElement;
  const root = typeof node.getRootNode === 'function' ? node.getRootNode() : null;
  return root && root.host ? root.host : null;
}

/** Registra un valor en un elemento. Devuelve una función para quitarlo. */
export function provideOn(element, key, value) {
  let map = providers.get(element);
  if (!map) {
    map = new Map();
    providers.set(element, map);
  }
  map.set(key, value);
  return () => {
    map.delete(key);
  };
}

/** Busca un valor desde el padre del elemento hacia arriba. */
export function injectFrom(element, key, fallback) {
  let node = parentOf(element);
  while (node) {
    const map = providers.get(node);
    if (map && map.has(key)) return map.get(key);
    node = parentOf(node);
  }
  return typeof fallback === 'function' ? fallback() : fallback;
}
