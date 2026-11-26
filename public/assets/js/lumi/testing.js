/**
 * Lumi · Utilidades de prueba
 * ------------------------------------------------------------------
 *   const { element, cleanup } = await renderTest('mi-tabla', { filas: [] });
 *   fireEvent.click(element.querySelector('button'));
 *   await waitFor(() => element.textContent.includes('1'));
 *   cleanup();
 */

import { nextTick } from './async.js';

export async function renderTest(tag, props = {}, options = {}) {
  const element = document.createElement(tag);

  for (const [key, value] of Object.entries(props)) element[key] = value;

  const container = options.container || document.body;
  container.appendChild(element);
  await nextTick();

  return {
    element,
    container,
    cleanup() {
      element.remove();
    },
  };
}

function dispatch(element, event) {
  element.dispatchEvent(event);
}

export const fireEvent = {
  click(element) {
    dispatch(element, new MouseEvent('click', { bubbles: true, cancelable: true }));
  },
  input(element, value) {
    element.value = value;
    dispatch(element, new Event('input', { bubbles: true }));
  },
  change(element, value) {
    element.value = value;
    dispatch(element, new Event('change', { bubbles: true }));
  },
  submit(element) {
    dispatch(element, new Event('submit', { bubbles: true, cancelable: true }));
  },
  key(element, key) {
    dispatch(element, new KeyboardEvent('keydown', { key, bubbles: true }));
  },
};

export async function waitFor(condition, options = {}) {
  const timeout = options.timeout ?? 1000;
  const interval = options.interval ?? 16;
  const start = Date.now();

  while (Date.now() - start < timeout) {
    const value = typeof condition === 'function' ? condition() : condition;
    if (value) return value;
    await nextTick(interval);
  }

  throw new Error('waitFor: se agotó el tiempo de espera');
}
