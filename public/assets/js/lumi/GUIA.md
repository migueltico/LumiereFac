# Lumi · Guía completa de herramientas

Todo lo que el framework ofrece, para qué sirve y cómo se usa. Antes de escribir
algo a mano, busca aquí: probablemente ya exista una utilidad.

- **Núcleo**: `/js/lumi/index.js` (sin dependencias, sin build).
- **Componentes de interfaz**: `/js/lumi/ui/index.js` (se cargan aparte).
- **Montaje en HTML existente**: `/js/lumi/auto.js`.
- **Tipos para editor**: `index.d.ts`.
- Ejemplos comparados con React: [`EJEMPLOS.md`](./EJEMPLOS.md).
- Migrar la app: [`MIGRATION.md`](./MIGRATION.md).

---

## 1. Elige por tarea

| Quiero… | Uso… |
|---|---|
| Crear un componente | `defineComponent(tag, options)` |
| Estado local | `signal(valor)` o `state: () => ({})` |
| Estado derivado | `computed(fn)` |
| Reaccionar a cambios | `effect(fn)` o `watch(fuente, cb)` |
| Compartir estado global | `createStore(initial)` |
| Recordar algo tras recargar | `persistedSignal(key, inicial)` / `createStore(..., { persist })` |
| Evitar pasar props por 5 niveles | `this.provide()` / `this.inject()` |
| Cargar datos remotos | `resource(fetcher)` |
| Datos que dependen de filtros/página | `createQuery(fetcher, { params })` |
| Rutas que sobreviven al refresh | `createRouter({ mode: 'hash' })` |
| Tabla con columnas y estados | `<lumi-table>` |
| Paginación | `<lumi-pagination>` |
| Modal | `<lumi-modal>` |
| Pestañas | `<lumi-tabs>` |
| Formulario con validación | `createForm` + `<lumi-field>` |
| Avisos flotantes | `notify('mensaje')` |
| Sacar algo del árbol (toast, tooltip) | `portal(contenido, 'body')` |
| Cargar un componente bajo demanda | `defineAsyncComponent(tag, loader)` |
| Montar en una vista PHP | `data-lumi` + `autoMount()` / `mount()` |
| Ver qué está montado | `inspect()` |
| Probar componentes | `renderTest`, `fireEvent`, `waitFor` |
| Ajustar el framework | `configure({ warnings, autoBatch })` |

---

## 2. Núcleo reactivo

### `signal(initial)`

Devuelve `[leer, escribir]`.

```js
const [total, setTotal] = signal(0);
total();            // leer (se suscribe si estás en un efecto)
setTotal(1);        // valor
setTotal((n) => n + 1);   // updater
setTotal.asValue(fn);     // guardar una función como valor
total.peek();             // leer sin suscribirse
```

### `state: () => ({})` en un componente

Objeto reactivo: `this.state.total += 1`. Cada propiedad es una señal.

### `computed(fn)`

Valor derivado con dependencias automáticas. Se recalcula solo cuando cambia algo
que lee. También puede ser global (fuera de un componente).

### `effect(fn)`

Se ejecuta ya y de nuevo cuando cambian las señales que lee. Puede devolver una
función de limpieza (se llama antes de la siguiente corrida y al detener):

```js
const stop = effect(() => {
  const id = setInterval(cargar, 5000);
  return () => clearInterval(id);
});
stop();
```

### `watch(fuente, callback, { immediate })`

Como `effect`, pero recibe `(nuevo, anterior)` y no re-renderiza.

```js
const stop = watch(precio, (nuevo, viejo) => console.log(nuevo, viejo));
```

### `batch(fn)`

Varias escrituras → un solo render.

```js
batch(() => {
  setFiltro('ana');
  setPagina(1);
});
```

### `untracked(fn)`

Lee señales sin suscribir el efecto actual.

### `reactive(obj)` / `toRaw(obj)`

Objeto con propiedades reactivas; `toRaw` lo convierte a objeto plano.

### `configure({ warnings, autoBatch })`

- `warnings: false` silencia los avisos de desarrollo (clave duplicada, prop desconocida).
- `autoBatch: true` agrupa las escrituras síncronas y renderiza en el siguiente
  microtask (estilo React 18). Desactivado por defecto.

---

## 3. Plantillas

