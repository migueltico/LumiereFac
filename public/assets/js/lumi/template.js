/**
 * Lumi · Motor de plantillas
 * ------------------------------------------------------------------
 * Plantillas con template literals, sin compilación:
 *
 *   html`<h1 class=${clase}>Hola ${nombre}</h1>`
 *
 * El motor monta el HTML una vez y después actualiza solo las partes que
 * cambian (texto, atributos, propiedades, eventos), sin árbol virtual.
 *
 * Sintaxis soportada:
 *   ${valor}            texto / nodo / plantilla / lista
 *   class=${valor}       atributo (o "class=base ${valor}" compuesto)
 *   .value=${valor}      propiedad del elemento
 *   ?disabled=${valor}   atributo booleano
 *   @click=${fn}         evento
 *   ref=${fn}            referencia al elemento
 */

import { effect } from './reactivity.js';
import { warnOnce } from './config.js';

const MARK = '\uE000';
const MARK_END = '\uE001';
const MARK_RE = new RegExp(MARK + '(\\d+)' + MARK_END, 'g');
const MARK_ONLY_RE = new RegExp('^' + MARK + '(\\d+)' + MARK_END + '$');

export class TemplateResult {
  constructor(strings, values, svg = false) {
    this.strings = strings;
    this.values = values;
    this.svg = svg;
  }
}

export function html(strings, ...values) {
  return new TemplateResult(strings, values, false);
}

export function svg(strings, ...values) {
  return new TemplateResult(strings, values, true);
}

function sameStrings(a, b) {
  if (a === b) return true;
  if (!a || !b || a.length !== b.length) return false;
  for (let i = 0; i < a.length; i += 1) {
    if (a[i] !== b[i]) return false;
  }
  return true;
}

const toText = (value) => (value === null || value === undefined || value === false ? '' : String(value));

/** Reescribe .prop, ?bool y @evento a nombres de atributo seguros y sin mayúsculas. */
function prepare(strings) {
  let source = '';

  for (let i = 0; i < strings.length - 1; i += 1) {
    source += strings[i];

    // Un valor dentro de una etiqueta es un atributo: no puede ser un
    // comentario. Fuera de la etiqueta el marcador va como comentario para
    // que el parser no lo mueva de sitio (por ejemplo dentro de una tabla).
    const insideTag = source.lastIndexOf('<') > source.lastIndexOf('>');
    source += insideTag ? `${MARK}${i}${MARK_END}` : `<!--lumi:${i}-->`;
  }

  source += strings[strings.length - 1];

  const meta = [];
  const rewritten = source.replace(/(\s)([.?@])([A-Za-z_][\w-]*)(\s*=\s*)/g, (match, space, sigil, name, equals) => {
    const id = meta.length;
    const kind = sigil === '.' ? 'prop' : sigil === '?' ? 'bool' : 'on';
    meta.push({ kind, name });
    return `${space}data-lumi-${kind}-${id}${equals}`;
  });

  return { source: rewritten, meta };
}

function collectParts(fragment, meta, parts) {
  const elements = [];
  const texts = [];
  const comments = [];
  const walker = document.createTreeWalker(
    fragment,
    NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT | NodeFilter.SHOW_COMMENT
  );
  let node = walker.nextNode();
  while (node) {
    if (node.nodeType === Node.ELEMENT_NODE) elements.push(node);
    else if (node.nodeType === Node.TEXT_NODE && node.data.includes(MARK)) texts.push(node);
    else if (node.nodeType === Node.COMMENT_NODE && /^lumi:\d+$/.test(node.data)) comments.push(node);
    node = walker.nextNode();
  }

  for (const element of elements) {
    for (const attr of Array.from(element.attributes)) {
      if (attr.value.includes(MARK)) collectAttributePart(parts, element, attr, meta);
    }
  }

  for (const comment of comments) {
    parts.push({
      kind: 'child',
      marker: comment,
      index: Number(comment.data.slice(5)),
      state: { type: null, nodes: [], instance: null, keyed: null, signature: '' },
    });
  }

  for (const text of texts) splitTextPart(parts, text);

  return elements.some((element) => element.tagName.includes('-'));
}

