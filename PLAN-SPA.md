# Plan SPA · PHP como API + Lumi (.lumi)

## Objetivo

Pasar de la app PHP con fragmentos a una **SPA 100% Lumi**, donde PHP solo:

- responde JSON en `/api/*` y en los endpoints existentes,
- conserva sesión, permisos y autenticación,
- sigue haciendo lo que es del servidor: PDF (Dompdf), códigos de barras, archivos,
  respaldos y consultas pesadas.

El frontend deja de ser "tablas montadas sobre PHP": son **páginas `.lumi`** con
markup + `<script>` + `<style>`, router histórico y componentes reutilizables.

```
Navegador
  └─ /app/*  (shell HTML mínimo) ──► /js/app/spa.js (router de Lumi)
                                     ├─ app-shell.lumi   (menú, sesión)
                                     ├─ pagina-clientes.lumi
                                     ├─ pagina-productos.lumi
                                     └─ …
  fetch /api/*  ─────► PHP (sesión + JSON) ─────► MySQL
```

## Decisión de runtime (Node vs Bun)

**Producción no ejecuta Node ni Bun.** El compilador genera JS estático
(`public/assets/js/app/componentes/*.js`), que Apache sirve como cualquier otro
archivo; PHP solo responde API. Costo de memoria extra en producción: **0**.

- **Build/dev**: Node.js (ya instalado en el entorno y usado por las pruebas) con
  `tools/lumi/compilar.mjs`, sin dependencias.
- **Bun** queda como opción para el día que queramos servidor de desarrollo con
  recarga o proxy (`bun run lumi:watch` funciona igual porque el script es Node
  compatible). No se adopta como runtime obligatorio: añadir otra herramienta no
  aporta en producción y sí más piezas que mantener.
- Si más adelante se quisiera SSR o servir la SPA con Bun, sería un paso aparte y
  reversible: el servidor nuevo solo tendría que servir estáticos + proxy `/api`.

## Capa API

| Endpoint | Estado | Uso |
|---|---|---|
| `GET /api/sesion` | nuevo | usuario, sucursal, rol y permisos (JSON) |
| `GET /api/menu` | nuevo | menú filtrado por permisos, con `disponible` por sección |
| `GET /app`, `/app/:seccion`, `/app/:seccion/:id` | nuevo | shell HTML mínimo de la SPA |
| `GET /clientes/lista.json` | existente | lista paginada de clientes |
| `POST /clientes/getClienteById` | existente | detalle para edición |
| `POST /clientes/addNewClient` | existente | alta |
| `POST /clientes/updateClienteById` | existente | edición |
| `POST /clientes/deleteCliente` | existente | baja lógica |
| `GET /inventario/productos.json` | existente | lista paginada de productos |
| `GET /usuarios/lista.json` | existente | lista de usuarios |
| `POST /usuarios/disableUser`, `/usuarios/editUser`, `/usuarios/setUser` | existente | acciones de usuarios |

Convención: los endpoints nuevos responden JSON con `error`/`data`; los viejos se
mantienen para no romper la app anterior (conviven hasta el final de la migración).

## Inventario de dependencias (qué se rompe al quitar PHP/jQuery)

| Dependencia | Dónde se usa | En la SPA |
|---|---|---|
| **jQuery** | `public/assets/js/*.js` (10 archivos) + handlers delegados | se elimina en secciones migradas; los componentes usan `@click`, `form.input` |
| **Bootstrap JS** (modales, dropdown, tooltip) | vistas y `*.js` | se sustituye por `<lumi-modal>` / markup propio; el CSS de Bootstrap se mantiene |
| **SweetAlert2** | confirmaciones y avisos | se usa `notify()` de Lumi y confirmación propia; en la tabla de clientes queda `window.confirm` como respaldo |
| **Chart.js** | dashboard | se mantiene como vendor o se sustituye por gráficos SVG de Lumi (decidir al migrar dashboard) |
| **Popper.js** | solo para Bootstrap tooltips | cae con Bootstrap JS |
| **Dompdf** (PHP) | facturas/recibos PDF | sigue en el servidor; la SPA pedirá el PDF por endpoint |
| **Barcode / etiquetas** (PHP) | impresión | sigue en el servidor |
| **Menu.js / loadPage()** | navegación legacy | reemplazado por `createRouter` de Lumi; la app vieja sigue en `/dashboard` hasta retirar |
| **Scripts por sección** (`clientes.js`, `usuarios.js`, `inventario.js`, `facturacion.js`, `admin.js`, `roles.js`, `reportes.js`, `dashboard.js`, `logs.js`, `sucursal.js`) | fetch manual + DOM | cada uno se sustituye por la página `.lumi` de su sección |
| **`views/elements/*`** con HTML | render de secciones | se retiran al migrar cada sección (se conservan hasta entonces) |
| **`data-toggle="modal"` / atributos legacy** | botones dentro de tablas | las tablas migradas emiten eventos (`editar`, `borrar`) y la página abre su modal |

