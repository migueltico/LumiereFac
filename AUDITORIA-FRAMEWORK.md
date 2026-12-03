# Auditoría de framework, SQL y rendimiento

Fecha: 2026-12-03. Alcance: versión original (`master`), capa de conexión, modelos,
controladores de facturación/inventario/clientes/reportes y dashboard.

## 1. Seguridad de consultas

### Corregido

Se agregaron helpers de consultas preparadas en `config/conexion.php`:

- `SQND_PARAMS($sql, $params)`
- `SQR_ONEROW_PARAMS($sql, $params)`

Se eliminaron interpolaciones directas de datos de usuario en:

- Login y usuarios: `usuariosModel::confirmUser`, `validatePassRequest`, `GetIdentificador`, `getUserById`, `confirmPassNow`.
- Clientes: `clientesModel::searchClient` (conteo y `CALL sp_searchClient`).
- Productos: `productModel::searchCodeProduct`, `searchCodeProductCtrlQ`,
  `searchCodeProductWithState`, `searchProduct`, `disableProduct`,
  `getProductColumnDataByID` (con lista blanca de columnas).
- Ofertas: `adminModel::getproduct`, `deleteOferta`, `getOfertasById`,
  `updateOfertaID` (marcadores dinámicos) y `aplicarDescuentoEnLote`.
- Reportes: `rxfacDia`, `rxfacDiaDetalle`, `rxfacDiaDetalleMetodoPago`,
  `rxFacturasXCliente`.
- Devoluciones: `setDevolucion` y `getFacturaForDevolution` (selects, inserts y
  actualización de stock con parámetros; ids/fechas validados).
- Cajas: historial por rango con `getCajasByRange`; `updateCajasTotal` preparado.

### Pendiente de priorizar

Todavía existen consultas construidas con interpolación en modelos heredados,
principalmente ids y valores internos. No todas son explotables desde la UI, pero
deben migrarse a parámetros por consistencia:

- Varias operaciones de `facturacionModel.php` sobre devoluciones, recibos y
  abonos que reciben ids/cantidades.
- Actualización de stock y traslados en `productModel.php` (los códigos de
  producto se interpolan en algunos UPDATE).
- Consultas de cajas/eventos internos y reportes que aún usan SQL armado.
- Las llamadas a procedimientos almacenados deben revisarse una por una para
  confirmar que también usan parámetros internamente.

Regla para el framework: **todo dato que venga de `$_GET`, `$_POST`, cabeceras o
URL debe llegar a SQL como parámetro preparado**, nunca concatenado; los ids se
convierten a entero y los nombres de columnas se validan contra lista blanca.

## 2. Exposición de información en producción

Se encontraron accesibles por HTTP:

- `/.env`
- `/env.ini`
- `/.git/config`
- `/config/config.php`
- `/composer.json`

Se corrigió en producción con dos capas:

1. Nginx bloquea dotfiles, `.git`, configuración, vendor, controladores, modelos,
   vistas, logs, sql, docker y archivos de despliegue.
2. `.htaccess` bloquea los mismos recursos si alguien entra directo por `IP:82`.
3. El puerto MySQL `3305` se publicó solo en `127.0.0.1`; el puerto público de la
   aplicación se mantiene en `82` porque los usuarios entran por IP.

Archivos versionados: `.htaccess`, `docker-compose.yml` y
`deploy/nginx-lumiere.conf`.

**Pendiente crítico:** las contraseñas de configuración han estado en archivos del
repositorio. Se recomienda rotarlas y mover los secretos a variables de entorno o
a un gestor de secretos; el bloqueo HTTP ya evita la lectura pública directa,
pero no borra el secreto del historial de Git.

## 3. Consultas pesadas e índices

Se agregaron índices (script `sql/2026-12-03_indices-rendimiento.sql`):

- `facturas(formatDate)` → dashboard y reportes por fecha.
- `facturas(idcaja)` → totales/cierres de caja.
- `facturas(idcliente)` → reportes por cliente.
- `cajas(estado, fecha_init)` → filtro del historial de cajas.

`detalle_factura(idfactura)` ya tenía índice por llave foránea.
Se comprobó con `EXPLAIN` que el filtro de cajas y el rango de fechas usan índice.

### Dashboard

Las dos consultas de `/estadisticas/*` se ejecutaban en cada visita. Ahora se
cachean en archivo durante **8 horas** (máximo 3 recargas completas al día), por
base de datos y semana. Clase: `config/cache.php`.

