/**
 * Lumi · Núcleo de reactividad
 * ------------------------------------------------------------------
 * Señales con seguimiento de dependencias, efectos, computed y batch.
 * Sin dependencias y sin compilación: se ejecuta tal cual en el navegador.
 *
 * Filosofía: actualizaciones finas y explícitas. Nada de comparar árboles
 * virtuales ni de "hooks" con reglas raras; una señal se lee y se escribe.
 */

import { getConfig } from './config.js';

const RUNNING = [];
let batchDepth = 0;
const queued = new Set();
let flushScheduled = false;

/* Un efecto que se reejecuta sin parar (porque escribe lo que lee) colgaría
 * la pestaña. Se corta y se reporta en vez de congelar. */
const MAX_EFFECT_RUNS = 1000;

/* Un efecto que falla no debe romper a quien escribió la señal. */
let reportError = (error) => console.error('[lumi]', error);

export function setErrorHandler(handler) {
  reportError = typeof handler === 'function' ? handler : (error) => console.error('[lumi]', error);
}

function currentSub() {
  return RUNNING.length ? RUNNING[RUNNING.length - 1] : null;
}

/* Con autoBatch activo, las escrituras se acumulan y los efectos corren en el
 * siguiente microtask: varias asignaciones seguidas producen un solo render. */
function scheduleFlush() {
  if (flushScheduled) return;
  flushScheduled = true;
  const run = () => {
    flushScheduled = false;
    const pending = [...queued];
    queued.clear();
    // Se ejecutan directamente: llamar a invalidate con autoBatch activo
    // volvería a encolarlos y el bucle no terminaría.
    for (const sub of pending) {
      if (sub.active) sub.run();
    }
  };
  if (typeof queueMicrotask === 'function') queueMicrotask(run);
  else setTimeout(run, 0);
}

class Effect {
  constructor(fn) {
    this.fn = fn;
    this.deps = new Set();
    this.active = true;
    this.runs = 0;
    this.cleanup = null;
    this.run();
  }

  /** Ejecuta la limpieza que devolvió la corrida anterior. */
  runCleanup() {
    if (typeof this.cleanup !== 'function') return;
    const cleanup = this.cleanup;
    this.cleanup = null;
    try {
      cleanup();
    } catch (error) {
      reportError(error);
    }
  }

  run() {
    if (!this.active) return undefined;

    this.runs += 1;
    if (this.runs === 1) {
      const reset = () => {
        this.runs = 0;
      };
      if (typeof queueMicrotask === 'function') queueMicrotask(reset);
      else setTimeout(reset, 0);
    }

    if (this.runs > MAX_EFFECT_RUNS) {
      this.stop();
      reportError(
        new Error(
          `[lumi] bucle infinito: un efecto se ejecutó más de ${MAX_EFFECT_RUNS} veces seguidas. ` +
            'Revisa si escribe una señal que también lee.'
        )
      );
      return undefined;
    }

    this.runCleanup();
    for (const dep of this.deps) dep.delete(this);
    this.deps.clear();

    RUNNING.push(this);
    try {
      const result = this.fn();
      this.cleanup = typeof result === 'function' ? result : null;
      return result;
    } catch (error) {
      reportError(error);
      return undefined;
    } finally {
      RUNNING.pop();
    }
  }

  invalidate() {
    if (!this.active) return;
    if (batchDepth > 0 || getConfig().autoBatch) {
      queued.add(this);
      if (batchDepth === 0) scheduleFlush();
      return;
    }
    this.run();
  }

  stop() {
    if (!this.active) return;
    this.active = false;
    this.runCleanup();
    for (const dep of this.deps) dep.delete(this);
    this.deps.clear();
  }
}

/**
 * Crea una señal. Devuelve [leer, escribir].
 *   const [count, setCount] = signal(0);
 *   count();        // leer (queda registrado como dependencia)
 *   setCount(1);    // o setCount(n => n + 1)
 */