/* La plantilla compilada se guarda por sitio (mismo arreglo de cadenas) y se
 * clona; así una lista de 500 filas no vuelve a parsear el HTML 500 veces. */
const templateCache = new WeakMap();

function build(result) {
  let compiled = templateCache.get(result.strings);

  if (!compiled) {
    const { source, meta } = prepare(result.strings);
    const template = document.createElement('template');
    template.innerHTML = result.svg ? `<svg>${source}</svg>` : source;
    compiled = { template, meta };
    templateCache.set(result.strings, compiled);
  }

  const fragment = compiled.template.content.cloneNode(true);
  const parts = [];
  const hasCustom = collectParts(fragment, compiled.meta, parts);
  return { fragment, parts, meta: compiled.meta, hasCustom };
}

function collectAttributePart(parts, element, attr, meta) {
  const raw = attr.value;
  const name = attr.name;

  const specialMatch = /^data-lumi-(prop|bool|on)-(\d+)$/.exec(name);
  if (specialMatch) {
    const info = meta[Number(specialMatch[2])];
    element.removeAttribute(name);
    if (!info) return;
    const index = [...raw.matchAll(MARK_RE)].map((m) => Number(m[1]))[0];
    if (index === undefined) return;
    if (info.kind === 'on') {
      parts.push({ kind: 'on', element, name: info.name, index, handler: null });
    } else if (info.kind === 'prop') {
      parts.push({ kind: 'prop', element, name: info.name, index });
    } else {
      parts.push({ kind: 'bool', element, name: info.name, index });
    }
    return;
  }

  element.removeAttribute(name);
  const indices = [...raw.matchAll(MARK_RE)].map((m) => Number(m[1]));
  const single = MARK_ONLY_RE.exec(raw);

  if (name === 'ref' && single) {
    parts.push({ kind: 'ref', element, index: Number(single[1]), fn: null });
    return;
  }

  parts.push({
    kind: 'attr',
    element,
    name,
    indices,
    raw: single ? null : raw,
    single: single ? Number(single[1]) : null,
  });
}

function splitTextPart(parts, textNode) {
  const data = textNode.data;
  const fragment = document.createDocumentFragment();
  let last = 0;

  for (const match of data.matchAll(MARK_RE)) {
    if (match.index > last) {
      fragment.appendChild(document.createTextNode(data.slice(last, match.index)));
    }
    const marker = document.createComment('lumi');
    fragment.appendChild(marker);
    parts.push({ kind: 'child', marker, index: Number(match[1]), state: { type: null, nodes: [], instance: null, keyed: null, signature: '' } });
    last = match.index + match[0].length;
  }

  if (last < data.length) fragment.appendChild(document.createTextNode(data.slice(last)));
  textNode.parentNode.replaceChild(fragment, textNode);
}

function setAttributePart(part, values) {
  if (part.single !== null) {
    const value = values[part.single];
    if (value === null || value === undefined || value === false) {
      part.element.removeAttribute(part.name);
    } else {
      part.element.setAttribute(part.name, value === true ? '' : String(value));
    }
    return;
  }

  const text = part.raw.replace(MARK_RE, (_m, index) => {
    const value = values[Number(index)];
    return value === null || value === undefined || value === false ? '' : value === true ? '' : String(value);
  });
  part.element.setAttribute(part.name, text);
}

function setEventPart(part, values) {
  const handler = values[part.index];
  if (part.handler === handler) return;
  if (part.handler) part.element.removeEventListener(part.name, part.handler);
  part.handler = typeof handler === 'function' ? handler : null;
  if (part.handler) part.element.addEventListener(part.name, part.handler);
}

function runRefCleanup(part) {
  if (!part.cleanup) return;
  const cleanup = part.cleanup;
  part.cleanup = null;
  try {
    cleanup();
  } catch (error) {
    console.error('[lumi] error al limpiar una referencia', error);
  }
}

function setRefPart(part, values) {
  const fn = values[part.index];
  if (part.fn === fn) return;

  runRefCleanup(part);
  part.fn = typeof fn === 'function' ? fn : null;
  if (!part.fn) return;

  const result = part.fn(part.element);
  if (typeof result === 'function') part.cleanup = result;
  else if (result && typeof result.dispose === 'function') part.cleanup = () => result.dispose();
}

