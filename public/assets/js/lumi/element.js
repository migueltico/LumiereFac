/**
 * Lumi · Componentes
 * ------------------------------------------------------------------
 * Un componente es un custom element con estado reactivo y una plantilla.
 *
 *   defineComponent('saludo-card', {
 *     props: { nombre: 'Mundo' },
 *     state: () => ({ veces: 0 }),
 *     shadow: false,
 *     template() {
 *       return html`
 *         <div class="card">
 *           <h3>Hola ${this.props.nombre}</h3>
 *           <button @click=${() => (this.state.veces += 1)}>${this.state.veces}</button>
 *         </div>`;
 *     },
 *   });
 */

import { effect, reactive, untracked } from './reactivity.js';
import { render, update, unmount } from './template.js';
import { provideOn, injectFrom } from './context.js';
import {
  registerDefinition,
  registerInstance,
  unregisterInstance,
  noteRender,
} from './devtools.js';

const kebab = (name) => name.replace(/[A-Z]/g, (match) => `-${match.toLowerCase()}`);

function propDefault(definition) {
  if (
    definition &&
    typeof definition === 'object' &&
    !Array.isArray(definition) &&
    Object.prototype.hasOwnProperty.call(definition, 'default')
  ) {
    return definition.default;
  }
  return definition;
}

function convert(value, type) {
  if (!type) return value;
  if (type === Number) return value === '' ? 0 : Number(value);
  if (type === Boolean) return value !== 'false' && value !== '0';
  if (type === Array || type === Object) {
    try {
      return JSON.parse(value);
    } catch (error) {
      return value;
    }
  }
  return value;
}

/* Estilos para componentes sin Shadow DOM: se inyectan una vez y `&` se
 * sustituye por la etiqueta, de modo que queden acotados al componente. */
const injectedStyles = new Set();

function injectStyles(tag, styles) {
  if (typeof document === 'undefined' || injectedStyles.has(tag)) return;
  const style = document.createElement('style');
  style.setAttribute('data-lumi-style', tag);
  style.textContent = styles.replace(/&/g, tag);
  document.head.appendChild(style);
  injectedStyles.add(tag);
}

/* Fallback cuando la plantilla de un componente lanza una excepción. */
function defaultError(error) {
  const box = document.createElement('div');
  box.setAttribute('data-lumi-error', '');
  box.style.cssText =
    'padding:12px 14px;border:1px solid #fecaca;background:#fff5f5;color:#b91c1c;border-radius:10px;font:14px/1.5 system-ui,sans-serif';
  box.textContent = `Error al renderizar el componente: ${(error && error.message) || error}`;
  return box;
}

/**
 * Define (o devuelve, si ya existe) un custom element.
 */
