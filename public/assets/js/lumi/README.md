# Lumi · framework de web components

Pequeño framework para construir interfaces con **web components nativos**, reactividad
fina y rutas, sin compilación, sin dependencias y sin árbol virtual.
Los componentes se escriben en archivos .lumi (markup + <script> + <style>, estilo Svelte) y se compilan con 
pm run lumi:build (sin dependencias); el JS compilado se versiona y se sirve estático.

El núcleo pesa ~82 KB sin minificar (19 módulos: reactividad, plantillas, componentes,
router, store, persistencia, contexto, consultas, formularios, montaje, devtools y
utilidades de prueba). Los componentes de interfaz (`ui/`) suman ~19 KB aparte.

> Estado: **0.1 (experimental)**. Vive dentro de `public/assets/js/lumi/` como una
> librería aislada. La aplicación actual todavía no lo usa: la migración será
> sección por sección, cuando se apruebe.

---

## Por qué otro framework

React resolvió bien la composición, pero arrastra cosas que aquí estorban:

| React | Lumi |
|---|---|
| Árbol virtual y reconciliación | Actualización fina: cada binding toca su nodo |
| Hooks con reglas (orden, dependencias, `useMemo`, `useCallback`) | Señales: se lee y se escribe, sin reglas |
| Build obligatorio (JSX + bundler) | Template literals nativos, cero build |
| Estado y renders acoplados al componente | Store y señales se pueden usar en cualquier lado |
| Ecosistema de dependencias | Un solo archivo por módulo, sin dependencias |

La idea es imitar lo bueno de React (componentes, props, composición, reactividad)
quitando lo que lo hace pesado o frágil.

---

## Uso

El framework se sirve en `/js/lumi/` (el `.htaccess` ya mapea `/js` a `public/assets/js`).
No hay instalación ni build:

```html
<script type="module">
  import { html, defineComponent, signal } from '/js/lumi/index.js';

  defineComponent('mi-contador', {
    css: '& button { font-weight: 600 }',
    script() {
      const [total, setTotal] = signal(0);
      return { total, setTotal };
    },
    html({ total, setTotal }) {
      return html`
        <button @click=${() => setTotal(total() + 1)}>
          Pulsado ${total()} veces
        </button>`;
    },
  });
</script>

<mi-contador></mi-contador>
```

Las tres secciones son `css`, `script` y `html` (el script devuelve los bindings que
recibe el html). Los nombres anteriores `styles`, `setup` y `template` siguen
funcionando.

---

## Montaje en HTML existente

La forma de migrar sin reescribir la vista: se dejan marcadores y el framework
monta los componentes encima.

```html
<!-- la vista PHP solo agrega esto -->
<div
  data-lumi="clientes-tabla"
  data-lumi-module="/js/componentes/clientes-tabla.js"
  data-props='{"sucursal":"Alajuela"}'
  data-limite="50"
></div>
```

```js
import { autoMount } from '/js/lumi/index.js';
autoMount();
```

- `data-lumi`: etiqueta del componente.
- `data-lumi-module` (opcional): módulo que lo registra; se importa bajo demanda
  (la ruta se resuelve contra la página).
- `data-props`: JSON con las props.
- Cualquier otro `data-*` se convierte a prop en camelCase (`data-solo-lectura` →
  `soloLectura`) e interpreta números, booleanos, `null` y JSON.
- Sin `data-lumi-module`, el componente debe estar definido antes de llamar a
  `autoMount()`.

También existe `auto.js`, que monta solo al cargar la página:

```html
<script type="module" src="/js/lumi/auto.js"></script>
```

Ejemplo completo: `demo/embed.html`.

---

## Reactividad

