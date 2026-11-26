/**
 * Banco de pruebas de rendimiento: Lumi vs reconstruir innerHTML.
 * 500 filas, mediana de 5 corridas por operación.
 */

import { html, signal, repeat, renderEffect } from '../index.js';

const N = 500;
const RUNS = 7;

const generar = () =>
  Array.from({ length: N }, (_, i) => ({
    id: i + 1,
    nombre: `Producto ${i + 1}`,
    precio: (i + 1) * 125,
    stock: i % 40,
  }));

const money = (value) => `₡${value.toLocaleString('es-CR')}`;

function vanillaTable(items) {
  const filas = items
    .map(
      (p) =>
        `<tr><td>${p.id}</td><td>${p.nombre}</td><td>${money(p.precio)}</td><td>${p.stock}</td></tr>`
    )
    .join('');
  return `<table><thead><tr><th>#</th><th>Producto</th><th>Precio</th><th>Stock</th></tr></thead><tbody>${filas}</tbody></table>`;
}

const lumiTemplate = (items) => html`
  <table>
    <thead>
      <tr><th>#</th><th>Producto</th><th>Precio</th><th>Stock</th></tr>
    </thead>
    <tbody>
      ${repeat(
        items,
        (p) => p.id,
        (p) => html`<tr><td>${p.id}</td><td>${p.nombre}</td><td>${money(p.precio)}</td><td>${p.stock}</td></tr>`
      )}
    </tbody>
  </table>`;

const median = (values) => {
  const sorted = [...values].sort((a, b) => a - b);
  return sorted[Math.floor(sorted.length / 2)];
};

function measure(fn, runs = RUNS) {
  // Calentamiento descartado: evita medir la compilación JIT.
  fn(-1);
  const times = [];
  for (let i = 0; i < runs; i += 1) {
    const start = performance.now();
    fn(i);
    times.push(performance.now() - start);
  }
  return median(times);
}

/* ------------------------------------------------------------------ */
/* Lumi                                                                */
/* ------------------------------------------------------------------ */

const lumiHost = document.getElementById('lumi-host') || document.createElement('div');
lumiHost.style.display = 'none';
document.body.appendChild(lumiHost);

const [lumiRows, setLumiRows] = signal(generar());
let stopLumi = null;
const lumiTimes = {};

lumiTimes.mount = measure(() => {
  if (stopLumi) stopLumi();
  lumiHost.replaceChildren();
  setLumiRows(generar());
  stopLumi = renderEffect(lumiHost, () => lumiTemplate(lumiRows()));
});

lumiTimes.updateOne = measure(() => {
  const base = lumiRows();
  const next = base.slice();
  next[250] = { ...next[250], stock: next[250].stock + 1 };
  setLumiRows(next);
});

lumiTimes.reorder = measure(() => {
  const reversed = [...lumiRows()].reverse();
  setLumiRows(reversed);
});

/* ------------------------------------------------------------------ */
/* innerHTML                                                           */
/* ------------------------------------------------------------------ */

const vanillaHost = document.createElement('div');
vanillaHost.style.display = 'none';
document.body.appendChild(vanillaHost);

let vanillaItems = generar();
const vanillaTimes = {};

vanillaTimes.mount = measure(() => {
  vanillaItems = generar();
  vanillaHost.innerHTML = vanillaTable(vanillaItems);
});

vanillaTimes.updateOne = measure(() => {
  vanillaItems = vanillaItems.slice();
  vanillaItems[250] = { ...vanillaItems[250], stock: vanillaItems[250].stock + 1 };
  vanillaHost.innerHTML = vanillaTable(vanillaItems);
});

vanillaTimes.reorder = measure(() => {
  vanillaItems = [...vanillaItems].reverse();
  vanillaHost.innerHTML = vanillaTable(vanillaItems);
});

/* ------------------------------------------------------------------ */
/* Resultados                                                          */
/* ------------------------------------------------------------------ */

const etiquetas = {
  mount: 'Montar 500 filas',
  updateOne: 'Actualizar una fila',
  reorder: 'Reordenar 500 filas',
};

const body = document.querySelector('#results tbody');
const summary = {};

for (const key of Object.keys(etiquetas)) {
  const lumi = lumiTimes[key];
  const vanilla = vanillaTimes[key];
  const ratio = vanilla / lumi;
  summary[key] = { lumi, vanilla, ratio };

  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td>${etiquetas[key]}</td>
    <td class="num">${lumi.toFixed(2)} ms</td>
    <td class="num">${vanilla.toFixed(2)} ms</td>
    <td class="num ${ratio >= 1 ? 'better' : 'worse'}">${ratio >= 1 ? `${ratio.toFixed(1)}× más rápido` : `${(1 / ratio).toFixed(1)}× más lento`}</td>`;
  body.appendChild(tr);
}

document.getElementById('note').textContent =
  `Lumi: ${lumiTimes.mount.toFixed(2)} ms montaje, ${lumiTimes.updateOne.toFixed(2)} ms actualización, ${lumiTimes.reorder.toFixed(2)} ms reordenar. ` +
  `innerHTML: ${vanillaTimes.mount.toFixed(2)} / ${vanillaTimes.updateOne.toFixed(2)} / ${vanillaTimes.reorder.toFixed(2)} ms.`;

document.body.dataset.status = 'ok';
document.body.dataset.summary = JSON.stringify(summary);
document.title = 'Lumi · rendimiento (listo)';
