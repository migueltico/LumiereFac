/**
 * Lumi · Store
 * ------------------------------------------------------------------
 * Estado compartido reactivo: cualquier componente que lea una propiedad
 * se entera del cambio, sin suscripciones manuales.
 *
 *   const contador = createStore({ total: 0 });
 *   contador.state.total += 1;
 *
 * Con persistencia:
 *   const prefs = createStore({ filas: 20 }, { persist: 'app:prefs' });
 */

import { effect, reactive, toRaw } from './reactivity.js';
import { readPersisted, writePersisted, onStorage } from './storage.js';

export function createStore(initial = {}, options = {}) {
  const snapshot = { ...initial };

  const saved = options.persist ? readPersisted(options.persist, options) : undefined;
  const base =
    saved && typeof saved === 'object' && !Array.isArray(saved)
      ? { ...snapshot, ...saved }
      : { ...snapshot };

  const state = reactive({ ...base });
  const listeners = new Set();

  let writeTimer = null;
  let applyingRemote = false;
  let stopDetach = null;

  const notify = () => {
    for (const listener of [...listeners]) {
      try {
        listener(state);
      } catch (error) {
        console.error('[lumi] error en un suscriptor del store', error);
      }
    }
  };

  const write = () => {
    writeTimer = null;
    writePersisted(options.persist, toRaw(state), options);
  };

  const scheduleWrite = () => {
    if (!options.persist || applyingRemote) return;
    if (writeTimer) clearTimeout(writeTimer);
    const delay = options.debounce ?? 80;
    if (delay > 0) writeTimer = setTimeout(write, delay);
    else write();
  };

  // Un solo efecto sigue todas las claves: avisa a los suscriptores y, si
  // hay persistencia, guarda el estado.
  const stopEffect = effect(() => {
    for (const key of Object.keys(state)) void state[key];
    notify();
    scheduleWrite();
  });

  if (options.persist && options.sync !== false) {
    stopDetach = onStorage(options.persist, (remote) => {
      if (!remote || typeof remote !== 'object') return;
      applyingRemote = true;
      if (writeTimer) {
        clearTimeout(writeTimer);
        writeTimer = null;
      }
      for (const key of Object.keys(remote)) state[key] = remote[key];
      applyingRemote = false;
    });
  }

  function reset() {
    for (const key of Object.keys(snapshot)) state[key] = snapshot[key];
    return state;
  }

  function subscribe(listener) {
    listeners.add(listener);
    listener(state);
    return () => listeners.delete(listener);
  }

  function destroy() {
    if (writeTimer) clearTimeout(writeTimer);
    if (stopDetach) stopDetach();
    stopEffect();
    listeners.clear();
  }

  return { state, subscribe, reset, destroy, initial: snapshot };
}
