# Plan de migración a Lumi (incremental)

Objetivo: reemplazar la interfaz actual por componentes Lumi **sin cambiar el
comportamiento** y, en paralelo, corregir los defectos de datos que ya existen.
Cada paso debe poder validarse en minutos y revertirse solo.

---

## 1. Diagnóstico del sistema actual

Inventario con Codegraph (`164 archivos`, `1.857 símbolos`):

| Capa | Tamaño | Situación |
|---|---|---|
| Vistas PHP | 105 archivos (436 KB) | 60 elementos, 30 modales, 7 bloques; 20 vistas con `<script>` inline |
| Controladores | 14 (374 símbolos) | `facturacionController` (39) e `inventarioController` (36) son los más grandes |
| Modelos | 11 | SQL armado a mano, sin transacciones en la mayoría |
| JS | 21 archivos | `facturacion.js` (48 símbolos) e `inventario.js` (28) concentran la interacción |
| Rutas | 1 archivo | ~90 rutas, casi todas **POST que devuelven HTML**, no JSON |
| Pruebas | 0 | No hay suite; solo verificación manual |

### Cómo navega hoy

- El menú tiene `data-linkto="/clientes/lista"`.
- `menu.js → loadPage()` hace `POST` a esa URL y mete el HTML en `.bodyContent`.
- La URL del navegador **no cambia**: refrescar siempre vuelve a `/` (login → dashboard).
- `GET /dashboard` renderiza la plantilla completa (`main.tpl.php`).

### Evidencia de defectos (copia local de producción)

| Comprobación | Resultado |
|---|---|
| Facturas con `total <= 0` | **1** (total = 0) |
| Facturas **sin detalle** (huérfanas) | **19** |
| Cabecera ≠ suma de detalles (> ₡1) | **479** |
| Posibles duplicados (cliente + fecha + total) | hasta **9** en un día (cliente 24, 2020) |
| Índice `UNIQUE` en `facturas.consecutivo` | **sí** (los números no se repiten) |
| Motor | InnoDB |

Lectura: los "duplicados" **no** son números de factura repetidos; son ventas
registradas dos veces (doble envío / reintento) con consecutivos distintos. Las
huérfanas y la cabecera inconsistente vienen de que el alta de factura **no es una
transacción** y el rollback tiene un error de sintaxis (`DELETE * FROM facturas`).

---

## 2. Principios (para no perder el control)

1. **Un cambio, un objetivo.** Nunca mezclar "migrar la vista" con "arreglar la
   lógica" en el mismo paso: si algo falla no sabrías cuál fue.
2. **Paridad primero.** La sección migrada debe verse y comportarse igual: mismos
   datos, mismos filtros, misma paginación, mismas acciones.
3. **Dos carriles en paralelo:**
   - **Carril UI** (Lumi): navegación y secciones, sin tocar lógica.
   - **Carril datos** (PHP/SQL): solo correcciones de integridad, con prueba de
     reproducción y verificación en base.
4. **Fallback inmediato.** Cada sección migrada se activa con un interruptor
   (`?lumi=1` o variable de sesión) y la versión vieja queda intacta hasta validar.
   Rollback = quitar el interruptor.
5. **Aditivo, no destructivo.** Endpoints JSON nuevos junto a los actuales; no se
   modifican ni eliminan rutas existentes durante la migración.
6. **La base de datos es la red de seguridad.** Restricciones (`UNIQUE`, `CHECK`,
   claves foráneas) atrapan errores que el PHP no valida.

---

## 3. Decisión sobre las rutas

Hoy no hay URL por sección. Para que **refrescar mantenga la sección**:

| Opción | Costo | Riesgo | Cuándo |
|---|---|---|---|
| **Hash con Lumi** (`#/clientes`) | bajo | nulo: no toca el servidor | **ahora** |
| History API (`/clientes`) | medio | choque con rutas GET existentes y con el router PHP | después, cuando todas las secciones sean Lumi |

Diseño del paso 1 (navegación):

- El shell PHP sigue igual (header, menú, topbar).
- Lumi toma `.bodyContent` con un router **hash**.
- El menú pasa de `loadPage` a enlaces `#/clientes/lista`.
- Las secciones que aún no están migradas usan un componente puente
  `<lumi-vista-legacy endpoint="/clientes/lista">` que hace exactamente lo de
  `loadPage` (POST + inyección con jQuery, para que corran los `<script>` inline).