```js
import { signal, computed, effect, batch, reactive, untracked } from '/js/lumi/index.js';

// señal: [leer, escribir]
const [nombre, setNombre] = signal('Ana');
nombre();            // 'Ana' (y queda registrada como dependencia)
setNombre('Luis');   // notifica a quien la lea

// derivada
const saludo = computed(() => `Hola ${nombre()}`);

// efecto: se ejecuta y se repite cuando cambian sus dependencias
const stop = effect(() => console.log(saludo()));
stop(); // cancelar

// varias escrituras, un solo render
batch(() => {
  setNombre('Ana');
  setOtraCosa(1);
});

// objeto reactivo: cada propiedad es una señal
const estado = reactive({ filtro: '', pagina: 1 });
estado.filtro = 'jean'; // notifica

// lectura sin registrar dependencia
untracked(() => nombre());
```

Si un efecto falla, no rompe a quien escribió la señal: el error se reporta y
el resto sigue. Puedes capturarlo con `setErrorHandler(fn)`.

Si un efecto entra en bucle (escribe una señal que también lee), se corta a las
1000 ejecuciones seguidas y se reporta el error, en vez de congelar la pestaña.

---

## Plantillas

```js
import { html } from '/js/lumi/index.js';

html`
  <div class=${classMap({ activo: abierto })} data-id=${id}>
    ${titulo}
    <input .value=${texto} @input=${(e) => (texto = e.target.value)} />
    <button ?disabled=${!abierto}>Guardar</button>
    ${when(abierto, () => html`<p>Abierto</p>`, () => html`<p>Cerrado</p>`)}
    <ul>
      ${repeat(items, (item) => item.id, (item) => html`<li>${item.nombre}</li>`)}
    </ul>
  </div>`;
```

| Sintaxis | Significado |
|---|---|
| `${valor}` | Texto, nodo, plantilla, lista o directiva |
| `attr=${valor}` | Atributo (también compuesto: `class="btn ${tipo}"`) |
| `.prop=${valor}` | Propiedad del DOM (`value`, `checked`, `innerHTML`, …) |
| `?attr=${bool}` | Atributo booleano (`disabled`, `selected`, …) |
| `@evento=${fn}` | `addEventListener` (se cambia solo si la función cambia) |
| `ref=${fn}` | Recibe el elemento cuando se monta |

`ref` puede devolver una función de limpieza; se ejecuta al desmontar el
componente o al reemplazar el nodo:

```js
html`<canvas ref=${(el) => {
  const ctx = el.getContext('2d');
  return () => ctx.release?.();
}}></canvas>`
```

Notas:

- Las plantillas se montan una vez y **se actualizan en el lugar**: los nodos que no
  cambian se conservan, con lo que el foco y la selección de texto sobreviven.
- `repeat` usa claves estables: reordena, inserta y elimina sin recrear el DOM.
- Dentro de tablas los marcadores se insertan como comentarios, así el parser no los
  mueve de sitio.

---

## Componentes

Estructura recomendada: tres secciones — `css`, `script` y `html`. El script corre
una vez y devuelve los bindings; el html los recibe como argumento.

```js
defineComponent('mi-tarjeta', {
  css: '& h3 { margin: 0 }',

  props: { titulo: 'Sin título', limite: { type: Number, default: 10 } },

  script({ onCleanup }) {
    const form = createForm({ nombre: '' }, { nombre: { required: true } });
    const [veces, setVeces] = signal(0);
    onCleanup(() => {});
    return { form, veces, setVeces };
  },

  html({ veces, setVeces }) {
    return html`
      <h3>${this.props.titulo} (${veces()})</h3>
      <button @click=${() => setVeces(veces() + 1)}>Sumar</button>`;
  },

  methods: {
    saludar() { return `Hola ${this.props.titulo}`; },
  },
});
```

- Alias anteriores que siguen funcionando: `styles` = `css`, `setup` = `script`,
  `template` = `html` (el `template` antiguo no recibe bindings).
- `props`: se leen de atributos (`titulo`, `limite`) y también se pueden asignar como
  propiedad (`elemento.titulo = 'Hola'`). Soportan `type` y `default`.
- `script(ctx)`: lógica que corre una vez (`createForm`, `resource`, señales…).
  `ctx.onCleanup` libera efectos y timers al desmontar.
