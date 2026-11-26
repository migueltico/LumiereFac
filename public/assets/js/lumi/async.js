/**
 * Lumi · Datos asíncronos
 * ------------------------------------------------------------------
 * Un recurso encapsula una carga (fetch) con sus estados:
 * cargando, error, datos y la posibilidad de recargar.
 *
 *   const productos = resource(() => jsonFetch('/api/productos'));
 *   ${productos.loading() ? html`<p>Cargando…</p>` : html`<p>${productos.data().length}</p>`}
 *
 * Si se dispara otra carga mientras la anterior está en vuelo, la
 * respuesta vieja se descarta (no pisa a la nueva) y la petición anterior
 * se aborta si el fetcher usa el `signal` que recibe.
 *
 * Opciones:
 *   immediate: false        no carga al crear
 *   initial: valor          datos iniciales
 *   retry: { attempts, delay }  reintenta ante error
 *   poll: ms                recarga periódica
 *   dedupe: true            reutiliza una petición idéntica en vuelo
 *   key: (...args) => string  clave para deduplicar
 */

import { signal, batch } from './reactivity.js';

export function resource(fetcher, options = {}) {
  const initialValue = options.initial === undefined ? null : options.initial;
  const [data, setData] = signal(initialValue);
  const [error, setError] = signal(null);
  const [loading, setLoading] = signal(false);
  const [started, setStarted] = signal(false);

  let requestId = 0;
  let currentController = null;
  let lastArgs = options.args || [];
  let pollTimer = null;
  let stopped = false;
  const inflight = new Map();

  const retryOptions = options.retry && typeof options.retry === 'object' ? options.retry : null;
  const attempts = retryOptions ? Math.max(1, retryOptions.attempts ?? 2) : 1;
  const retryDelay = retryOptions ? retryOptions.delay ?? 400 : 0;

  function keyFor(args) {
    if (typeof options.key === 'function') return options.key(...args);
    try {
      return JSON.stringify(args);
    } catch (thrown) {
      return String(args);
    }
  }

  function stopPoll() {
    if (pollTimer) {
      clearTimeout(pollTimer);
      pollTimer = null;
    }
  }

  function schedulePoll() {
    if (!options.poll || stopped) return;
    stopPoll();
    pollTimer = setTimeout(() => {
      pollTimer = null;
      if (!stopped) load(...lastArgs);
    }, options.poll);
  }

  async function attempt(args, id, controller) {
    let lastError = null;

    for (let intento = 1; intento <= attempts; intento += 1) {
      try {
        return await fetcher(...args, { signal: controller.signal, attempt: intento });
      } catch (thrown) {
        lastError = thrown;
        if (thrown && thrown.name === 'AbortError') throw thrown;
        if (intento < attempts) {
          await new Promise((resolve) => setTimeout(resolve, retryDelay));
          if (id !== requestId) throw thrown;
        }
      }
    }

    throw lastError;
  }

  async function load(...args) {
    if (args.length === 0) args = lastArgs;
    lastArgs = args;
    stopped = false;

    const dedupeKey = keyFor(args);
    if (options.dedupe === true && inflight.has(dedupeKey)) return inflight.get(dedupeKey);

    const id = requestId + 1;
    requestId = id;

    if (currentController) currentController.abort();
    const controller =
      typeof AbortController === 'function'
        ? new AbortController()
        : { signal: undefined, abort() {} };
    currentController = controller;

    batch(() => {
      setLoading(true);
      setError(null);
    });

    const promise = (async () => {
      try {
        const result = await attempt(args, id, controller);
        if (id !== requestId) return result;

        batch(() => {
          setData(result);
          setLoading(false);
          setStarted(true);
        });
        schedulePoll();
        return result;
      } catch (thrown) {
        if (id === requestId && !(thrown && thrown.name === 'AbortError')) {
          batch(() => {
            setError(thrown);
            setLoading(false);
            setStarted(true);
          });
        }
        return null;
      } finally {
        if (inflight.get(dedupeKey) === promise) inflight.delete(dedupeKey);
        if (id === requestId && currentController === controller) currentController = null;
      }
    })();

    inflight.set(dedupeKey, promise);
    return promise;
  }

  function cancel() {
    requestId += 1;
    stopped = true;
    stopPoll();
    if (currentController) {
      currentController.abort();
      currentController = null;
    }
    setLoading(false);
  }

  function mutate(value) {
    setData(value);
    setStarted(true);
    return value;
  }

  if (options.immediate !== false) load(...(options.args || []));

  return {
    data,
    error,
    loading,
    started,
    load,
    reload: () => load(...lastArgs),
    cancel,
    mutate,
    args: () => lastArgs,
    reset() {
      cancel();
      setData(initialValue);
      setError(null);
      setStarted(false);
    },
  };
}

export async function jsonFetch(url, options = {}) {
  const response = await fetch(url, options);
  if (!response.ok) {
    const failure = new Error(`HTTP ${response.status}`);
    failure.status = response.status;
    throw failure;
  }
  const type = response.headers.get('content-type') || '';
  if (type.includes('application/json')) return response.json();
  return response.text();
}

export function toFormData(data) {
  if (data instanceof FormData) return data;
  const form = new FormData();
  for (const [key, value] of Object.entries(data || {})) {
    if (value === undefined || value === null) continue;
    form.append(key, value);
  }
  return form;
}

export function postForm(url, data, options = {}) {
  return jsonFetch(url, {
    method: 'POST',
    body: toFormData(data),
    ...options,
  });
}

export const nextTick = (ms = 0) => new Promise((resolve) => setTimeout(resolve, ms));