- Si no hay hash, el router lee `localStorage['lumi:ultima-ruta']` y la restaura
  (útil después del login, que redirige al servidor).
- `GET /dashboard` y las rutas POST actuales **no se tocan**.

Mapa inicial de rutas:

| Hash | Endpoint actual |
|---|---|
| `#/dashboard` | `/dashboard/general` (POST) |
| `#/clientes` | `/clientes/lista` |
| `#/inventario/productos` | `/inventario/listarproductos` |
| `#/inventario/stock` | `/inventario/addstock` |
| `#/facturacion/facturar` | `/facturacion/facturar` |
| `#/facturacion/cajas` | `/facturacion/cajas` |
| `#/facturacion/historial` | `/facturacion/historial/diario` |
| `#/usuarios` | `/usuarios` |
| `#/roles` | `/roles` |
| `#/reportes` | `/reportes` |
| `#/historial` | `/historial/logs` |
| `#/admin/...` | `/admin/...` |

---

## 4. Orden de migración de secciones

De menor a mayor riesgo. Cada fila es un paso que se valida solo.

| # | Sección | Endpoints | Riesgo | Por qué en este orden |
|---|---|---|---|---|
| 1 | **Navegación** (shell + rutas) | ninguno nuevo | bajo | Resuelve el refresh sin tocar lógica |
| 2 | **Clientes** (lista) | `/clientes/lista`, `/clientes/search/searchclient` | bajo | Solo lectura; ya hay componente de referencia con datos reales |
| 3 | **Productos** (lista) | `/inventario/listarproductos`, `/inventario/search` | bajo | Solo lectura, tabla grande |
| 4 | **Dashboard** | `/dashboard/general` | bajo | Varios widgets pequeños |
| 5 | **Usuarios y Roles** | `/usuarios`, `/roles` | medio | Formularios y permisos |
| 6 | **Admin catálogos** | `/admin/*` | medio | Muchas tablas y modales repetidos |
| 7 | **Inventario escritura** | `/inventario/addproduct`, `/updateProduct`… | alto | Afecta stock y precios |
| 8 | **Facturación** | `/facturacion/*` | **máximo** | Dinero; requiere primero el carril de datos |
| 9 | **Reportes** | `/reportes/*` | alto | PDF/Excel; se quedan como están al final |

Clientes se migra en dos sub-pasos:

- **2a.** Lista (lectura) con `<lumi-table>` + `<lumi-pagination>` + búsqueda.
- **2b.** Modales de alta/edición: se conservan los actuales; solo cuando 2a esté
  estable se reemplazan por `<lumi-modal>` + `createForm`.

---

## 5. Protocolo de verificación por sección

Antes de cada paso:

1. **Respaldo** de la base (local ya se hace; producción con aprobación).
2. **Captura base** de la sección: `node tests/capture.mjs <url> antes.png` con login.
3. **Números base**: filas totales, páginas, filtros, y (si aplica) filas de la BD
   que deben cambiar.

Después del cambio:

4. **Captura nueva** y comparación lado a lado.
5. **Mismos números**: 5.710 clientes, 20 por página, misma búsqueda → mismos resultados.
6. **Consola limpia** (`error: null` en el reportero de capturas).
7. **Acciones**: abrir modal, paginar, filtrar, cerrar; comprobar que no hay
   doble petición ni error 500.
8. **Base**: para secciones de escritura, contar filas antes/después y comprobar
   que no quedan huérfanas.
9. **Rollback probado**: quitar el interruptor y comprobar que vuelve lo anterior.

Checklist para ti (lo que solo tú puedes validar): que los datos mostrados sean los
que esperas, que los permisos por rol se respeten y que el flujo de trabajo siga
siendo el mismo.

---

## 6. Carril de datos: facturación

No se migra la pantalla de facturación hasta que el alta sea confiable. Correcciones
propuestas, en orden, cada una verificable:

### 6.1 Transacción real y consecutivo atómico