```js
import { html } from '/js/lumi/index.js';

html`<h1 class=${clase}>${titulo}</h1>`;
html`<input .value=${texto} @input=${alEscribir} ?disabled=${bloqueado} />`;
html`<div ref=${(el) => { caja = el; }}></div>`;
```

| Sintaxis | Significado |
|---|---|
| `${valor}` | texto, nodo, plantilla o lista |
| `atributo=${valor}` | atributo |
| `.prop=${valor}` | propiedad del elemento (tipos reales) |
| `?booleano=${valor}` | atributo booleano |
| `@evento=${fn}` | listener |
| `ref=${fn}` | referencia al elemento (puede devolver limpieza) |

### Directivas

| Utilidad | Para qué |
|---|---|
| `when(cond, () => ..., () => ...)` | condicional |
| `repeat(items, clave, plantilla)` | lista con clave estable (reutiliza DOM) |
| `pageWindow(actual, total)` | números de página con elipsis |
| `classMap({ activa: true })` | clases condicionales |
| `styleMap({ width: '10px' })` | estilos inline |
| `onInput(fn)` / `onChange(fn)` | handlers que reciben el valor |
| `unsafeHTML(markup)` | HTML crudo (solo con contenido de confianza) |

Renderizado fino: solo se actualizan las partes que cambian; no hay árbol
virtual ni reconciliación.

### `render`, `renderEffect`, `update`, `unmount`

Para montar plantillas sin componente:

```js
const stop = renderEffect(document.querySelector('#raiz'), () => html`<p>${hora()}</p>`);
```

---

## 4. Componentes

### Componentes en archivo `.lumi` (estilo Svelte)

El formato recomendado es un archivo `.lumi` con **markup, `<script>` y `<style>`**,
igual que Svelte:

```html
<script>
import { signal } from '/js/lumi/index.js';
import '/js/lumi/ui/index.js';

export let titulo = 'Contador';          // prop (estilo Svelte)

const [total, setTotal] = signal(0);
const sumar = () => setTotal(total() + 1);
onCleanup(() => console.log('fuera'));   // limpieza al desmontar

const items = () => ['uno', 'dos'];
</script>

<section class="tarjeta">
  <h3>{titulo}</h3>
  <button on:click={sumar}>Pulsado {total()} veces</button>

  {#if total() > 3}
    <p class="aviso">Vas bien</p>
  {:else}
    <p class="nota">Sigue</p>
  {/if}

  <ul>
    {#each items() as item, indice (item)}
      <li class:primero={indice === 0}>{item}</li>
    {/each}
  </ul>
</section>

<style>
  & .tarjeta { padding: 16px; }
  & .aviso { color: #166534; }
</style>
```

Sintaxis soportada:

| Sintaxis | Significado |
|---|---|
| `{expresión}` | interpolación en texto o atributos |
| `on:evento={fn}` | evento (se compila a `@evento`) |
| `class:nombre={cond}` | clase condicional |
| `atributo={expr}` | atributo; en `value`/`checked`/`selected` va como propiedad |
| `disabled={expr}` y booleanos conocidos | atributo booleano |
| `{#if}{:else if}{:else}{/if}` | condicionales |
| `{#each lista as item, indice (clave)}{/each}` | listas con clave |
| `{@html expr}` | HTML crudo (contenido de confianza) |
| `export let nombre = valor;` | prop del componente |
| `onCleanup(fn)` | limpieza al desmontar |

El markup se compila **dentro** del script, así que ve sus variables sin
`return` ni `this.setup`.

Compilación (sin dependencias, salida legible):

```powershell
npm run lumi:build     # compila una vez
npm run lumi:watch     # recompila al guardar
```

- Fuente: `frontend/componentes/*.lumi`
- Salida: `public/assets/js/app/componentes/*.js` (se versiona)
- **Producción**: se sirve el JS ya compilado; el servidor no necesita Node.
  El despliegue puede ejecutar `npm run lumi:build` antes de publicar.
  Nunca se compila en el navegador.

**VS Code**: `.vscode/settings.json` asocia `*.lumi` con HTML (colores base).
Para resaltar también las directivas de Lumi:

```powershell
code --install-extension .vscode/extensions/lumi-language
```

### Componentes en JavaScript (defineComponent)