export function signal(initial) {
  let value = initial;
  const subscribers = new Set();

  function get() {
    const sub = currentSub();
    if (sub) {
      subscribers.add(sub);
      sub.deps.add(subscribers);
    }
    return value;
  }

  function set(next) {
    const nextValue = typeof next === 'function' ? next(value) : next;
    if (Object.is(nextValue, value)) return value;
    value = nextValue;

    if (batchDepth > 0 || getConfig().autoBatch) {
      for (const sub of subscribers) queued.add(sub);
      if (batchDepth === 0) scheduleFlush();
      return value;
    }
    for (const sub of [...subscribers]) sub.invalidate();
    return value;
  }

  /** Guarda una función como valor (el setter normal la trata como updater). */
  set.asValue = (fn) => set(() => fn);

  get.peek = () => value;
  get.watch = (fn) => {
    const watcher = { deps: new Set(), invalidate: () => fn(value) };
    subscribers.add(watcher);
    return () => subscribers.delete(watcher);
  };

  return [get, set];
}

/**
 * Ejecuta una función y vuelve a ejecutarla cuando cambia cualquier señal
 * que haya leído. Devuelve la función para detenerla.
 */
export function effect(fn) {
  const instance = new Effect(fn);
  return () => instance.stop();
}

/**
 * Señal de solo lectura derivada de otras señales.
 */
export function computed(fn) {
  const [get, set] = signal(undefined);
  effect(() => {
    set(fn());
  });
  return get;
}

/**
 * Agrupa varias escrituras: los efectos se ejecutan una sola vez al final.
 */
export function batch(fn) {
  batchDepth += 1;
  try {
    return fn();
  } finally {
    batchDepth -= 1;
    if (batchDepth === 0) {
      const pending = [...queued];
      queued.clear();
      for (const sub of pending) {
        if (sub.active) sub.run();
      }
    }
  }
}

/**
 * Lee señales sin registrarlas como dependencia del efecto actual.
 */
export function untracked(fn) {
  RUNNING.push(null);
  try {
    return fn();
  } finally {
    RUNNING.pop();
  }
}

/**
 * Observa un valor y llama al callback con (nuevo, anterior).
 *   watch(precio, (nuevo, viejo) => console.log(`de ${viejo} a ${nuevo}`));
 */
export function watch(source, callback, options = {}) {
  const read = typeof source === 'function' ? source : () => source;
  const equals = options.equals || Object.is;
  let initialized = false;
  let previous;

  return effect(() => {
    const next = read();

    if (!initialized) {
      initialized = true;
      previous = next;
      if (options.immediate) untracked(() => callback(next, undefined));
      return;
    }

    if (equals(next, previous)) return;
    const old = previous;
    previous = next;
    untracked(() => callback(next, old));
  });
}

const isPlainObject = (value) =>
  value !== null && typeof value === 'object' && !Array.isArray(value);

/**
 * Objeto reactivo: cada propiedad es una señal.
 *   const state = reactive({ nombre: '' });
 *   state.nombre;         // lee y registra
 *   state.nombre = 'Ana'; // escribe y notifica
 */
export function reactive(target = {}) {
  const signals = new Map();

  return new Proxy(target, {
    get(obj, key, receiver) {
      if (typeof key === 'symbol') return Reflect.get(obj, key, receiver);
      if (!(key in obj) && key in Object.prototype) return Reflect.get(obj, key, receiver);
      let entry = signals.get(key);
      if (!entry) {
        entry = signal(obj[key]);
        signals.set(key, entry);
      }
      return entry[0]();
    },

    set(obj, key, value) {
      let entry = signals.get(key);
      if (!entry) {
        entry = signal(value);
        signals.set(key, entry);
      } else {
        // Una función asignada a una propiedad se guarda tal cual (callbacks,
        // handlers); no se ejecuta como si fuera un updater.
        entry[1](typeof value === 'function' ? () => value : value);
      }
      obj[key] = value;
      return true;
    },

    deleteProperty(obj, key) {
      const entry = signals.get(key);
      if (entry) {
        entry[1](undefined);
        signals.delete(key);
      }
      delete obj[key];
      return true;
    },

    has(obj, key) {
      return key in obj;
    },

    ownKeys(obj) {
      return Reflect.ownKeys(obj);
    },

    getOwnPropertyDescriptor(obj, key) {
      return { configurable: true, enumerable: true, value: obj[key] };
    },
  });
}

/**
 * Copia el valor actual de un proxy reactivo a un objeto plano.
 */
export function toRaw(value) {
  if (!isPlainObject(value)) return value;
  const out = {};
  for (const key of Object.keys(value)) out[key] = value[key];
  return out;
}
