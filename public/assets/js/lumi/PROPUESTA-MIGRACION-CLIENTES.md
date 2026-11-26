# Propuesta de migración · tabla de clientes

> **Actualización:** con las herramientas nuevas, el componente se simplifica usando
> `createQuery` + `<lumi-table>` + `<lumi-pagination>` (ver `GUIA.md`). La propuesta
> de la vista, el evento `clientes:actualizados` y el endpoint opcional siguen igual.

Cambios exactos para reemplazar la tabla de clientes actual por el componente
Lumi, sin tocar nada más. **No está aplicado**: queda listo para aprobar.

Archivos afectados: 3 (vista, controlador/ruta opcional, JS del componente) y
1 nuevo componente. El resto del sistema no se toca.

---

## 1. Vista actual

`views/elements/clientes/clientes.php` (22 líneas) contiene la cabecera con
buscador, el botón Refrescar y la tabla servida por PHP.

---

## 2. Vista propuesta

Reemplazar el archivo por:

```php
<div class="card mb-5 shadow">
    <div class="card-header d-flex align-items-center" style="gap: 12px">
        <h4 class="mb-0">Clientes</h4>
        <a href="#" class="btn btn-primary btn-sm" id="clientes_newProduct"
           data-toggle="modal" data-target="#clientes_addCliente"
           title="Agregar Nuevo Cliente"><?= $icons['plus-circle'] ?> Nuevo</a>
    </div>

    <div class="card-body">
        <div
            data-lumi="clientes-tabla"
            data-lumi-module="/js/componentes/clientes-tabla.js"
            data-props='{"sucursal":"<?= $_SESSION['db'] ?>"}'
        ></div>
    </div>

    <?php include_once(self::modal('modalAddCliente')) ?>
    <?php include_once(self::modal('modalEditCliente')) ?>
</div>

<script type="module" src="/js/lumi/auto.js"></script>
```

Qué cambia y por qué:

| Antes | Ahora |
|---|---|
| Buscador y botón Refrescar propios | Los pone el componente (búsqueda con retardo y recarga) |
| Tabla generada por `clientesTable.php` | Componente Lumi |
| Botón **Nuevo** y modales | Igual, sin cambios |

La tabla anterior (`clientesTable.php`) queda en el repo sin usar; se puede
borrar cuando la migración esté validada.

---

## 3. Componente

Copiar `public/assets/js/lumi/demo/components/clientes-tabla.js` a
`public/assets/js/componentes/clientes-tabla.js`.

Ya funciona con datos reales. Ajustes:

- añadir la columna **Dirección** si se usa el endpoint nuevo;
- escuchar el evento de la app para recargar tras crear/editar:

```js
// en setup(), junto a los demás onCleanup
const alActualizar = () => lista.reload();
window.addEventListener('clientes:actualizados', alActualizar);
onCleanup(() => window.removeEventListener('clientes:actualizados', alActualizar));
```

---

## 4. Puente para alta/edición (obligatorio)

`clientes.js` hoy llama a `refreshClients()` después de guardar. Con el
componente, esa función ya no actualiza nada. Agregar **una línea** en los dos
puntos de éxito (alta y edición), después de `refreshClients()`:

```js
window.dispatchEvent(new CustomEvent('clientes:actualizados'));
```

Es el único cambio en el JS existente y es inofensivo si el componente no está
montado.

---

## 5. Endpoint opcional para la columna Dirección

La tabla actual muestra dirección; el endpoint del modal no la devuelve.
Si se quiere paridad completa desde el día uno:

**`controllers/clientesController.php`** (método nuevo, no modifica los existentes):

```php
public function listaJson()
{
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $limit  = help::perPage($_GET['limit'] ?? 20);
    $search = $_GET['search'] ?? '';

    $data = cliente::getClientesPaginados($search, $page, $limit);
    header('Content-Type: application/json');
    echo json_encode([
        'items' => $data['data'],
        'total' => $data['cantidad'],
        'page'  => $page,
        'limit' => $limit,
    ]);
}
```

**`http/routes/rutas.php`**, dentro del grupo `clientes`:

```php
route::get('/lista.json', 'clientesController@listaJson');
```

`getClientesPaginados()` ya existe en `clientesModel` y devuelve `direccion`.

Con esto, el componente cambia el fetch a:

```js
const response = await fetch(`/clientes/lista.json?page=${p}&limit=${l}&search=${encodeURIComponent(s)}`, {
  credentials: 'same-origin',
});
const data = await response.json();
// data.items, data.total
```

---

## 6. Verificación después de aplicar

1. `node public/assets/js/lumi/tests/runner.mjs` → 107/107.
2. Entrar a **Clientes** con `Admin/admin`.
3. Comprobar: 5.710 registros, búsqueda, filas por página (20/50/100/500), paginación, y que **Nuevo** siga abriendo el modal.
4. Crear un cliente y verificar que la tabla se actualiza sola (evento del paso 4).
5. Consola sin errores y `logs/PHP_errors.log` sin novedades.
6. Captura de control:
   `node public/assets/js/lumi/tests/capture.mjs "http://localhost:82/..." salida.png`

---

## 7. Rollback

```powershell
git checkout -- views/elements/clientes/clientes.php public/assets/js/clientes.js
Remove-Item public/assets/js/componentes/clientes-tabla.js
```

El endpoint nuevo, si se agregó, queda sin uso (inofensivo).

---

## 8. Riesgos

| Riesgo | Mitigación |
|---|---|
| El modal **Nuevo** deja de refrescar la tabla | Evento `clientes:actualizados` (paso 4) |
| Permisos distintos por rol | El endpoint reutiliza el mismo middleware; el componente solo lee |
| Estilos distintos a la tabla anterior | Usa las mismas clases Bootstrap (`table`, `card`, `badge`) |
| Se pierde la dirección | Endpoint del paso 5 |
| Algo sale mal | Rollback en 3 líneas |