Estructura de tres secciones — **css**, **script** y **html** — más los props.
`html()` recibe los bindings que devuelve `script()`, así no hace falta
`this.setup`.

```js
defineComponent('mi-tarjeta', {
  css: '& .caja { padding: 16px }',

  props: { titulo: '', precio: { type: Number, default: 0 } },

  script({ onCleanup }) {
    const [abierto, setAbierto] = signal(false);
    const alternar = () => setAbierto(!abierto());
    onCleanup(() => {});
    return { abierto, alternar };
  },

  html({ abierto, alternar }) {
    return html`
      <div class="caja">
        <h3>${this.props.titulo}</h3>
        ${when(abierto(), () => html`<p>₡${this.props.precio}</p>`)}
        <button @click=${alternar}>Ver</button>
      </div>`;
  },
});
```

Los nombres anteriores `setup`, `template` y `styles` **siguen funcionando**
(`script`/`html`/`css` son alias preferidos). Un componente también puede usar
`state` para estado simple y `methods` para exponer funciones en el elemento.

| Pieza | Para qué |
|---|---|
| `props` | datos del padre (atributos = string, `.prop` = tipo real) |
| `script(ctx)` | lógica que corre una vez; devuelve los bindings; `ctx.onCleanup` libera al desmontar |
| `html(bindings)` | plantilla reactiva; recibe lo que devolvió `script()` |
| `css` + `&` | estilos acotados sin shadow |
| `shadow` | Shadow DOM (con `<slot>`) |
| `state` | atajo para estado simple sin `script` |
| `methods` | funciones en el prototipo (`elemento.metodo()`) |
| `errorTemplate` | qué mostrar si la plantilla falla |
| `onConnected` / `onDisconnected` / `onUpdated` | ciclo de vida |

Otras ayudas del componente:

- `this.emit('nombre', detalle)` → `CustomEvent` que burbujea.
- `this.$('selector')` / `this.$$('selector')` → buscar dentro.
- `this.provide(clave, valor)` / `this.inject(clave, respaldo)` → contexto.
- `this.props`, `this.state`, `this.setup`.

### Contexto (`provide` / `inject`)

```js
// ancestro
setup() {
  this.provide('usuario', { nombre: 'Admin' });
}
// descendiente
setup() {
  this.usuario = this.inject('usuario', null);
}
```

Para valores que cambian, provee una señal o un objeto reactivo.

---

## 5. Estado global y persistencia

### `createStore(initial, options)`

```js
const prefs = createStore({ filas: 20 }, { persist: 'app:prefs' });
prefs.state.filas = 50;              // cualquier componente reacciona
prefs.subscribe((estado) => {});     // opcional
prefs.reset();
prefs.destroy();
```

Opciones de persistencia: `persist` (clave), `storage: 'local' | 'session'`,
`version`, `migrate(datos, version)`, `ttl`, `debounce`, `sync` (entre pestañas).

### `persistedSignal(key, inicial, options)`

```js
const [filtro, setFiltro] = persistedSignal('clientes:filtro', '');
const [filas] = persistedSignal('clientes:filas', 20, { storage: 'session' });
setFiltro('ana');
setFiltro.reset();
```

Incluye TTL, versión/migración y sincronización entre pestañas. Si el navegador
bloquea el almacenamiento, usa memoria.

Utilidades sueltas: `readPersisted`, `writePersisted`, `clearPersisted`, `onStorage`.

---

## 6. Datos asíncronos

### `resource(fetcher, options)`

```js
const lista = resource(() => jsonFetch('/api/lista'), {
  retry: { attempts: 3, delay: 500 },   // reintenta ante error
  poll: 30000,                          // recarga cada 30 s
  dedupe: true,                         // reutiliza petición idéntica en vuelo
  immediate: false,
  initial: [],
});
```

Estados: `data()`, `error()`, `loading()`, `started()`.
Acciones: `load(args)`, `reload()`, `cancel()`, `mutate(valor)`, `reset()`.
El fetcher recibe `(…args, { signal, attempt })`: usa `signal` para abortar.

### `createQuery(fetcher, { params })`

Recarga sola cuando cambian los parámetros; descarta respuestas viejas y aborta
la petición anterior.