- `html(bindings)`: plantilla reactiva; recibe lo que devolvió `script()`.
- `state`: atajo para estado simple sin script (`this.state.x`).
- `emit(nombre, detalle)`: lanza un `CustomEvent` que burbujea.
- `$(selector)` y `$$(selector)`: búsquedas dentro del componente.
- El render se vuelve a evaluar solo cuando cambia alguna señal que la plantilla leyó.

### Estilos y errores

- `styles` funciona con y sin Shadow DOM. Sin shadow, `&` se sustituye por la etiqueta
  y se inyecta una sola vez: `styles: '& .card { padding: 16px }'` genera
  `mi-tarjeta .card { … }`, sin fugas al resto de la página.
- Si una plantilla lanza una excepción, el componente muestra un aviso en su lugar,
  emite `lumi-error` y **no rompe el resto de la página**. Puedes reemplazar el aviso
  con `errorTemplate(error)`.
- Composición sin shadow: pasa contenido como propiedad
  (`<mi-tarjeta .content=${html`…`}>`). El nombre `children` está reservado por el DOM.

---

## Directivas

| Función | Uso |
|---|---|
| `when(cond, a, b)` | Renderiza una de dos plantillas |
| `repeat(items, clave, plantilla)` | Lista con clave estable |
| `pageWindow(actual, total)` | Números de página con elipsis: `[1, '…', 8, 9, 10, '…', 102]` |
| `classMap({...})` | Objeto a clases |
| `styleMap({...})` | Objeto a estilos inline |
| `onInput(objeto, 'campo')` | Handler para `@input` que escribe en el estado |
| `onChange(objeto, 'campo', fn)` | Handler para `<select>` / checkbox |
| `unsafeHTML(html)` | Inserta HTML de confianza (usar con cuidado) |

---

## Router

```js
import { createRouter, createRouterView } from '/js/lumi/index.js';

const router = createRouter({
  mode: 'hash', // 'hash' (por defecto) | 'history'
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

- **hash** (`#/productos/12`): recargar la página conserva la ruta sin tocar el servidor.
- **history** (`/productos/12`): URLs limpias; el servidor debe devolver la misma página
  para esas rutas (fallback del servidor).
- `router.current()` devuelve `{ route, params, query, path }` y es una señal: la vista
  se actualiza sola.
- `router.navigate(path)`, `router.back()`, `router.resolve(path)`, `router.href(path)`.
- `router.destroy()` quita los listeners (útil al desmontar una sección).
- Los parámetros llegan al componente como `this.props.params` y la query como
  `this.props.query`.

---

## Store

```js
import { createStore } from '/js/lumi/index.js';

const tienda = createStore({ productos: [], filtro: '' });

tienda.state.productos = [...tienda.state.productos, nuevo]; // notifica
tienda.subscribe((values) => console.log(values));
tienda.reset();
```

Cualquier componente que lea `tienda.state.x` se actualiza solo. Para listas, reemplaza
el arreglo (`state.productos = [...]`) en vez de mutarlo con `push`.

---

## Datos asíncronos

```js
import { resource, jsonFetch, postForm } from '/js/lumi/index.js';

const productos = resource(() => jsonFetch('/productos/lista'));

productos.loading();   // señal
productos.error();     // señal (Error o null)
productos.data();      // señal
productos.reload();    // recarga
```

- Descarta respuestas viejas si se dispara otra carga mientras la anterior está en vuelo.
- `jsonFetch` valida `response.ok`; `postForm` envía un objeto o `FormData`.
- `nextTick(ms)` para esperas en pruebas o animaciones.

---

## Formularios

```js
const form = createForm(
  { nombre: '', email: '' },
  {
    nombre: { required: true, min: 3 },
    email: { required: true, email: true },
    repetir: { match: 'email' },
  }
);
```

```html
<input .value=${form.values.nombre}
       @input=${form.input('nombre')}
       @blur=${form.blur('nombre')} />
${when(form.errors.nombre, () => html`<small>${form.errors.nombre}</small>`)}
<button ?disabled=${form.submitting()}>Guardar</button>
```