El alta actual hace `SELECT fac` + `fac+1` + `INSERT` + `UPDATE consecutivos` sin
transacción, y actualiza el consecutivo dos veces. Con dos cajas a la vez o un
error a mitad, quedan huérfanas.

- `START TRANSACTION` alrededor de cabecera + detalles + stock + consecutivo.
- `SELECT fac FROM consecutivos WHERE idconsecutivos = 1 FOR UPDATE` (bloquea la fila).
- `COMMIT` solo si todo salió bien; si no, `ROLLBACK`.

### 6.2 Idempotencia (los "duplicados")

El clic doble o el reintento crean dos facturas válidas con consecutivos distintos.

- El cliente genera un `uuid` por intento de venta.
- Columna `uuid CHAR(36)` **UNIQUE** en `facturas`.
- Si el insert choca por `uuid`, se devuelve la factura ya creada en vez de
  duplicarla.
- Deshabilitar el botón de facturar de forma definitiva hasta recibir respuesta.

### 6.3 Validaciones de servidor (antes de insertar)

- Lista de ítems vacía → rechazar.
- `cantidad <= 0`, `precio < 0`, `total < 0` → rechazar.
- `total` de cabecera debe ser `> 0` y coincidir con la suma de detalles.
- Los montos de pago deben sumar el total.
- Devolver `{ error: 'mensaje' }` con HTTP 422, no `echo '<pre>'` con datos internos.

### 6.4 Rollback roto

`DELETE * FROM facturas` no es SQL válido. Con transacción deja de hacer falta; si
se mantiene, debe ser `DELETE FROM facturas WHERE consecutivo = ?`.

### 6.5 Stock atómico

Hoy se hace `SELECT stock` y luego `UPDATE stock = stock - cantidad`; dos ventas
simultáneas pueden dejar stock negativo.

- `UPDATE producto SET stock = stock - :cantidad WHERE idproducto = :id AND stock >= :cantidad`
- Verificar filas afectadas; si 0, rollback con "stock insuficiente".

### 6.6 Restricciones en la base (red de seguridad)

- `UNIQUE (uuid)` en `facturas`.
- `CHECK (total >= 0)` y `CHECK (cantidad > 0)` donde aplique (MySQL 8.4 lo soporta).
- No tocar datos existentes sin aprobación; los 19 huérfanos se reportan y se
  limpian en un paso aparte con respaldo.

### 6.7 Clasificar los 479 desajustes

Antes de "arreglar" nada: consulta de diagnóstico que separa descuento, IVA y
redondeo. Algunos pueden ser legítimos; hay que decidir el criterio con el negocio.

---

## 7. Primeros pasos concretos (esta semana)

1. **Respaldo + captura base** de todas las secciones (script con la sesión).
2. **Carril datos, paso 1:** transacción + consecutivo atómico + rollback corregido
   (sin tocar la UI). Se prueba creando facturas en la copia local y verificando
   que no queden huérfanas.
3. **Carril datos, paso 2:** validaciones + `uuid` de idempotencia.
4. **Carril UI, paso 1:** navegación hash con Lumi y puente legacy. Aquí ya
   refrescar mantiene la sección.
5. **Carril UI, paso 2:** lista de clientes con Lumi (endpoint actual, sin cambios
   de lógica) y comparación con la versión anterior.

Después: productos, dashboard, usuarios, admin, inventario, facturación, reportes.

---

## 8. Riesgos

| Riesgo | Mitigación |
|---|---|
| Cambio de comportamiento no detectado | Paridad + capturas + checklist |
| Doble carrito de scripts (jQuery + Lumi) | El puente legacy usa jQuery como hoy; Lumi no toca los handlers actuales hasta migrar la sección |
| Sesión/permisos | Los componentes llaman a los mismos endpoints con la misma sesión; nada nuevo que autorizar |
| Base de producción | Los cambios de esquema (uuid, checks) se prueban en local y se aplican con respaldo y ventana de mantenimiento |
| El usuario valida a ciegas | Cada paso entrega captura antes/después y números concretos |

---

## 9. Qué NO se hace en esta fase

- Reescribir el framework PHP.
- Cambiar los endpoints existentes.
- Tocar la lógica de facturación en el mismo paso que su pantalla.
- Migrar reportes/PDF hasta el final.
- Cambiar la base de datos sin aprobación explícita.