```js
const [page, setPage] = signal(1);
const lista = createQuery(
  ({ page }, { signal }) => fetch(`/api/lista?page=${page}`, { signal }).then((r) => r.json()),
  { params: () => ({ page: page() }), onCleanup }   // onCleanup viene de setup
);

lista.loading(); lista.error(); lista.data(); lista.refresh(); lista.stop();
```

### Utilidades

`jsonFetch(url, options)`, `postForm(url, datos)`, `toFormData(datos)`, `nextTick()`.

---

## 7. Formularios

```js
const form = createForm(
  { nombre: '', email: '' },
  {
    nombre: { required: true, min: 3 },
    email: { required: true, email: true, validateAsync: async (valor) => {
      const existe = await consultarSiExiste(valor);
      return existe ? 'Ese correo ya existe' : '';
    } },
    repetir: { match: 'email' },
  }
);
```

| Pieza | Para qué |
|---|---|
| `form.values` | valores reactivos |
| `form.errors` / `form.touched` | errores y campos tocados |
| `form.valid()` / `form.isDirty()` | derivados |
| `form.submitting()` / `form.submitted()` / `form.validating()` | estados |
| `form.set(nombre, valor)` / `form.input(nombre)` / `form.blur(nombre)` | cambios |
| `form.validate()` / `form.validateAsync()` | validar todo (síncrono/asíncrono) |
| `form.setErrors({...})` / `form.clearErrors()` | errores del servidor |
| `form.handleSubmit(async (valores) => ...)` | envío con validación (incluye asíncrona) |
| `form.reset()` | volver al inicio |

En plantilla, usa `<lumi-field>` (ver sección de UI) o los enlaces directos:

```js
html`<input .value=${form.values.nombre} @input=${form.input('nombre')} @blur=${form.blur('nombre')} />`
```

---

## 8. Rutas

```js
const router = createRouter({
  mode: 'hash',                       // 'hash' sobrevive recargar sin tocar el servidor
  routes: [
    { path: '/', component: 'app-inicio' },
    { path: '/productos', component: 'app-productos' },
    { path: '/productos/:id', component: 'app-producto' },
    { path: '/privado', component: 'app-privado', guard: () => usuario() ? true : '/login' },
    { path: '/viejo', redirect: '/' },
    { path: '*', component: 'app-no-encontrado' },
  ],
  scrollToTop: true,
});

const view = createRouterView(router);   // ${view()} en la plantilla
```

| Necesito… | Uso… |
|---|---|
| Navegar | `router.navigate('/productos/12')` |
| Enlace | `router.href('/x')` o `linkTo(router, '/x', 'X')` |
| Saber si estoy en una ruta | `router.isActive('/clientes')` |
| Cambiar query sin perder la ruta | `router.setQuery({ page: 2 })` |
| Parámetros | `router.params` o `this.props.params` en la vista |
| Query | `router.query` o `this.props.query` |
| Guard global | `router.beforeEach((to, from) => true \| false \| '/otra')` |
| Después de navegar | `router.afterEach((to, from) => {})` |
| Atrás con scroll restaurado | `router.back()` |
| Desmontar | `router.destroy()` |

---

## 9. Componentes de interfaz (`/js/lumi/ui/index.js`)

```js
import '/js/lumi/ui/index.js';
import { notify } from '/js/lumi/ui/index.js';
```

### `<lumi-table>`

```js
html`<lumi-table
  .columns=${[
    { key: 'nombre', label: 'Cliente' },
    { key: 'saldo', label: 'Saldo', align: 'right', render: (f) => `₡${f.saldo}` },
  ]}
  .rows=${filas}
  row-key="id"
  .loading=${cargando()}
  empty="Sin resultados"
  @fila=${(e) => abrir(e.detail.fila)}
></lumi-table>`
```

### `<lumi-pagination>`

```js
html`<lumi-pagination
  .page=${pagina()}
  .total=${totalPaginas()}
  .limit=${filas()}
  @cambio=${(e) => setPagina(e.detail.page)}
  @limite=${(e) => setFilas(e.detail.limit)}
></lumi-pagination>`
```

### `<lumi-modal>`

```js
html`<lumi-modal
  .open=${abierto()}
  titulo="Editar cliente"
  .content=${html`<p>…</p>`}
  .footer=${html`<button @click=${cerrar}>Cerrar</button>`}
  @cerrar=${() => setAbierto(false)}
