# Guía de migración a Lumi

Cómo reemplazar una sección de la aplicación actual por un componente de Lumi
**sin reescribir la vista completa** y sin romper lo que ya funciona.

> Regla de oro: una sección a la vez, con el resto de la página intacto. Si algo
> sale mal, se quita el marcador y vuelve el HTML anterior.

---

## Paso 0 · Qué se necesita

En la vista (PHP) se agrega un solo script al final:

```html
<script type="module">
  import '/js/lumi/auto.js';   // monta los [data-lumi] al cargar
</script>
```

El componente se escribe en un archivo aparte, por ejemplo
`public/assets/js/componentes/clientes-tabla.js`, y se registra al importarse.

Lumi convive con lo que ya usa la app: jQuery, Bootstrap JS, SweetAlert y el CSS
actual siguen funcionando en la misma página. Está verificado en
`demo/compat.html` (10 comprobaciones: modal de Bootstrap abierto desde un
componente, formulario validado, tablas, `$` intacto).

### Prueba dentro de la app real (sin editar archivos)

`tests/inject-clientes.js` monta un componente en el dashboard real **en tiempo
de ejecución**, sin tocar la vista. Se reproduce con:

```powershell
$env:LUMI_LOGIN = "Admin:admin"
$env:LUMI_INJECT_FILE = "...\public\assets\js\lumi\tests\inject-clientes.js"
node public/assets/js/lumi/tests/capture.mjs "http://localhost:82/dashboard" "captura.png" 2500
```

Sirve como ensayo general: el componente queda dentro del layout, con el menú
lateral, el CSS y la sesión reales.

---

## Paso 1 · Elegir la sección

Empieza por una sección **de solo lectura** y acotada. La tabla de clientes es
buen candidato: lista, búsqueda y paginación, sin efectos secundarios.

Antes de tocar nada, anota su comportamiento actual: cuántas filas muestra,
cómo pagina, qué botones tiene, qué permisos exige.

---

## Paso 2 · Marcador en la vista

```html
<!-- views/elements/clientes/clientesTable.php (ejemplo) -->
<h4>Clientes</h4>

<div
  data-lumi="clientes-tabla"
  data-lumi-module="/js/componentes/clientes-tabla.js"
  data-props='{"sucursal":"<?= $_SESSION['db'] ?>","puedeEditar":<?= $puedeEditar ? 'true' : 'false' ?>}'
></div>
```

- `data-props` lleva lo que hoy imprime PHP (sucursal, permisos, totales).
- Lo que no sea serializable se resuelve con un endpoint.

---

## Paso 3 · Componente

Hay un componente **ya funcionando como referencia**:
`public/assets/js/lumi/demo/components/clientes-tabla.js`
(se ve en `http://localhost:82/js/lumi/demo/clientes-preview.html`).

Con las herramientas actuales se puede escribir aún más corto usando
`createQuery` (recarga sola al cambiar página/búsqueda), `<lumi-table>`
(columnas declarativas) y `<lumi-pagination>` (páginas + filas por página).
Ver [`GUIA.md`](./GUIA.md) y el catálogo vivo en `demo/catalog.html`.

Consume el endpoint real `POST /clientes/search/searchclient` y ya resuelve
búsqueda, filas por página y paginación con datos reales. Se puede copiar tal
cual y ajustar columnas.

```js
import { html, defineComponent, resource, effect, signal, repeat, when, pageWindow } from '/js/lumi/index.js';

defineComponent('clientes-tabla', {
  props: { sucursal: 'Alajuela', puedeEditar: false },

  setup({ onCleanup }) {
    const [page, setPage] = signal(1);
    const [search, setSearch] = signal('');
    const [limit, setLimit] = signal(20);

    const lista = resource(async ({ page, search, limit }) => {
      const body = new URLSearchParams({ toSearch: search, initLimit: String(page), limit: String(limit) });
      const response = await fetch('/clientes/search/searchclient', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body,
        credentials: 'same-origin',
      });
      const data = await response.json();
      if (!response.ok || data.error) throw new Error(data.msg || 'No se pudo cargar');
      return data;
    }, { immediate: false });

    const stop = effect(() => lista.load({ page: page(), search: search(), limit: limit() }));
    onCleanup(stop);

    return { page, setPage, search, limit, lista };
  },

  template() { /* tabla + paginación con pageWindow */ },
});
```