/* Libera las instancias anidadas y las referencias antes de quitar nodos. */
function disposeChild(part) {
  const state = part.state;
  if (state.instance) {
    disposeInstance(state.instance);
    state.instance = null;
  }
  if (state.keyed) {
    for (const entry of state.keyed.values()) {
      if (entry.instance) {
        disposeInstance(entry.instance);
        entry.instance = null;
      }
    }
  }
}

function disposeInstance(instance) {
  if (!instance || !instance.parts) return;
  for (const part of instance.parts) {
    if (part.kind === 'ref') runRefCleanup(part);
    else if (part.kind === 'child') disposeChild(part);
  }
}

function resetChild(part) {
  const state = part.state;
  disposeChild(part);
  if (state.nodes && state.nodes.length) {
    for (const node of state.nodes) node.remove();
  }
  if (state.keyed) {
    for (const entry of state.keyed.values()) {
      for (const node of entry.nodes) node.remove();
    }
  }
  state.type = null;
  state.nodes = [];
  state.instance = null;
  state.keyed = null;
  state.signature = '';
}

function createEntry(value) {
  if (value instanceof TemplateResult) {
    const holder = document.createDocumentFragment();
    const instance = renderTo(holder, value);
    return { type: 'template', nodes: [...holder.childNodes], instance, strings: value.strings };
  }
  if (value instanceof Node) {
    return { type: 'node', nodes: [value] };
  }
  return { type: 'text', nodes: [document.createTextNode(toText(value))] };
}

function updateEntry(entry, value) {
  if (value instanceof TemplateResult) {
    if (entry.type === 'template' && sameStrings(entry.strings, value.strings)) {
      update(entry.instance, value);
      return entry;
    }
    const next = createEntry(value);
    if (entry.instance) disposeInstance(entry.instance);
    for (const node of entry.nodes) node.remove();
    return next;
  }
  if (value instanceof Node) {
    if (entry.type === 'node' && entry.nodes[0] === value) return entry;
    const next = createEntry(value);
    if (entry.instance) disposeInstance(entry.instance);
    for (const node of entry.nodes) node.remove();
    return next;
  }
  if (entry.type === 'text') {
    entry.nodes[0].data = toText(value);
    return entry;
  }
  const next = createEntry(value);
  if (entry.instance) disposeInstance(entry.instance);
  for (const node of entry.nodes) node.remove();
  return next;
}

function renderKeyed(part, items, keyFn, renderItem) {
  const state = part.state;
  if (!state.keyed) state.keyed = new Map();

  const next = new Map();
  const keys = [];
  const seenKeys = new Set();
  let changed = false;

  for (let i = 0; i < items.length; i += 1) {
    const item = items[i];
    const key = keyFn ? keyFn(item, i) : i;
    if (seenKeys.has(key)) {
      warnOnce(
        `repeat:${part.index}:${key}`,
        `[lumi] repeat: la clave "${key}" está duplicada; las filas pueden reutilizarse mal. Usa un id único.`
      );
    }
    seenKeys.add(key);
    keys.push(key);
    const value = renderItem(item, i);
    const current = state.keyed.get(key);
    if (current) {
      next.set(key, updateEntry(current, value));
    } else {
      next.set(key, createEntry(value));
      changed = true;
    }
  }

  for (const [key, entry] of state.keyed) {
    if (!next.has(key)) {
      if (entry.instance) disposeInstance(entry.instance);
      for (const node of entry.nodes) node.remove();
      changed = true;
    }
  }

  state.keyed = next;

  const signature = keys.join('\u0000');
  if (changed || signature !== state.signature) {
    state.signature = signature;
    const parent = part.marker.parentNode;
    // Una sola inserción para toda la lista: menos trabajo de layout.
    const fragment = document.createDocumentFragment();
    for (const key of keys) {
      const entry = next.get(key);
      for (const node of entry.nodes) fragment.appendChild(node);
    }
    parent.insertBefore(fragment, part.marker);
  }
}