></lumi-modal>`
```

Se dibuja en un portal, bloquea el scroll, cierra con Escape/clic en el fondo y
enfoca la caja.

### `<lumi-tabs>`

```js
html`<lumi-tabs .tabs=${[{ id: 'a', label: 'A', content: html`<p>…</p>` }]}
                .active=${activa()}
                @cambio=${(e) => setActiva(e.detail.id)}></lumi-tabs>`
```

### `<lumi-field>`

```js
html`<lumi-field .form=${form} name="nombre" label="Nombre" required></lumi-field>
     <lumi-field .form=${form} name="pais" type="select"
                 .options=${[{ value: 'cr', label: 'Costa Rica' }]}></lumi-field>`
```

Tipos: `text`, `email`, `password`, `number`, `date`, `select`, `textarea`,
`checkbox`. Muestra label, error y ayuda.

### `notify(mensaje, { tipo, duracion })`

```js
notify('Cliente guardado', { tipo: 'exito' });    // info | exito | error | aviso
dismiss(id);                                      // cerrar a mano
```

### `portal(contenido, destino)`

Para dibujar fuera del componente (toasts, tooltips, overlays):

```js
${portal(html`<div class="mi-toast">Guardado</div>`, 'body')}
```

---

## 10. Montaje en HTML existente

```html
<div data-lumi="clientes-tabla"
     data-lumi-module="/js/componentes/clientes-tabla.js"
     data-props='{"sucursal":"Alajuela"}'
     data-limite="50"></div>

<script type="module" src="/js/lumi/auto.js"></script>
```

| Utilidad | Para qué |
|---|---|
| `autoMount(root)` | monta todos los `[data-lumi]` (carga el módulo si hace falta) |
| `mount(tag, destino, props)` | monta uno y reemplaza el contenedor |
| `mountApp(tag, destino, props)` | igual, pero devuelve `{ element, dispose() }` |
| `propsFromElement(nodo)` | lee `data-props` + `data-*` tipados |

Props desde `data-*`: números, booleanos, `null` y JSON se interpretan solos;
`data-limite="50"` → `props.limite = 50`.

---

## 11. Componentes bajo demanda

```js
defineAsyncComponent('reportes-panel', () => import('./reportes.js'), {
  component: 'reportes-panel-real',
  loading: () => html`<p>Cargando…</p>`,
  error: (error) => html`<p class="error">${error.message}</p>`,
});
```

Mientras carga muestra el aviso; si falla, el error.

---

## 12. Depuración y pruebas

### `inspect()`

```js
inspect();   // tabla: componente, montados, renders, último ms
```

Sirve para ver qué está montado y cuántas veces renderiza cada componente.

### `renderTest` / `fireEvent` / `waitFor`

```js
const { element, cleanup } = await renderTest('mi-tabla', { filas: [] });
fireEvent.click(element.querySelector('button'));
fireEvent.input(element.querySelector('input'), 'ana');
await waitFor(() => element.textContent.includes('ana'));
cleanup();
```

`fireEvent` incluye `click`, `input`, `change`, `submit` y `key`.

---

## 13. Reglas y trampas

- `signal()` devuelve **dos** funciones: `const [valor, setValor]`.
- El setter trata las funciones como updater; para guardar una función usa
  `setValor.asValue(fn)`.
- Props por atributo llegan como **string**; para tipos usa `.prop=${}`.
- `children` es del DOM: usa `content` o `<slot>`.
- `effect` puede devolver limpieza; las dependencias son automáticas.
- El router en modo `hash` sobrevive recargar sin tocar el servidor; en `history`
  el servidor debe devolver la misma página.
- Llama `router.destroy()` al desmontar una sección con router.
- `autoBatch` está desactivado por defecto: usa `batch()` o actívalo.
- Las plantillas leen señales durante el render: no hagas trabajo pesado ahí,
  usa `setup()` o `effect`.

---

## 14. Dónde ver más

- Catálogo vivo: `http://localhost:82/js/lumi/demo/catalog.html`
- Comparaciones con React: [`EJEMPLOS.md`](./EJEMPLOS.md)
- Migrar secciones de la app: [`MIGRATION.md`](./MIGRATION.md)
- Rendimiento y demo: [`README.md`](./README.md)