## Estado de migración

| Sección | Estado | Página `.lumi` |
|---|---|---|
| Shell, menú, sesión | ✅ SPA funcionando | `app-shell.lumi` |
| Inicio | ✅ | `pagina-inicio.lumi` |
| Clientes (lista + alta + edición) | ✅ | `pagina-clientes.lumi` + `clientes-tabla.lumi` |
| Productos | tabla migrada; falta página con modales | `productos-tabla.lumi` |
| Usuarios | ✅ página con alta/edición, roles y link de contraseña | `pagina-usuarios.lumi` + `usuarios-tabla.lumi` |
| Dashboard, Admin, Facturación, Roles, Historial, Reportes | pendiente | — |

## Orden siguiente

1. **Productos**: página `.lumi` con toolbar + tabla + modales de alta/edición
   (endpoints existentes de inventario) y habilitar su item del menú.
2. **Usuarios**: igual, con modales de alta/edición y link de contraseña.
3. **Admin** (general, gastos, categorías, descuentos, ofertas) y **Roles**:
   endpoints JSON nuevos por catálogo.
4. **Dashboard**: gráficos + tarjetas con endpoints `/api/estadisticas`.
5. **Facturación** al final (PDF, cajas, impresión, reimpresión): requiere partir
   el flujo actual y conservar endpoints de impresión/PDF.
6. Retirar `views/elements` y JS legacy de las secciones migradas, y el shell PHP
   antiguo cuando todo esté en `/app`.

## Verificación por sección

- `npm run lumi:build` sin errores.
- `node public/assets/js/lumi/tests/runner.mjs` (173+).
- Captura con `LUMI_LOGIN`, `LUMI_EMULATE=1` y `LUMI_COLLECT_ERRORS=1`:
  `errors: []`, datos reales y navegación con router (recarga incluida).
- Revisión visual contra la app anterior (`/dashboard`) para no perder funciones.

## Limitaciones conocidas del motor (a resolver)

- ~~Props a componentes hijos en plantillas .lumi provocaban re-render en bucle.~~
  Resuelto: el motor adopta los nodos de `<template>` en un contenedor real,
  upgraden los custom elements y aplica props antes de insertarlos; el setup
  corre en `untracked` para no suscribir al padre. Cubierto por pruebas.
- Los tags de componente deben llevar guion (`pagina-clientes`, `usuarios-tabla`);
  el compilador usa el nombre del archivo como tag.












## Estado final de esta etapa

Rutas SPA migradas y verificadas (17 rutas, `errors: []` en consola):

`/app/dashboard`, `/app/clientes`, `/app/productos`, `/app/usuarios`,
`/app/admin/general`, `/app/admin/gastos`, `/app/admin/categorias-precios`,
`/app/admin/categorias-tallas`, `/app/admin/descuentos`, `/app/admin/descuentos-lote`,
`/app/admin/ofertas`, `/app/roles`, `/app/facturacion/pendientes`,
`/app/facturacion/historial`, `/app/facturacion/cajas`, `/app/facturacion/reprint`,
`/app/reportes`.

Pendiente antes de retirar el shell PHP antiguo:

- **POS “Facturar”** (carrito, pagos, guardar factura): sigue en la app anterior.
- **Apartados** (abonos/cancelaciones): sigue en la app anterior.
- Los ítems pendientes del menú SPA abren la app anterior etiquetados **legacy ↗**.
- El shell antiguo (`/dashboard` + `views/elements/*`) se conserva mientras
  existan esas dos secciones; el resto de secciones ya no depende de él.






## Retiro del legacy (completado)

- `/dashboard` y `/dashboard/` redirigen a `/app`; el login también entra directo al SPA.
- Se eliminaron el shell PHP antiguo (`views/blocks`, `views/template`, `views/dashboard`), los fragmentos de `views/elements` que no sirven APIs y los controladores legacy (`indexController`, `sucursalController`).
- Se eliminaron todo el JS legacy (`main.js`, `menu.js`, dashboard/clientes/usuarios/roles/facturacion/inventario/reportes/logs/admin/sucursal y librerías jQuery/Bootstrap/SweetAlert/Chart.js) y los CSS antiguos; solo quedan `main.min.css` (login) y `js/app/app.css` (SPA).
- `http/routes/rutas.php` quedó reducido a: sesión/shell SPA, `/api/*`, JSON de todas las secciones, guardados, PDF/Excel de reportes y recibos/comprobantes imprimibles.
- Vistas que se conservan a propósito (las usan las APIs): recibos `facturaVenta`, `reciboApartado`, `reciboSinproducto`, reporte `facturaReporte` y el árbol `views/elements/reportes/*` (HTML/PDF de reportes y etiquetas) + `modalReportDetalle`.
- Verificación: 22 rutas SPA con `errors: []`, endpoints JSON 200, reportes HTML/PDF 200, login y redirect OK; suite Lumi 175/175.
