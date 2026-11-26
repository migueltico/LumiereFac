# Lumi · ejemplos de uso y equivalencias con React

Guía de código: cómo se escribe cada pieza, cómo se compara con React y en qué
se diferencia. **No hay nada montado en la aplicación**: son ejemplos de la
librería.

> **Estructura de los ejemplos.** La forma recomendada es `css` + `script` + `html`:
> `script()` devuelve los bindings y `html(bindings)` los recibe. Los nombres
> anteriores (`styles`, `setup`, `template`) siguen funcionando; algunos ejemplos de
> abajo los usan por simplicidad.

Para probar cualquiera de estos ejemplos: crea un archivo `.js`, cárgalo con
`<script type="module">` desde una página y usa el componente como etiqueta.

---

## Índice

1. [Componente mínimo](#1-componente-mínimo)
2. [Estado local](#2-estado-local)
3. [Props: datos del padre al hijo](#3-props-datos-del-padre-al-hijo)
4. [Contenido dentro de un componente (children)](#4-contenido-dentro-de-un-componente-children)
5. [Pasar funciones y recibir eventos](#5-pasar-funciones-y-recibir-eventos)
6. [Un componente dentro de otro: botón dentro de modal](#6-un-componente-dentro-de-otro-botón-dentro-de-modal)
7. [Cómo funciona el renderizado](#7-cómo-funciona-el-renderizado)
8. [Efectos (lo más parecido a useEffect)](#8-efectos-lo-más-parecido-a-useeffect)
9. [Estado derivado (useMemo)](#9-estado-derivado-usememo)
10. [Referencias al DOM (useRef)](#10-referencias-al-dom-useref)
11. [Estilos](#11-estilos)
12. [Estado global (Context / Redux)](#12-estado-global-context--redux)
13. [Rutas (React Router)](#13-rutas-react-router)
14. [Datos asíncronos](#14-datos-asíncronos)
15. [Formularios](#15-formularios)
16. [Errores y bucles infinitos](#16-errores-y-bucles-infinitos)
17. [Montar en HTML existente (createRoot)](#17-montar-en-html-existente-createroot)
18. [Lo que NO existe o NO es igual](#18-lo-que-no-existe-o-no-es-igual)
19. [Errores comunes](#19-errores-comunes)
20. [Tabla de equivalencias](#20-tabla-de-equivalencias)

---

## 1. Componente mínimo

**React**

```jsx
function Contador() {
  const [total, setTotal] = useState(0);
  return <button onClick={() => setTotal(total + 1)}>Pulsado {total} veces</button>;
}
```

**Lumi**

```js
import { html, defineComponent, signal } from '/js/lumi/index.js';

defineComponent('mi-contador', {
  css: '& .btn { font-weight: 600 }',

  script() {
    const [total, setTotal] = signal(0);
    return { total, setTotal };
  },

  html({ total, setTotal }) {
    return html`
      <button class="btn" @click=${() => setTotal(total() + 1)}>
        Pulsado ${total()} ${total() === 1 ? 'vez' : 'veces'}
      </button>`;
  },
});
```

```html
<mi-contador></mi-contador>
```

Qué cambia respecto a React:

- No hay JSX ni build: `html` es un template literal.
- No hay hooks: el estado se crea en `script()` y se pasa a `html()`.
- `signal(0)` devuelve **dos funciones**: leer (`total()`) y escribir (`setTotal`).
- El componente es una etiqueta HTML real (`<mi-contador>`), no una función que
  se invoca.

---

## 2. Estado local

Hay dos formas equivalentes.

### 2.1 `state`, lo más parecido a `useState`

```js
defineComponent('mi-contador', {
  state: () => ({ total: 0 }),
  template() {
    return html`
      <button @click=${() => { this.state.total += 1; }}>
        ${this.state.total}
      </button>`;
  },
});
```

| React | Lumi |
|---|---|
| `useState(0)` | `state: () => ({ total: 0 })` |
| `total` | `this.state.total` |
| `setTotal(1)` | `this.state.total = 1` |
| `setTotal(t => t + 1)` | `this.state.total += 1` |

### 2.2 `signal`, para estado fuera del componente

```js
import { signal, computed } from '/js/lumi/index.js';

const [precio, setPrecio] = signal(1000);
const [cantidad, setCantidad] = signal(2);
const total = computed(() => precio() * cantidad());

setCantidad(3);
total(); // 3000
```

React no tiene un equivalente directo: lo más cercano es `useState` dentro de un
componente o una librería externa. Aquí el estado puede vivir donde quieras.

**Diferencia importante:** el setter de una señal interpreta las funciones como
“updater” (`setCantidad(n => n + 1)`). Si quieres **guardar** una función dentro
de una señal, envuélvela: `setFn(() => miFuncion)`.

---

## 3. Props: datos del padre al hijo

```js
defineComponent('tarjeta-producto', {
  props: {
    nombre: 'Sin nombre',
    precio: { type: Number, default: 0 },
    oferta: { type: Boolean, default: false },
  },
  template() {
    return html`
      <article class="card">
        <h3>${this.props.nombre}</h3>
        <p>₡${this.props.precio}</p>
        ${this.props.oferta ? html`<span class="badge">Oferta</span>` : ''}
      </article>`;
  },
});
```

```js
html`
  <tarjeta-producto
    nombre="Camiseta"
    .precio=${8500}
    ?oferta=${true}
  ></tarjeta-producto>`
```

| React | Lumi |
|---|---|
| `<Tarjeta nombre="Camiseta" precio={8500} oferta />` | `.precio=${8500}` y `?oferta=${true}` |
| `props.precio` | `this.props.precio` |
| `defaultProps` / `?? valor` | `default` en la definición |
| Cualquier tipo | Atributo = string; `.prop` = valor real |

Reglas:

- Atributo normal (`nombre="Camiseta"`): llega como **string**.
- `.prop=${valor}`: asigna la **propiedad** del elemento, conserva tipo (número,
  objeto, array, función).
- `?prop=${bool}`: atributo booleano (`disabled`, `selected`…).
- Los nombres de atributo van en kebab-case: `fecha-creacion` → `props.fechaCreacion`.

---

## 4. Contenido dentro de un componente (children)

**React**

```jsx
<Panel titulo="Resumen"><p>Contenido</p></Panel>
```

### 4.1 Sin Shadow DOM: prop `content`

```js
defineComponent('mi-panel', {
  props: { titulo: '', content: null },
  template() {
    return html`
      <section class="panel">
        <h4>${this.props.titulo}</h4>
        ${this.props.content}
      </section>`;
  },
});
```

```js
html`<mi-panel titulo="Resumen" .content=${html`<p>Contenido</p>`}></mi-panel>`
```

### 4.2 Con Shadow DOM: `<slot>` nativo

```js
defineComponent('mi-panel-shadow', {
  shadow: true,
  styles: ':host { display: block } .panel { border: 1px solid #ddd; padding: 12px }',
  props: { titulo: '' },
  template() {
    return html`
      <div class="panel">
        <h4>${this.props.titulo}</h4>
        <slot></slot>
      </div>`;
  },
});
```

```html
<mi-panel-shadow titulo="Resumen"><p>Contenido</p></mi-panel-shadow>
```

**Diferencia con React:** `children` es una propiedad del DOM; no la uses como
prop. Usa `content` (sin shadow) o `<slot>` (con shadow).

---

## 5. Pasar funciones y recibir eventos

### 5.1 Callback como prop (igual que React)

```js
defineComponent('lumi-boton', {
  props: { label: '', onPulsar: null },
  template() {
    return html`
      <button class="btn" @click=${() => {
        if (typeof this.props.onPulsar === 'function') this.props.onPulsar('hola');
      }}>
        ${this.props.label}
      </button>`;
  },
});
```

```js
html`
  <lumi-boton label="Guardar"
    .onPulsar=${(mensaje) => console.log('pulsado', mensaje)}>
  </lumi-boton>`
```

React: `<Boton onPulsar={(m) => ...} />`. Es el mismo patrón.

### 5.2 Eventos nativos (la alternativa recomendada)

El componente emite un `CustomEvent` y el padre lo escucha con `@nombre`:

```js
defineComponent('lumi-boton', {
  props: { label: '' },
  template() {
    return html`<button @click=${() => this.emit('pulsar', { texto: this.props.label })}>
      ${this.props.label}
    </button>`;
  },
});
```

```js
html`<lumi-boton label="Guardar" @pulsar=${(event) => console.log(event.detail)}></lumi-boton>`
```

| React | Lumi |
|---|---|
| `onClick={fn}` | `.onPulsar=${fn}` (prop) o `@pulsar=${fn}` (evento) |
| `onClick` nativo del DOM | `@click=${fn}` |
| `e.stopPropagation()` | igual |
| `props.onChange(valor)` | `this.emit('cambio', valor)` |

Los eventos burbujean y cruzan Shadow DOM (`composed: true`), así que un padre
puede escucharlos aunque el hijo tenga shadow.

---

## 6. Un componente dentro de otro: botón dentro de modal

**React**

```jsx
<Modal titulo="Editar" abierto={abierto}>
  <Boton onClick={cerrar}>Cancelar</Boton>
  <Boton onClick={guardar}>Guardar</Boton>
</Modal>
```

**Lumi** — botón:

```js
import { html, defineComponent } from '/js/lumi/index.js';

defineComponent('lumi-boton', {
  props: { label: '', variant: 'primary', disabled: { type: Boolean, default: false } },
  template() {
    return html`
      <button
        class="btn btn-${this.props.variant}"
        ?disabled=${this.props.disabled}
        @click=${() => this.emit('pulsar')}
      >${this.props.label}</button>`;
  },
});
```

Modal que usa el botón:

```js
import { html, defineComponent, when } from '/js/lumi/index.js';

defineComponent('lumi-modal', {
  props: { titulo: 'Modal', content: null },
  state: () => ({ abierto: false }),
  methods: {
    abrir() { this.state.abierto = true; },
    cerrar() { this.state.abierto = false; this.emit('cerrar'); },
  },
  template() {
    return html`
      ${when(this.state.abierto, () => html`
        <div class="modal-fondo" @click=${() => this.cerrar()}>
          <div class="modal-caja" @click=${(event) => event.stopPropagation()}>
            <h3>${this.props.titulo}</h3>
            <div class="modal-cuerpo">${this.props.content}</div>
            <footer class="modal-pie">
              <lumi-boton label="Cancelar" variant="secondary"
                          @pulsar=${() => this.cerrar()}></lumi-boton>
              <lumi-boton label="Guardar"
                          @pulsar=${() => this.emit('guardar')}></lumi-boton>
            </footer>
          </div>
        </div>`)}
    `;
  },
});
```

Uso desde el padre:

```js
defineComponent('app-clientes', {
  template() {
    let modal = null;
    return html`
      <button class="btn btn-primary" @click=${() => modal.abrir()}>Editar</button>

      <lumi-modal
        ref=${(el) => { modal = el; }}
        titulo="Editar cliente"
        .content=${html`<p>Formulario…</p>`}
        @guardar=${() => console.log('guardar')}
        @cerrar=${() => console.log('cerrar')}
      ></lumi-modal>`;
  },
});
```

Patrones que se ven aquí:

- **Componente dentro de componente**: `<lumi-boton>` dentro de `<lumi-modal>`.
- **Padre → hijo**: `titulo` y `content` por props.
- **Hijo → padre**: `emit('guardar')` y el padre escucha `@guardar`.
- **Acción imperativa**: `ref` para obtener el elemento y llamar `modal.abrir()`
  (en React: `useRef` + `ref.current.show()`).

---

## 7. Cómo funciona el renderizado

No hay árbol virtual ni reconciliación. El flujo es:

1. `template()` se ejecuta dentro de un efecto reactivo.
2. Al leer señales (`this.state.x`, `total()`, props), el efecto queda suscrito.
3. Cuando una señal cambia, `template()` se vuelve a ejecutar.
4. El motor compara el HTML generado con el anterior y **actualiza solo las
   partes que cambiaron**: un texto, un atributo, una clase.
5. Los nodos que no cambian **se conservan** (foco, caret, scroll, estado de
   inputs).

```js
defineComponent('mi-formulario', {
  state: () => ({ nombre: '' }),
  template() {
    return html`
      <input
        .value=${this.state.nombre}
        @input=${(event) => { this.state.nombre = event.target.value; }}
      />
      <p>Hola ${this.state.nombre || 'invitado'}</p>`;
  },
});
```

Al escribir, solo se actualiza el texto del `<p>`; el `<input>` es el mismo nodo,
así que el cursor no salta (en React esto se resuelve con inputs controlados y
suele ser fuente de bugs).

### Condicionales

```js
// React: {abierto && <p>Abierto</p>}
${when(this.state.abierto, () => html`<p>Abierto</p>`)}

// Con alternativas
${when(this.state.abierto,
  () => html`<p>Abierto</p>`,
  () => html`<p>Cerrado</p>`)}

// Forma corta (ternario) también funciona
${this.state.abierto ? html`<p>Abierto</p>` : ''}
```

### Listas

```js
// React: items.map(i => <li key={i.id}>{i.nombre}</li>)
${repeat(
  this.state.items,
  (item) => item.id,                    // clave
  (item) => html`<li>${item.nombre}</li>`
)}
```

`repeat` reutiliza el DOM de las filas que se repiten: reordenar no recrea nodos.

### Texto, atributos y propiedades

```js
html`
  <div class=${classMap({ activo: this.state.activo })}>   <!-- clase -->
    ${this.state.titulo}                                   <!-- texto -->
    <input .value=${this.state.texto} />                   <!-- propiedad -->
    <button ?disabled=${!this.state.valido}>Guardar</button> <!-- booleano -->
  </div>`
```

---

## 8. Efectos (lo más parecido a `useEffect`)

**React**

```jsx
useEffect(() => {
  const id = setInterval(actualizar, 1000);
  return () => clearInterval(id);
}, []);
```

**Lumi** — `setup()` corre una vez al montar y `onCleanup` al desmontar:

```js
setup({ onCleanup }) {
  const id = setInterval(actualizar, 1000);
  onCleanup(() => clearInterval(id));      // ← lo más parecido al return de useEffect
  return {};
}
```

Efecto que reacciona a señales (dependencias automáticas):

```js
import { effect } from '/js/lumi/index.js';

const stop = effect(() => {
  console.log('cambió el filtro:', filtro());   // se suscribe a filtro
});

stop(); // cancela el efecto
```

React necesita el arreglo de dependencias (`[filtro]`); aquí se detectan solas
con las señales que leas dentro.

### Diferencia importante

React permite devolver una limpieza en `useEffect` que corre **antes de cada
re-ejecución**. Lumi también: `effect` acepta una función de limpieza como
retorno. Además, `onCleanup` sirve para la limpieza final al desmontar:

```js
setup({ onCleanup }) {
  const [busqueda, setBusqueda] = signal('');
  let timer = null;

  effect(() => {
    const texto = busqueda();
    clearTimeout(timer);                       // limpieza de la corrida anterior
    timer = setTimeout(() => cargar(texto), 300);
    return () => clearTimeout(timer);          // equivalente al return de useEffect
  });

  onCleanup(() => clearTimeout(timer));        // limpieza al desmontar
  return { busqueda, setBusqueda };
}
```

### `batch`: varias escrituras, un solo render

React 18 agrupa automáticamente; aquí es explícito:

```js
import { batch } from '/js/lumi/index.js';

batch(() => {
  setFiltro('jeans');
  setPagina(1);
  setCargando(true);
});   // el componente se actualiza una vez
```

### `untracked`: leer sin suscribirse

```js
import { untracked } from '/js/lumi/index.js';

effect(() => {
  const actual = untracked(() => otroEstado());  // no crea dependencia
});
```

No tiene equivalente directo en React (allí se usa `useRef` para “el valor
actual” sin re-renderizar).

---

## 9. Estado derivado (useMemo)

**React**

```jsx
const total = useMemo(() => carrito.reduce((s, i) => s + i.precio, 0), [carrito]);
```

**Lumi**

```js
import { computed } from '/js/lumi/index.js';

const total = computed(() => carrito().reduce((suma, item) => suma + item.precio, 0));

total(); // se recalcula solo cuando cambia carrito
```

| React | Lumi |
|---|---|
| `useMemo(fn, [deps])` | `computed(fn)` (dependencias automáticas) |
| `useCallback(fn, [deps])` | no hace falta: las funciones no invalidan renders |

---

## 10. Referencias al DOM (useRef)

**React**

```jsx
const inputRef = useRef(null);
<input ref={inputRef} />
inputRef.current.focus();
```

**Lumi**

```js
let input = null;

html`<input ref=${(el) => { input = el; }} />`

// después
input.focus();
```

`ref` puede devolver una función de limpieza:

```js
html`<canvas ref=${(canvas) => {
  const ctx = canvas.getContext('2d');
  return () => ctx.release?.();
}}></canvas>`
```

La limpieza corre al desmontar el componente o al reemplazar el nodo.

---

## 11. Estilos

### 11.1 Clases y estilos como objetos

```js
import { classMap, styleMap } from '/js/lumi/index.js';

html`
  <div class=${classMap({ activo: abierto, 'text-danger': error })}>…</div>
  <div style=${styleMap({ width: `${ancho}px`, display: 'none' })}>…</div>`
```

React: `className={...}` y `style={{...}}`. Prácticamente igual.

### 11.2 Estilos del componente sin Shadow DOM

`styles` con `&` (se sustituye por la etiqueta y se inyecta una vez):

```js
defineComponent('mi-tarjeta', {
  styles: `
    & .tarjeta { border: 1px solid #ddd; padding: 16px; }
    & .tarjeta h3 { margin: 0; }
  `,
  template() {
    return html`<div class="tarjeta"><h3>Hola</h3></div>`;
  },
});
```

Genera `mi-tarjeta .tarjeta { … }`: no se filtra al resto de la página.

### 11.3 Shadow DOM

```js
defineComponent('mi-tarjeta', {
  shadow: true,
  styles: '.tarjeta { border: 1px solid #ddd }',
  template() { return html`<div class="tarjeta"><slot></slot></div>`; },
});
```

| React | Lumi |
|---|---|
| CSS Modules / styled-components | `styles` acotado con `&` o Shadow DOM |
| `className` | `class=${classMap(...)}` |
| `style={{...}}` | `style=${styleMap(...)}` |

---

## 12. Estado global (Context / Redux)

**React**: `createContext` + `useContext`, o Redux/Zustand.

**Lumi**: un store de módulo, sin providers.

```js
// tienda.js
import { createStore } from '/js/lumi/index.js';

export const tienda = createStore({
  usuario: null,
  carrito: [],
});

// cualquier componente
import { tienda } from './tienda.js';

defineComponent('mi-carrito', {
  template() {
    return html`<span>${tienda.state.carrito.length} artículos</span>`;
  },
});

// en cualquier lugar
tienda.state.carrito = [...tienda.state.carrito, producto];
```

Fuera de componentes:

```js
tienda.subscribe((valores) => console.log('cambió', valores));
```

**Diferencia:** no existe `Provider`/`useContext` anidado. El estado global es un
objeto importable; para estado por subárbol se pasan props.

---

## 13. Rutas (React Router)

**React Router**

```jsx
<BrowserRouter>
  <Routes>
    <Route path="/" element={<Inicio />} />
    <Route path="/productos" element={<Productos />} />
    <Route path="/productos/:id" element={<Producto />} />
  </Routes>
</BrowserRouter>
```

**Lumi**

```js
import { createRouter, createRouterView, html, defineComponent } from '/js/lumi/index.js';

const router = createRouter({
  routes: [
    { path: '/', component: 'app-inicio' },
    { path: '/productos', component: 'app-productos' },
    { path: '/productos/:id', component: 'app-producto' },
    { path: '/privado', component: 'app-privado', guard: () => usuario() ? true : '/login' },
    { path: '/viejo', redirect: '/' },
    { path: '*', component: 'app-404' },
  ],
});

const view = createRouterView(router);

defineComponent('app-shell', {
  template() {
    return html`
      <nav>
        <a href=${router.href('/productos')}>Productos</a>
      </nav>
      <main>${view()}</main>`;
  },
});
```

| React Router | Lumi |
|---|---|
| `<Link to="/x">` | `<a href=${router.href('/x')}>` o `${linkTo(router, '/x', 'X')}` |
| `useParams()` | `this.props.params` (el router los inyecta) |
| `useSearchParams()` | `this.props.query` |
| `useNavigate()` | `router.navigate('/x')` |
| `NavLink` | `linkTo(...)` agrega la clase activa |
| `path="*"` | `{ path: '*' }` |
| loader/guard | `guard: (match) => true \| '/otra-ruta'` |

Particularidades:

- Modo **hash** por defecto (`#/productos/12`): recargar mantiene la ruta sin
  tocar el servidor.
- Modo **history**: URLs limpias, pero el servidor debe devolver la misma página
  para esas rutas (fallback).
- `router.current()` es una señal: la vista se actualiza sola.
- `router.destroy()` quita los listeners al desmontar una sección.

---

## 14. Datos asíncronos

**React** (sin librerías): `useState` + `useEffect` + loading/error a mano.
**Lumi**: `resource`.

```js
import { resource, jsonFetch } from '/js/lumi/index.js';

const clientes = resource(() => jsonFetch('/clientes/lista.json'));

clientes.loading();   // señal
clientes.error();     // señal
clientes.data();      // señal
clientes.reload();    // vuelve a cargar
```

En un componente:

```js
setup() {
  const lista = resource(async () => {
    const respuesta = await fetch('/clientes/search/searchclient', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ toSearch: '', initLimit: '1', limit: '20' }),
      credentials: 'same-origin',
    });
    const datos = await respuesta.json();
    if (datos.error) throw new Error(datos.msg);
    return datos;
  });
  return { lista };
},
template() {
  const { lista } = this.setup;
  return html`
    ${when(lista.loading(), () => html`<p>Cargando…</p>`)}
    ${when(lista.error(), () => html`<p class="error">${lista.error().message}</p>`)}
    ${when(lista.data(), () => html`
      <ul>${repeat(lista.data().data, (c) => c.idcliente, (c) => html`<li>${c.nombre}</li>`)}</ul>`)}`;
}
```

| React | Lumi |
|---|---|
| `useEffect(() => { fetch(...).then(setData) }, [])` | `resource(fetcher)` |
| `const [loading, setLoading] = useState(false)` | `resource.loading()` |
| `const [error, setError] = useState(null)` | `resource.error()` |
| AbortController manual | descarte automático de respuestas viejas |

Diferencia: `resource` no cancela la petición HTTP, pero **ignora** la respuesta
si ya se disparó otra carga.

---

## 15. Formularios

**React**: inputs controlados + una librería de validación.
**Lumi**: `createForm`.

```js
import { createForm } from '/js/lumi/index.js';

const form = createForm(
  { nombre: '', email: '' },
  {
    nombre: { required: true, min: 3 },
    email: { required: true, email: true },
    repetir: { match: 'email' },
  }
);
```

```js
template() {
  return html`
    <form @submit=${this.enviar}>
      <input .value=${form.values.nombre} @input=${form.input('nombre')} @blur=${form.blur('nombre')} />
      ${when(form.errors.nombre, () => html`<small class="error">${form.errors.nombre}</small>`)}

      <button ?disabled=${form.submitting()}>Guardar</button>
    </form>`;
}
```

Reglas disponibles: `required`, `min`, `max`, `email`, `pattern`, `match`, o una
función `(valor, valores) => 'mensaje' | ''`.

| React | Lumi |
|---|---|
| `value={nombre} onChange={...}` | `.value=${form.values.nombre} @input=${form.input('nombre')}` |
| `errors.nombre` | `form.errors.nombre` |
| `isSubmitting` | `form.submitting()` |
| validación manual | reglas declarativas en `createForm` |
| `reset()` | `form.reset()` |

---

## 16. Errores y bucles infinitos

### Error boundary

React necesita una clase `ErrorBoundary`. En Lumi es automático: si `template()`
lanza una excepción, el componente muestra un aviso y **no rompe la página**.

```js
defineComponent('mi-widget', {
  errorTemplate(error) {
    return html`<div class="error">No se pudo mostrar el widget: ${error.message}</div>`;
  },
  template() { /* … */ },
});
```

También emite el evento `lumi-error`.

### Bucles infinitos

React se queda sin memoria o lanza “Too many re-renders”. Lumi corta el efecto a
las 1000 ejecuciones seguidas y reporta el error:

```
[lumi] bucle infinito: un efecto se ejecutó más de 1000 veces seguidas.
Revisa si escribe una señal que también lee.
```

Sin recargar la página.

### Errores de efectos

```js
import { setErrorHandler } from '/js/lumi/index.js';

setErrorHandler((error) => {
  // enviar a un log, mostrar un aviso, etc.
  console.error('[app]', error);
});
```

---

## 17. Montar en HTML existente (createRoot)

**React**

```jsx
createRoot(document.getElementById('root')).render(<App />);
```

**Lumi**

```html
<div data-lumi="clientes-tabla"
     data-lumi-module="/js/componentes/clientes-tabla.js"
     data-props='{"sucursal":"Alajuela"}'
     data-limite="50"></div>

<script type="module" src="/js/lumi/auto.js"></script>
```

`auto.js` busca los `[data-lumi]`, carga el módulo si hace falta y monta el
componente en ese lugar. `data-props` es JSON; los `data-*` se convierten a props
en camelCase (`data-limite` → `props.limite`).

También puedes montar a mano:

```js
import { mount } from '/js/lumi/index.js';

mount('clientes-tabla', document.querySelector('#contenedor'), { limite: 50 });
```

---

## 18. Lo que NO existe o NO es igual

| Tema | React | Lumi |
|---|---|---|
| JSX / TSX | Sí | No: template literals |
| Build | Necesario | No |
| Árbol virtual | Sí | No: actualización fina |
| Hooks y sus reglas | Sí | No: `setup()` y señales |
| `useEffect` con limpieza por corrida | Sí | Limpieza manual + `onCleanup` |
| `useMemo` / `useCallback` | Sí | `computed` / no hacen falta |
| Context con Provider | Sí | Store importable o props |
| SSR / hidratación | Sí | **No** (la app es PHP, se monta en cliente) |
| Suspense / `lazy` | Sí | No; se puede hacer a mano |
| Portals | Sí | No; se monta en el nodo que quieras |
| Transitions / concurrente | Sí | No |
| `memo` | Sí | No hace falta (actualización por binding) |
| Ecosistema / librerías | Enorme | Ninguno todavía |
| DevTools | Sí | Consola + `setErrorHandler` |
| Props | Cualquier tipo | Atributo = string; `.prop` = tipo real |

---

## 19. Errores comunes

| Síntoma | Causa | Solución |
|---|---|---|
| `total is not a function` | Usaste `const total = signal(0)` en vez de `const [total, setTotal]` | Destructura el par |
| La prop llega como `"30"` | La pasaste como atributo | Usa `.edad=${30}` |
| `setFn(miFuncion)` no guarda la función | El setter trata funciones como updater | `setFn(() => miFuncion)` |
| El hijo no recibe `children` | `children` es del DOM | Usa `content` o `<slot>` |
| `@Click` no funciona | El parser baja el nombre a minúsculas | Usa `@click` |
| El texto con `<` se rompe | El motor detecta etiquetas | Evita `<` suelto junto a una interpolación |
| El router no cambia la vista | No estás leyendo `router.current()` | Usa `createRouterView` o lee la señal |

---

## 20. Tabla de equivalencias

| React | Lumi |
|---|---|
| `function Componente() {}` | `defineComponent('mi-x', { template() {} })` |
| `<Componente />` | `<mi-x></mi-x>` |
| JSX | ``html`…` `` |
| `useState` | `signal` / `state` |
| `useMemo` | `computed` |
| `useEffect` | `effect` + `onCleanup` |
| `useRef` | `ref=${fn}` |
| `useContext` | store importable |
| `props` | `this.props` |
| `children` | `props.content` / `<slot>` |
| `onClick` | `@click` / `@evento` |
| `className` | `class=${classMap(...)}` |
| `style={{}}` | `style=${styleMap(...)}` |
| `cond && <X/>` | `${when(cond, () => html`<x></x>`)}` |
| `items.map(...)` | `${repeat(items, key, tpl)}` |
| `key={id}` | segundo argumento de `repeat` |
| `createRoot().render()` | `autoMount()` / `mount()` |
| React Router | `createRouter` + `createRouterView` |
| `useParams` | `this.props.params` |
| Redux / Zustand | `createStore` |
| ErrorBoundary | incorporado |
| `React.lazy` | `data-lumi-module` (carga bajo demanda) |
