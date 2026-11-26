/**
 * Lumi · Montaje en HTML existente
 * ------------------------------------------------------------------
 * Para migrar vistas hechas en PHP sin reescribirlas: se deja un marcador
 * y el framework monta el componente en su lugar.
 *
 *   <div data-lumi="clientes-tabla"
 *        data-lumi-module="/js/componentes/clientes-tabla.js"
 *        data-props='{"sucursal":"Alajuela"}'
 *        data-limite="50"></div>
 *
 *   import { autoMount } from '/js/lumi/index.js';
 *   autoMount();
 *
 * Props: `data-props` (JSON) y cualquier `data-*` (se convierte a camelCase
 * y se interpretan números, booleanos, null y JSON).
 */

const IGNORED_ATTRIBUTES = new Set(['data-props', 'data-lumi', 'data-lumi-module']);
const PROPS_INYECTADAS = new Set(['params', 'query', 'route', 'path']);

import { warnOnce } from './config.js';

function revisarProps(tag, props) {
  const definition = customElements.get(tag);
  if (!definition || !definition.props) return;

  for (const key of Object.keys(props)) {
    if (!(key in definition.props) && !PROPS_INYECTADAS.has(key)) {
      warnOnce(
        `mount:${tag}:${key}`,
        `[lumi] <${tag}> no declara la prop "${key}". Agrega la prop en defineComponent o usa un atributo data-*.`
      );
    }
  }
}

function toCamelCase(name) {
  return name.replace(/-([a-z0-9])/g, (_match, letter) => letter.toUpperCase());
}

function parseValue(raw) {
  if (raw === '') return true;
  const text = raw.trim();
  if (text === 'true') return true;
  if (text === 'false') return false;
  if (text === 'null') return null;
  if (/^-?\d+(\.\d+)?$/.test(text)) return Number(text);
  if ((text.startsWith('{') && text.endsWith('}')) || (text.startsWith('[') && text.endsWith(']'))) {
    try {
      return JSON.parse(text);
    } catch (error) {
      return raw;
    }
  }
  return raw;
}

export function propsFromElement(node) {
  const props = {};

  const json = node.getAttribute('data-props');
  if (json) {
    try {
      Object.assign(props, JSON.parse(json));
    } catch (error) {
      console.warn('[lumi] data-props no es JSON válido:', json, error);
    }
  }

  for (const attr of Array.from(node.attributes)) {
    if (IGNORED_ATTRIBUTES.has(attr.name) || !attr.name.startsWith('data-')) continue;
    props[toCamelCase(attr.name.slice(5))] = parseValue(attr.value);
  }

  return props;
}

/**
 * Monta un componente en un contenedor (lo reemplaza).
 */
export function mount(tag, target, props = {}) {
  const element = document.createElement(tag);
  revisarProps(tag, props);

  for (const [key, value] of Object.entries(props)) {
    element[key] = value;
  }

  if (target) {
    const node = typeof target === 'string' ? document.querySelector(target) : target;
    if (!node) throw new Error(`[lumi] no existe el contenedor: ${target}`);
    node.replaceWith(element);
  }

  return element;
}

/**
 * Como mount(), pero devuelve también una función para desmontar.
 *   const app = mountApp('mi-app', '#raiz');
 *   app.dispose();
 */
export function mountApp(tag, target, props = {}) {
  const element = mount(tag, target, props);
  return {
    element,
    dispose() {
      element.remove();
    },
  };
}

/**
 * Busca todos los [data-lumi] dentro de root y monta sus componentes.
 * Devuelve la lista de elementos montados.
 */
export async function autoMount(root = document) {
  const nodes = [...root.querySelectorAll('[data-lumi]')];
  const mounted = [];

  for (const node of nodes) {
    const tag = node.getAttribute('data-lumi');
    if (!tag) continue;

    const moduleUrl = node.getAttribute('data-lumi-module');
    if (moduleUrl) {
      try {
        // Se resuelve contra la página, no contra este módulo.
        await import(new URL(moduleUrl, document.baseURI).href);
      } catch (error) {
        console.error(`[lumi] no se pudo cargar ${moduleUrl}`, error);
        continue;
      }
    }

    if (!customElements.get(tag)) {
      console.error(`[lumi] el componente "${tag}" no está definido`);
      continue;
    }

    const props = propsFromElement(node);
    revisarProps(tag, props);

    const element = document.createElement(tag);
    for (const [key, value] of Object.entries(props)) {
      element[key] = value;
    }

    node.replaceWith(element);
    mounted.push(element);
  }

  return mounted;
}