export function defineComponent(tag, options = {}) {
  const existing = customElements.get(tag);
  if (existing) return existing;

  registerDefinition(tag, options);

  const {
    props = {},
    state = () => ({}),
    // Secciones nuevas (recomendadas): script, html, css.
    script,
    html: htmlSection,
    css,
    // Nombres anteriores, siguen funcionando.
    setup,
    template,
    styles = '',
    shadow = false,
    methods = {},
    onConnected,
    onDisconnected,
    onUpdated,
    errorTemplate,
  } = options;

  const scriptFn = script || setup;
  const templateFn = htmlSection || template;
  const stylesText = css || styles;

  if (!shadow && stylesText) injectStyles(tag, stylesText);

  class LumiElement extends HTMLElement {
    static get observedAttributes() {
      return Object.keys(props).map(kebab);
    }

    constructor() {
      super();
      this.props = reactive({});
      this.state = reactive(state());
      this._renderStop = null;
      this._instance = null;
      this._mounted = false;
      this._cleanups = [];

      this._rootElement = shadow ? this.attachShadow({ mode: 'open' }) : this;

      if (shadow && stylesText) {
        const style = document.createElement('style');
        style.textContent = stylesText;
        this._rootElement.appendChild(style);
        this._content = document.createElement('div');
        this._rootElement.appendChild(this._content);
      } else {
        this._content = this._rootElement;
      }

      for (const key of Object.keys(props)) {
        this.props[key] = propDefault(props[key]);
        Object.defineProperty(this, key, {
          configurable: true,
          get: () => this.props[key],
          set: (value) => {
            this.props[key] = value;
          },
        });
      }
    }

    /** Provee un valor a los descendientes (ver this.inject). */
    provide(key, value) {
      return provideOn(this, key, value);
    }

    /** Busca un valor provisto por un ancestro. */
    inject(key, fallback) {
      return injectFrom(this, key, fallback);
    }

    attributeChangedCallback(name, _oldValue, value) {      const key = Object.keys(props).find((prop) => kebab(prop) === name);
      if (!key) return;
      const definition = props[key];
      const type = definition && typeof definition === 'object' && definition.type ? definition.type : null;
      this.props[key] = value === null ? propDefault(definition) : convert(value, type);
    }

    connectedCallback() {
      if (!this._registeredInstance) {
        this._registeredInstance = true;
        registerInstance(this, tag);
      }

      // setup() corre una sola vez, ya con los atributos aplicados, y lo que
      // devuelve queda disponible como this.setup.
      if (typeof scriptFn === 'function' && this.setup === undefined) {
        const context = {
          onCleanup: (fn) => {
            if (typeof fn === 'function') this._cleanups.push(fn);
          },
        };
        // El setup de un hijo corre durante el render del padre: sin untracked,
        // leer props ahí suscribiría al padre y el padre entraría en bucle al
        // volver a asignar esas props.
        this.setup = untracked(() => scriptFn.call(this, context));
      }

      if (!this._renderStop) {
        this._renderStop = effect(() => {
          const inicio = typeof performance !== 'undefined' ? performance.now() : 0;

          try {
            if (typeof templateFn !== 'function') {
              throw new Error(`el componente "${tag}" no define "html" ni "template"`);
            }

            const output = templateFn.call(this, this.setup);

            if (output instanceof Node) {
              this._content.replaceChildren(output);
              this.failed = false;
              return;
            }

            if (!this._instance) {
              this._instance = render(this._content, output);
            } else if (!update(this._instance, output)) {
              unmount(this._instance);
              this._instance = render(this._content, output);
            }

            this.failed = false;
            if (this._mounted && onUpdated) onUpdated.call(this);
          } catch (error) {
            this.failed = true;
            this.error = error;
            console.error(`[lumi] ${tag}:`, error);
            this.emit('lumi-error', error);

            const fallback =
              typeof errorTemplate === 'function'
                ? errorTemplate.call(this, error)
                : defaultError(error);

            this._content.replaceChildren(
              fallback instanceof Node ? fallback : defaultError(error)
            );
          } finally {
            noteRender(tag, (typeof performance !== 'undefined' ? performance.now() : 0) - inicio);
          }
        });
      }

      this._mounted = true;
      if (onConnected) onConnected.call(this);
    }

    disconnectedCallback() {
      if (this._registeredInstance) {
        this._registeredInstance = false;
        unregisterInstance(this, tag);
      }
      if (this._renderStop) {
        this._renderStop();
        this._renderStop = null;
      }
      if (this._instance) {
        unmount(this._instance);
        this._instance = null;
      }

      for (const cleanup of this._cleanups.splice(0).reverse()) {
        try {
          cleanup();
        } catch (error) {
          console.error('[lumi] error en la limpieza de setup', error);
        }
      }

      if (onDisconnected) onDisconnected.call(this);
    }

    emit(name, detail) {
      this.dispatchEvent(new CustomEvent(name, { detail, bubbles: true, composed: true }));
    }

    $(selector) {
      return this._content.querySelector(selector);
    }

    $$(selector) {
      return [...this._content.querySelectorAll(selector)];
    }
  }

  for (const [name, fn] of Object.entries(methods)) {
    if (typeof fn === 'function') LumiElement.prototype[name] = fn;
  }

  LumiElement.props = props;
  LumiElement.tag = tag;
  customElements.define(tag, LumiElement);
  return LumiElement;
}
