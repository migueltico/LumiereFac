/* Generado por tools/lumi/compilar.mjs desde frontend/componentes/demo-svelte.lumi. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
import { signal } from '/js/lumi/index.js';

__defineComponent("demo-svelte", {
  props: {},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

const [veces, setVeces] = signal(0);
const sumar = () => setVeces(veces() + 1);

const [items, setItems] = signal([
  { id: 1, nombre: 'Uno' },
  { id: 2, nombre: 'Dos' },
]);

const agregar = () => setItems([...items(), { id: Date.now(), nombre: `Item ${items().length + 1}` }]);
const quitar = (id) => setItems(items().filter((item) => item.id !== id));

    const __plantilla = () => __html`<div class="demo-lumi">
  <p>
    <button type="button" @click=${sumar} class="btn-demo">
      Pulsado ${veces()} ${veces() === 1 ? 'vez' : 'veces'}
    </button>
  </p>

  ${__when(veces() > 3, () => __html`
    <p class="aviso">Vas bien, sigue así</p>
  `, () => __html`
    <p class="nota">Pulsa el botón varias veces</p>
  `)}

  <ul class="lista-demo">
    ${__repeat(items(), (item, indice) => item.id, (item, indice) => __html`
      <li class=${[(indice === 0) ? 'destacado' : ''].filter(Boolean).join(" ")}>
        ${indice + 1}. ${item.nombre}
        <button type="button" @click=${() => quitar(item.id)}>Quitar</button>
      </li>
    `)}
  </ul>

  <button type="button" @click=${agregar}>Agregar</button>
</div>`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: "& .demo-lumi { border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; }\n  & .demo-lumi ul { margin: 12px 0; padding-left: 20px; }\n  & .aviso { color: #166534; font-weight: 600; }\n  & .nota { color: #64748b; }\n  & .destacado { font-weight: 700; color: #0369a1; }",
});