- Primera llamada local: ~180 ms.
- Segunda llamada con caché: ~47 ms.
- Los datos pueden tener hasta 8 h de antigüedad, aceptable para el dashboard.

### Otros puntos de rendimiento detectados

- `updateTotalFacturadoCajas()` recorre todas las cajas y hace varias consultas
  por cada una (N+1). Debe convertirse en una consulta agregada con `GROUP BY`
  `idcaja` si se ejecuta con frecuencia.
- `setFacHeader()` consulta stock por cada detalle de factura; se puede agrupar
  por producto o usar una transacción.
- Algunos modelos crean una conexión PDO nueva en cada método. Para el volumen
  actual es aceptable, pero una conexión por petición reduciría overhead.
- Los reportes usan procedimientos almacenados; conviene revisar su plan de
  ejecución y agregar índices según los filtros reales.
- La paginación de clientes/productos usa `LIKE '%texto%'`; los índices normales
  no pueden optimizar ese patrón. Para catálogos grandes conviene búsqueda por
  código exacto o índices de texto completo.

## 4. Cajas: filtros implementados

- Formulario de rango (`Desde` / `Hasta`).
- Atajos: Mes actual, Mes anterior, Últimos 30 días.
- Validación de fechas en frontend y backend (formato, orden y máximo 2 años).
- Filtro AJAX sin recargar la página.
- Resumen con cantidad de cajas y rango visible.
- Tabla parcial reutilizable y escape de HTML en nombres/comentarios.
- Backend con consulta preparada e índice de apoyo.

## 5. Caché visible y plugin de tablas

- El dashboard muestra en una barra discreta la edad del caché y el tiempo
  restante (`Caché: 7 min usados · quedan 7 h 52 min`).
- Botón **Refrescar caché**: invalida ambas entradas y vuelve a dibujar los
  gráficos sin recargar la página.
- `main.js` ahora tiene un plugin de tablas reutilizable:
  - ordenamiento por columna con `data-type`/`data-value`,
  - orden numérico/currency/fecha,
  - indica `aria-sort` y flecha visual,
  - ignora filas de estado vacío,
  - busca dentro de la tabla con `window.filtrarTablaPorTexto`,
  - teclado (Enter/Espacio) en encabezados.
- La tabla de cajas usa ese plugin y tiene búsqueda local además del filtro
  por rango/mes.
- El filtro de fechas es ahora un componente reutilizable
  (`public/assets/js/filtro-fecha.js`) con dos modos, `Por rango` y `Por mes`.
  Los atajos de período solo rellenan los campos; existe **un único botón
  “Aplicar filtro”**. Se puede reutilizar en otras secciones pasando
  `start`, `end` y callbacks `onApply`/`onReset`.
- Filtro por usuario: solo usuarios con `estado = 1`; lista con buscador y
  scroll, no un `<select>` gigante. El backend vuelve a validar que el usuario
  esté habilitado antes de filtrar.

## 6. Pruebas locales realizadas

- Login Admin: 200.
- Búsqueda de clientes con nombre real: devuelve filas.
- Búsqueda de productos/stock y consulta de producto por código: devuelve datos.
- Reporte diario: renderiza tabla.
- Cajas:
  - Filtro AJAX noviembre 2026: `X-Cajas-Count: 23`.
  - Rango inválido: HTTP 422 con mensaje.
  - Interfaz real en navegador: 23 filas, resumen actualizado, 0 errores JS.
- Dashboard: caché creada en `/tmp/lumiere-cache`; segunda llamada no golpea la
  base de datos. Barra de estado y botón de refresco probados en navegador:
  pasó de `7 min usados · quedan 7 h 52 min` a `0 min usados · quedan 8 h`.
- Cajas con usuario: selector muestra solo usuarios habilitados (8 en la base
  local), buscador interno, selección de usuario y 22 filas en el rango.
- Ordenamiento de la tabla de cajas probado (`sorted-asc`); búsqueda local
  probada. La página ya no se congela (se eliminó el MutationObserver que se
  retroalimentaba).
- Sin errores `Fatal`, `Uncaught`, `SQLSTATE` en el log del contenedor.

## 7. Recomendaciones inmediatas

1. Rotar credenciales de base de datos y sacarlas del repositorio.
2. Terminar de parametrizar las consultas de `facturacionModel` y `productModel`
   que aún interpolan ids/códigos.
3. Optimizar `updateTotalFacturadoCajas()` para evitar N+1.
4. Aplicar los índices a producción junto con el siguiente despliegue.
5. Añadir CSRF a formularios sensibles y validación de permisos en endpoints de
   escritura.
