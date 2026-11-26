/**
 * Lumi · Consultas reactivas
 * ------------------------------------------------------------------
 * Un recurso que se recarga solo cuando cambian sus parámetros.
 *
 *   const [pagina, setPagina] = signal(1);
 *   const [busqueda, setBusqueda] = signal('');
 *
 *   const lista = createQuery(
 *     ({ page, search }, { signal }) =>
 *       fetch(`/clientes/lista.json?page=${page}&search=${search}`, { signal }).then(r => r.json()),
 *     { params: () => ({ page: pagina(), search: busqueda() }) }
 *   );
 *
 * La respuesta anterior se descarta, la petición anterior se aborta y el
 * componente solo tiene que leer lista.data(), lista.loading(), lista.error().
 */

import { effect } from './reactivity.js';
import { resource } from './async.js';

function safeKey(equals, args) {
  try {
    return equals ? equals(args) : JSON.stringify(args);
  } catch (thrown) {
    return String(args);
  }
}

export function createQuery(fetcher, options = {}) {
  const params = options.params || (() => ({}));
  const equals = options.equals;
  const immediate = options.immediate !== false;

  const state = resource((args, context) => fetcher(args, context), {
    immediate: false,
    initial: options.initial,
    dedupe: options.dedupe,
    retry: options.retry,
    poll: options.poll,
    key: options.key,
  });

  let lastKey;
  let first = true;
  let stopEffect = null;

  const cargar = (args) => {
    const key = safeKey(equals, args);
    if (!first && key === lastKey) return;
    first = false;
    lastKey = key;
    state.load(args);
  };

  if (immediate) {
    stopEffect = effect(() => {
      cargar(params());
    });
    if (typeof options.onCleanup === 'function') options.onCleanup(stopEffect);
  }

  return {
    ...state,
    refresh: () => {
      first = true;
      lastKey = undefined;
      cargar(params());
    },
    stop() {
      if (stopEffect) {
        stopEffect();
        stopEffect = null;
      }
    },
  };
}
