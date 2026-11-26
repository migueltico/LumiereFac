/**
 * Lumi · Directivas y ayudas de plantilla
 */

import { html } from './template.js';

/**
 * Renderiza una de dos plantillas según la condición.
 *   ${when(abierto, () => html`<p>Abierto</p>`, () => html`<p>Cerrado</p>`)}
 */
export function when(condition, thenTemplate, elseTemplate = null) {
  const value = typeof condition === 'function' ? condition() : condition;
  if (value) return typeof thenTemplate === 'function' ? thenTemplate() : thenTemplate;
  return typeof elseTemplate === 'function' ? elseTemplate() : elseTemplate;
}

/**
 * Lista con clave estable. Reutiliza el DOM de los elementos que se repiten.
 *   ${repeat(productos, (p) => p.id, (p) => html`<li>${p.nombre}</li>`)}
 */
export function repeat(items, keyFn, renderItem) {
  return { __lumiRepeat: true, items: items || [], keyFn, render: renderItem };
}

/**
 * Ventana de páginas para un paginador: números y elipsis.
 *   pageWindow(10, 102) -> [1, '…', 8, 9, 10, 11, 12, '…', 102]
 */
export function pageWindow(current, total, options = {}) {
  const { windowSize = 2, edgeCount = 1 } = options;
  const last = Math.max(1, Number(total) || 1);
  const now = Math.min(Math.max(1, Number(current) || 1), last);

  if (last === 1) return [1];

  const pages = new Set();
  for (let p = 1; p <= Math.min(edgeCount, last); p += 1) pages.add(p);
  for (let p = Math.max(1, last - edgeCount + 1); p <= last; p += 1) pages.add(p);
  for (let p = Math.max(1, now - windowSize); p <= Math.min(last, now + windowSize); p += 1) pages.add(p);

  const sorted = [...pages].sort((a, b) => a - b);
  const output = [];
  let previous = 0;

  for (const page of sorted) {
    if (previous && page - previous > 1) output.push('…');
    output.push(page);
    previous = page;
  }

  return output;
}

/**
 * Convierte un objeto en clases: { activo: true, oculto: false } -> "activo".
 */
export function classMap(classes = {}) {
  return Object.keys(classes)
    .filter((key) => classes[key])
    .join(' ');
}

/**
 * Convierte un objeto en estilos inline: { width: '10px' } -> "width: 10px;".
 */
export function styleMap(styles = {}) {
  return Object.keys(styles)
    .filter((key) => styles[key] !== null && styles[key] !== undefined)
    .map((key) => `${key}: ${styles[key]};`)
    .join(' ');
}

/**
 * Handler para @input que escribe el valor en un objeto reactivo.
 *   <input .value=${this.state.nombre} @input=${onInput(this.state, 'nombre')}>
 */
export function onInput(target, key) {
  return (event) => {
    const element = event.target;
    target[key] = element.type === 'checkbox' ? element.checked : element.value;
  };
}

/**
 * Handler para @change de un <select>.
 */
export function onChange(target, key, transform = (value) => value) {
  return (event) => {
    target[key] = transform(event.target.value, event);
  };
}

/**
 * Valor de un input enlazado a un objeto reactivo (uso: .value=${model(...)}).
 */
export function model(target, key) {
  return target[key];
}

/**
 * Marca un fragmento como HTML de confianza. Úsalo solo con contenido propio.
 */
export function unsafeHTML(markup) {
  const template = document.createElement('template');
  template.innerHTML = markup;
  const fragment = document.createDocumentFragment();
  fragment.appendChild(template.content);
  const holder = document.createElement('span');
  holder.appendChild(fragment);
  return holder;
}

export { html };