function setChildPart(part, value) {
  const state = part.state;

  if (value && value.__lumiRepeat) {
    if (state.type !== 'repeat') {
      resetChild(part);
      state.type = 'repeat';
    }
    renderKeyed(part, value.items || [], value.keyFn, value.render);
    return;
  }

  if (Array.isArray(value)) {
    if (state.type !== 'list') {
      resetChild(part);
      state.type = 'list';
    }
    renderKeyed(part, value, null, (item) => item);
    return;
  }

  if (value instanceof TemplateResult) {
    if (state.type === 'template' && update(state.instance, value)) return;
    resetChild(part);
    const holder = document.createDocumentFragment();
    state.instance = renderTo(holder, value);
    state.nodes = [...holder.childNodes];
    state.type = 'template';
    const parent = part.marker.parentNode;
    parent.insertBefore(holder, part.marker);
    return;
  }

  if (value instanceof Node) {
    if (state.type === 'node' && state.nodes[0] === value) return;
    resetChild(part);
    state.nodes = [value];
    state.type = 'node';
    part.marker.parentNode.insertBefore(value, part.marker);
    return;
  }

  if (state.type === 'text') {
    state.nodes[0].data = toText(value);
    return;
  }

  resetChild(part);
  state.nodes = [document.createTextNode(toText(value))];
  state.type = 'text';
  part.marker.parentNode.insertBefore(state.nodes[0], part.marker);
}

function applyPart(part, values) {
  switch (part.kind) {
    case 'child':
      setChildPart(part, values[part.index]);
      break;
    case 'attr':
      setAttributePart(part, values);
      break;
    case 'prop':
      part.element[part.name] = values[part.index];
      break;
    case 'bool':
      part.element.toggleAttribute(part.name, Boolean(values[part.index]));
      break;
    case 'on':
      setEventPart(part, values);
      break;
    case 'ref':
      setRefPart(part, values);
      break;
    default:
      break;
  }
}

function renderTo(container, result) {
  const { fragment, parts, hasCustom } = build(result);

  // Los nodos creados desde <template> pertenecen a un documento sin registry,
  // así que no se pueden upgradear ahí. Se adoptan en un contenedor del
  // documento real y se upgraden ANTES de aplicar las props: de este modo el
  // setup/render de un componente hijo ya ve sus props al conectarse.
  let staging = null;
  if (hasCustom && typeof customElements !== 'undefined' && typeof customElements.upgrade === 'function') {
    staging = document.createElement('div');
    staging.appendChild(fragment);
    customElements.upgrade(staging);
  }

  const instance = { strings: result.strings, parts, container };

  for (const part of parts) {
    if (part.kind !== 'ref' && part.kind !== 'child') applyPart(part, result.values);
  }

  if (staging) container.replaceChildren(...staging.childNodes);
  else container.replaceChildren(fragment);

  // Las partes de contenido y refs se aplican ya insertadas (los portales y
  // las listas necesitan nodos conectados al documento).
  for (const part of parts) {
    if (part.kind === 'ref' || part.kind === 'child') applyPart(part, result.values);
  }

  return instance;
}

/**
 * Monta una plantilla dentro de un contenedor y devuelve su instancia.
 */
export function render(container, result) {
  return renderTo(container, result);
}

/**
 * Actualiza una instancia con una nueva plantilla. Devuelve false si las
 * cadenas cambiaron y hay que volver a montar.
 */
export function update(instance, result) {
  if (!instance || !sameStrings(instance.strings, result.strings)) return false;
  for (const part of instance.parts) applyPart(part, result.values);
  return true;
}

/**
 * Desmonta una instancia y libera su contenido.
 */
export function unmount(instance) {
  if (!instance) return;
  disposeInstance(instance);
  if (instance.container) instance.container.replaceChildren();
}

/**
 * Monta una plantilla y la vuelve a evaluar cuando cambian las señales que
 * lee. Para bloques sueltos fuera de un componente.
 *
 *   const stop = renderEffect(el, () => html`<p>${contador()}</p>`);
 */
export function renderEffect(container, templateFn) {
  let instance = null;
  const stop = effect(() => {
    const result = templateFn();
    if (!instance) {
      instance = render(container, result);
    } else if (!update(instance, result)) {
      unmount(instance);
      instance = render(container, result);
    }
  });

  return () => {
    stop();
    if (instance) {
      unmount(instance);
      instance = null;
    }
  };
}

export { MARK, MARK_END };
