/**
 * Lumi · Punto de entrada
 * ------------------------------------------------------------------
 * Framework de web components, reactivo y sin compilación.
 *
 *   import { html, defineComponent, createRouter } from '/js/lumi/index.js';
 */

export {
  signal,
  computed,
  effect,
  batch,
  reactive,
  untracked,
  toRaw,
  setErrorHandler,
  watch,
} from './reactivity.js';

export { configure } from './config.js';

export {
  html,
  svg,
  render,
  renderEffect,
  update,
  unmount,
  TemplateResult,
} from './template.js';

export { defineComponent } from './element.js';

export { provideOn, injectFrom } from './context.js';

export {
  when,
  repeat,
  pageWindow,
  classMap,
  styleMap,
  onInput,
  onChange,
  model,
  unsafeHTML,
} from './directives.js';

export { createRouter, createRouterView, routerLink, linkTo } from './router.js';

export { createStore } from './store.js';

export {
  persistedSignal,
  readPersisted,
  writePersisted,
  clearPersisted,
  onStorage,
} from './storage.js';

export { resource, jsonFetch, postForm, toFormData, nextTick } from './async.js';

export { createQuery } from './query.js';

export { createForm } from './forms.js';

export { mount, mountApp, autoMount, propsFromElement } from './mount.js';

export { portal } from './portal.js';

export { defineAsyncComponent } from './async-component.js';

export { inspect, listComponents } from './devtools.js';

export { renderTest, fireEvent, waitFor } from './testing.js';
