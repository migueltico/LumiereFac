# Plan de retiro del legacy (NO ejecutar sin aprobación)

El SPA ya cubre los flujos de todas las secciones. El legacy (`/dashboard`) sigue
disponible como referencia y respaldo. **No se retira nada hasta que el usuario
apruebe sección por sección.** Producción no se toca y no hay push.

## 1. Dependencias que el SPA usa HOY y NO se pueden borrar

### Assets y frontend
- `public/assets/css/**` completo, incluido `main.min.css` y sus imports:
  el shell del SPA (`views/app/index.php`) carga `/css/main.min.css`, y las
  pantallas usan clases Bootstrap (`.btn`, `.card`, `.input-group`, `.table`,
  `.custom-select`, modales, etc.). **El CSS legacy es parte del SPA actual**;
  un refactor de estilos sería una fase posterior, no parte del retiro.
- `public/assets/js/app/**` (shell y componentes compilados).
- `public/assets/js/lumi/**` (framework Lumi, incluido `boot.js` por si queda
  alguna vista montada).
- `frontend/componentes/**` y `tools/lumi/**`.
- `public/assets/img`, `public/img/favicon.ico`, íconos.

### Backend PHP (API/sesión)
- `controllers/**`, `models/**`, `config/**`, `http/routes/rutas.php`, login,
  middleware, sesión, permisos, helpers, `core`/framework PHP.
- Endpoints JSON del SPA (clientes, productos, usuarios, admin, roles,
  facturación, cajas, historial, pendientes, apartados, reportes, etc.).

### Vistas que el servidor sigue renderizando para el SPA
Estas vistas producen HTML/PDF/Excel que el SPA inyecta o imprime; **conservar**:

| Vista / grupo | Endpoint que la usa |
|---|---|
| `views/elements/facturacion/lastFactRePrint.php` | `/facturacion/getlast/prints`, `/facturacion/searchFacByNumber` |
| `views/elements/facturas/facturaVentaReprint.php` | `/facturacion/reprintFact` |
| `views/elements/facturas/facturaVenta.php` | `/facturacion/facturaVenta` |
| `views/elements/facturas/reciboApartado.php` | `/facturacion/facturaVenta` (apartados) |
| `views/elements/facturas/reciboSinproducto.php` | `/facturacion/facturaVenta` (recibo sin productos) |
| `views/elements/facturacion/facturaReporte.php` | `/facturacion/searchFacByNumberGeneral` |
| `views/elements/reportes/**` | `/reportes/**` HTML, PDF, Excel y `/reportes/etiquetasPDF` |
| `views/modals/modalReportDetalle.php` | detalle de factura dentro de reportes |
| `views/elements/usuarios/getPassword.php` | `/getPassword/:db/:identificador` (link de contraseña) |
| `views/elements/inventario/tableTrasladoSearch.php` | `/inventario/addtableProduct/getproductTraslado` |
| `views/elements/inventario/tablaTraslados.php` | `/inventario/gettraslado` |
| `views/elements/inventario/trasladoDetail.php` | `/inventario/getTrasladobyId` |
| `views/elements/ofertas/articuloModal.php` | `/admin/ofertas/getproduct`, `/admin/ofertas/getofertasbyid` |

Rutas que también se conservan: login/logout, `/validateauth`, `/get/permisos`,
`/change-password/:db/user/:user`, `/getPassword/:db/:identificador`, `/app*`,
y los endpoints JSON/HTML listados arriba.

## 2. Candidatos a retiro (solo tras aprobación)

- `views/blocks/`, `views/template/`, `views/dashboard/`.
- Páginas legacy de `views/elements/` que solo servían a `/dashboard`: clientes,
  usuarios (salvo `getPassword.php`), productos/inventario, admin, categorías,
  descuentos, ofertas (salvo `articuloModal.php`), roles, cajas, facturación
  (salvo las vistas de la tabla anterior), logs, sucursal, general/gastos, etc.
- `views/modals/` legacy, salvo `modalReportDetalle.php` y cualquier modal que
  incluyan las vistas conservadas (verificar antes con
  `grep -r "self::modal" views/elements/reportes views/elements/facturas ...`).
- JS legacy de `public/assets/js/` (raíz): `admin.js`, `facturacion.js`,
  `inventario.js`, `clientes.js`, `usuarios.js`, `dashboard.js`, `logs.js`,
  `menu.js`, `reportes.js`, `roles.js`, `sucursal.js`, `main.js` y las librerías
  `jquery*`, `bootstrap*`, `popper*`, `sweet*`, `charts.js`, `print.min.js`.
  Conservar las carpetas `app/`, `lumi/` y `componentes/`.
- Rutas y métodos del dashboard legacy (`/dashboard/`, `/dashboard/general`) y
  los endpoints de fragmentos que solo consumía el frontend anterior.
- **No borrar CSS** en este retiro (ver punto 1).

## 3. Orden seguro de retiro

1. Aprobación del usuario por sección.
2. Crear commit/tag de respaldo `pre-retiro-legacy`.
3. Cambiar `/dashboard` a redirección a `/app` y verificar login/redirect.
4. Retirar primero páginas/modales legacy; ejecutar auditoría de referencias
   (`grep` de `data-lumi`, `loadPage`, `renderElement`, `include`) antes de cada
   borrado.
5. Retirar JS legacy y rutas de UI legacy en commits separados.
6. Dejar el CSS y un eventual refactor visual para una fase posterior.
7. Rollback: `git checkout pre-retiro-legacy` (o revertir commits); no publicar.

## 4. Verificación obligatoria después de cada retiro

- `node public/assets/js/lumi/tests/runner.mjs` → 175/175.
- Smoke de las 24 rutas SPA con `capture.mjs` (login, sin errores de consola).
- Probar: venta completa, recibos, reimpresión con acordeón, reporte detallado
  con su modal, PDF/Excel, `etiquetasPDF`, link de contraseña, traslados
  (lista/detalle/crear), búsqueda de producto de ofertas, cajas, historial,
  pendientes, apartados y abonos.
- Confirmar que los endpoints HTML/PDF sigan devolviendo 200 y que las rutas
  JSON del SPA no cambien.
- Producción intacta; sin push sin aprobación.

## 5. Auditoría rápida antes de borrar

```bash
# Referencias del frontend SPA a endpoints/vistas
grep -R "views/elements\|views/modals\|data-lumi\|loadPage" frontend public/assets/js/app views/app

# Modales usados por las vistas que se conservan
grep -R "self::modal" views/elements/facturas views/elements/facturacion views/elements/reportes views/elements/inventario views/elements/ofertas views/elements/usuarios

# Rutas y métodos que aún renderizan HTML
grep -R "renderElement" controllers
```