---

## Paso 4 · Datos

La app actual devuelve **HTML** en la mayoría de sus endpoints
(`/clientes/refreshClients`), pero ya existe uno **JSON** que sirve para la
primera migración: `POST /clientes/search/searchclient` con
`toSearch`, `initLimit` y `limit` (20/50/100/500).

Lo que falta para paridad total con la tabla actual es la **dirección** (el
endpoint del modal no la devuelve). Para eso conviene un endpoint JSON **nuevo y
aditivo**:

```php
// controllers/clientesController.php (se agrega, no se toca lo existente)
public function listaJson()
{
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $limit  = help::perPage($_GET['limit'] ?? 20);
    $search = $_GET['search'] ?? '';
    $data   = cliente::getClientesPaginados($search, $page, $limit);
    header('Content-Type: application/json');
    echo json_encode([
        'items' => $data['data'],
        'total' => $data['cantidad'],
        'page'  => $page,
        'limit' => $limit,
    ]);
}
```

Mientras ese endpoint no exista, el componente de referencia funciona igual con
el endpoint del modal (sin la columna dirección).

---

## Paso 5 · Estilos

- Usa `shadow: false` (por defecto): Bootstrap y el CSS actual siguen aplicando.
- Para estilos propios, `styles` con `&`:

```js
defineComponent('clientes-tabla', {
  styles: '& .cliente-nombre { font-weight: 600 }',
  // …
});
```

- No dupliques el CSS de la app: reutiliza clases existentes (`card`, `table`,
  `btn`).

---

## Paso 6 · Permisos y sesión

- Todo lo que PHP ya conoce (sucursal, rol, permisos) va en `data-props`.
- Nunca confíes solo en eso para acciones sensibles: el backend debe seguir
  validando permisos, igual que hoy.
- Los endpoints nuevos deben usar el mismo middleware de sesión que los actuales.

---

## Paso 7 · Verificación

1. **Pruebas del componente** con el runner del framework:
   ```powershell
   node public/assets/js/lumi/tests/runner.mjs
   ```
2. **Captura real** de la sección:
   ```powershell
   node public/assets/js/lumi/tests/capture.mjs "http://localhost:82/..." "captura.png"
   ```
   El runner reporta `error: null` si no hubo excepciones.
3. **Comparar** con la sección anterior: filas, paginación, búsqueda, permisos.
4. **Revisar consola**: sin errores ni avisos de Lumi.

---

## Checklist de aceptación

- [ ] La sección se ve igual (o mejor) que antes.
- [ ] Paginación y búsqueda responden igual.
- [ ] Los permisos siguen funcionando (probar con un rol limitado).
- [ ] Sin errores en consola ni en `logs/PHP_errors.log`.
- [ ] El resto de la página no cambió.
- [ ] Se puede revertir borrando el marcador y el `<script>`.

---

## Riesgos y cómo evitarlos

| Riesgo | Mitigación |
|---|---|
| El componente rompe la página | Error boundary propio: muestra un aviso y no tumba el resto |
| Estilos que se filtran | `shadow: false` + estilos con `&` acotados al tag |
| Datos sensibles en `data-props` | Solo lo que ya imprime la vista; permisos se validan en backend |
| Endpoint nuevo con otra seguridad | Copiar el middleware de los endpoints existentes |
| Dos fuentes de verdad (PHP y componente) | Migrar la sección completa, no a medias |

---

## Orden sugerido

1. Tabla de clientes (lectura).
2. Tabla de productos / inventario (lectura + filtros).
3. Formularios de alta/edición (escritura, con validación).
4. Dashboard (varios componentes pequeños).
5. Navegación por rutas dentro de un módulo (router de Lumi).
