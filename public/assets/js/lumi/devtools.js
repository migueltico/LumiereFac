/**
 * Lumi · Devtools
 * ------------------------------------------------------------------
 * Registro de componentes definidos e instancias montadas, con contadores
 * de render. Sirve para diagnosticar durante la migración.
 *
 *   import { inspect } from '/js/lumi/index.js';
 *   inspect();   // tabla en consola + resumen
 */

const definitions = new Map();
const live = new Set();

export function registerDefinition(tag, options) {
  if (definitions.has(tag)) return;
  definitions.set(tag, { tag, options, instances: 0, renders: 0, lastMs: 0 });
}

export function registerInstance(element, tag) {
  live.add(element);
  const definition = definitions.get(tag);
  if (definition) definition.instances += 1;
}

export function unregisterInstance(element, tag) {
  live.delete(element);
  const definition = definitions.get(tag);
  if (definition) definition.instances = Math.max(0, definition.instances - 1);
}

export function noteRender(tag, ms = 0) {
  const definition = definitions.get(tag);
  if (!definition) return;
  definition.renders += 1;
  definition.lastMs = ms;
}

/** Devuelve el resumen y lo imprime como tabla. */
export function inspect() {
  const components = [...definitions.values()].map((definition) => ({
    componente: definition.tag,
    montados: definition.instances,
    renders: definition.renders,
    ultimoMs: Math.round(definition.lastMs * 100) / 100,
  }));

  if (typeof console !== 'undefined' && typeof console.table === 'function') {
    console.table(components);
  }

  return {
    components,
    instances: live.size,
    totalRenders: components.reduce((total, item) => total + item.renders, 0),
  };
}

/** Lista de componentes definidos (sin imprimir). */
export function listComponents() {
  return [...definitions.values()].map((definition) => definition.tag);
}
