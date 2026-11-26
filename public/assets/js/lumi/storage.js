/**
 * Lumi · Persistencia
 * ------------------------------------------------------------------
 * Guarda señales y stores en localStorage/sessionStorage con:
 * versión, migración, TTL, escritura con retardo y sincronización entre
 * pestañas. Si el navegador bloquea el almacenamiento (modo privado), usa
 * memoria y sigue funcionando.
 */

import { signal } from './reactivity.js';

const memory = new Map();

const memoryDriver = {
  getItem: (key) => (memory.has(key) ? memory.get(key) : null),
  setItem: (key, value) => {
    memory.set(key, String(value));
  },
  removeItem: (key) => {
    memory.delete(key);
  },
};

const drivers = new Map();

function driverFor(options = {}) {
  const kind = options.storage || 'local';
  if (kind === 'memory') return memoryDriver;
  if (drivers.has(kind)) return drivers.get(kind);

  try {
    const storage = kind === 'session' ? window.sessionStorage : window.localStorage;
    const probe = '__lumi_probe__';
    storage.setItem(probe, '1');
    storage.removeItem(probe);
    drivers.set(kind, storage);
    return storage;
  } catch (error) {
    drivers.set(kind, memoryDriver);
    return memoryDriver;
  }
}

function parsePayload(raw, options = {}) {
  let payload;
  try {
    payload = JSON.parse(raw);
  } catch (error) {
    return undefined;
  }

  if (!payload || typeof payload !== 'object' || !('d' in payload)) return undefined;

  if (options.ttl && typeof payload.t === 'number' && Date.now() - payload.t > options.ttl) {
    return undefined;
  }

  const version = options.version ?? 1;
  if (payload.v !== version) {
    if (typeof options.migrate === 'function') return options.migrate(payload.d, payload.v);
    return undefined;
  }

  return payload.d;
}

/** Lee un valor persistido. Devuelve undefined si no existe o no es válido. */
export function readPersisted(key, options = {}) {
  const raw = driverFor(options).getItem(key);
  if (raw == null) return undefined;
  return parsePayload(raw, options);
}

/** Guarda un valor. Devuelve false si el almacenamiento falló. */
export function writePersisted(key, value, options = {}) {
  try {
    driverFor(options).setItem(
      key,
      JSON.stringify({ v: options.version ?? 1, t: Date.now(), d: value })
    );
    return true;
  } catch (error) {
    return false;
  }
}

export function clearPersisted(key, options = {}) {
  try {
    driverFor(options).removeItem(key);
    return true;
  } catch (error) {
    return false;
  }
}

/**
 * Señal que se guarda sola.
 *   const [filas, setFilas] = persistedSignal('clientes:filas', 20);
 *   setFilas(50);
 */
export function persistedSignal(key, initial, options = {}) {
  const saved = readPersisted(key, options);
  const [get, set] = signal(saved === undefined ? initial : saved);

  let timer = null;

  const write = () => {
    timer = null;
    writePersisted(key, get.peek(), options);
  };

  const schedule = () => {
    if (timer) clearTimeout(timer);
    const delay = options.debounce ?? 0;
    if (delay > 0) timer = setTimeout(write, delay);
    else write();
  };

  function setter(next) {
    const value = typeof next === 'function' ? next(get.peek()) : next;
    set(value);
    schedule();
    return value;
  }

  setter.asValue = (fn) => {
    set.asValue(fn);
    schedule();
  };

  setter.reset = () => {
    if (timer) clearTimeout(timer);
    timer = null;
    clearPersisted(key, options);
    set(initial);
  };

  if (options.sync !== false) {
    onStorage(key, (remote) => {
      if (remote === undefined || Object.is(remote, get.peek())) return;
      if (timer) {
        clearTimeout(timer);
        timer = null;
      }
      set(remote);
    });
  }

  return [get, setter];
}

/** Escucha cambios de la misma clave en otras pestañas. */
export function onStorage(key, handler) {
  if (typeof window === 'undefined' || typeof window.addEventListener !== 'function') {
    return () => {};
  }

  const listener = (event) => {
    if (event.key !== key || event.newValue == null) return;
    const value = parsePayload(event.newValue, {});
    if (value !== undefined) handler(value);
  };

  window.addEventListener('storage', listener);
  return () => window.removeEventListener('storage', listener);
}