- Reglas: `required`, `min`, `max`, `email`, `pattern`, `match`, o una función
  `(valor, valores) => mensaje`.
- `form.valid()` es derivado; `validate()` marca todo como tocado; `handleSubmit(fn)`
  valida y ejecuta `fn(values)` solo si es válido.
- `reset()`, `set(nombre, valor)`, `errors`, `touched`, `submitting`, `submitted`.

---

## Rendimiento

`demo/bench.html` compara con 500 filas (mediana de 7 corridas, tras calentar):

| Operación | Lumi | `innerHTML` |
|---|---|---|
| Montar 500 filas | ~6–8 ms | ~3,5 ms |
| Actualizar una fila | ~2,9 ms | ~4,5 ms |
| Reordenar 500 filas | ~3,0 ms | ~4,8 ms |

Montar es más lento que una sola asignación de `innerHTML` (el navegador parsea en
C++), pero actualizar y reordenar es más rápido porque solo se tocan los nodos que
cambian. En una aplicación que recibe datos del servidor, el costo que se paga en
el día a día es el de actualización, no el de montaje.

---

## Demo y pruebas

- Demo: `http://localhost:82/js/lumi/demo/index.html`
  - `#/` inicio, `#/productos`, `#/productos/3`, `#/nuevo`, `#/contacto`, `#/acerca`, 404.
  - `#/contacto` muestra formulario validado + `resource` asíncrono + componente con
    estilos acotados y composición por `content`.
- Montaje en vista existente: `http://localhost:82/js/lumi/demo/embed.html`
- **Compatibilidad con la app** (jQuery + Bootstrap JS + SweetAlert + CSS actual):
  `http://localhost:82/js/lumi/demo/compat.html` — 10 verificaciones en vivo.
- **Componente de referencia (datos reales)**: `http://localhost:82/js/lumi/demo/clientes-preview.html`
  — tabla de clientes consumiendo `POST /clientes/search/searchclient`, con búsqueda,
  filas por página y paginación. Es la base para migrar la sección.
- Rendimiento: `http://localhost:82/js/lumi/demo/bench.html`
- **Catálogo vivo de componentes**: `http://localhost:82/js/lumi/demo/catalog.html`
- **Guía completa de herramientas**: [`GUIA.md`](./GUIA.md)
- Guía de migración: [`MIGRATION.md`](./MIGRATION.md)
- **Ejemplos de uso y equivalencias con React**: [`EJEMPLOS.md`](./EJEMPLOS.md)
- Propuesta concreta de la primera sección (clientes): [`PROPUESTA-MIGRACION-CLIENTES.md`](./PROPUESTA-MIGRACION-CLIENTES.md)
- Pruebas (168): `node public/assets/js/lumi/tests/runner.mjs`
- Captura de pantalla: `node public/assets/js/lumi/tests/capture.mjs <url> <salida.png>`

El runner abre Edge headless por DevTools Protocol; no requiere dependencias.

---

## Límites conocidos

- No hay SSR ni hidratación (la app es PHP; los componentes se montan en el cliente).
- Sin compilador: las plantillas son template literals, no JSX.
- Un valor dentro de una etiqueta se considera atributo; evitar `<` suelto en texto
  junto a una interpolación.
- La carga bajo demanda de componentes usa `defineAsyncComponent` o `data-lumi-module`.
- `history` requiere fallback del servidor.

## Próxima fase (migración)

El framework ya permite migrar sin tocar la vista completa:

1. La vista PHP deja un `<div data-lumi="…" data-props="…">` donde va el componente.
2. El componente se escribe con `defineComponent` y se registra (o se carga con
   `data-lumi-module`).
3. `autoMount()` monta todo lo marcado en esa página.
4. Reutilizar el CSS actual: `shadow: false` deja pasar los estilos de la página.
5. Empezar por una sección aislada (por ejemplo, la tabla de clientes) y comparar
   comportamiento y rendimiento antes de seguir.
6. Mantener las rutas actuales de PHP; el router de Lumi se usa dentro de una
   sección o cuando se migre a una SPA por módulos.

