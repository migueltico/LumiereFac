# Estado final de la migración Lumi → SPA

Fecha: 2026-11-26 · Rama `lumi-migracion` · **Sin push** · Producción intacta.

## Qué está listo

- **SPA completo en `/app`** con 24 rutas y menú/sesión propios (Lumi).
- **Legacy conservado en `/dashboard`** como referencia y respaldo; no se retiró
  nada porque falta tu aprobación.
- **PHP** actúa como API/sesión y para generar HTML/PDF/Excel (recibos, reportes,
  reimpresión, enlaces de contraseña, traslados, ofertas).
- **Todas las secciones revisadas una por una** contra la app anterior:
  - Facturación: Facturar/POS, Facturas Pendientes, Cajas, Historial,
    Reimpresión, Apartados.
  - Clientes, Productos (incluido Traslado), Usuarios, Admin (General, Gastos,
    Categorías, Descuentos, Lote, Ofertas), Roles, Dashboard,
    Stock y Precios, Etiquetas, Reportes e Historial de logs.
- **Facturar** es la sección más afinada: se comparó con el legacy el layout,
  carrito, paneles Local/Envío/Apartado, cambio/devoluciones, modal de pago,
  modal de reimpresión con acordeón, búsqueda de producto/cliente y nuevo
  cliente. Se validó una **venta completa de regresión** y se limpiaron los datos
  de prueba (facturas reales intactas, stock y consecutivo restaurados).
- **Reportes**: detalle de factura dentro del iframe funcionando sin
  Bootstrap/jQuery.
- Documentos de apoyo:
  - `PARIDAD-FACTURACION.md` (detalle de comparaciones de Facturar y comparativas).
  - `PARIDAD-SECCIONES.md` (estado por sección).
  - `RETIRO-LEGACY.md` (auditoría y plan seguro para retirar el legacy).
  - `VERIFICACION-FINAL.md` (suite, build, rutas y endpoints).

## Verificación

- Suite Lumi: **175/175**.
- Build Lumi recompilado sin diferencias pendientes.
- 24 rutas SPA: consola limpia (los captures requieren esperas de 3–5 s por carga
  de catálogos; Facturar ~6,5 s).
- Endpoints JSON/HTML/PDF/Excel: **todos 200**, sin errores PHP.
- `git status` limpio; trabajo en rama `lumi-migracion`; sin push.

## Cómo probarlo

- SPA: `http://localhost:82/app`
- Legacy de respaldo: `http://localhost:82/dashboard`
- Login local: `Admin / admin`
- Suite: `node public/assets/js/lumi/tests/runner.mjs`
- Capturas: `node public/assets/js/lumi/tests/capture.mjs`
  (con `LUMI_LOGIN=Admin:admin`, `LUMI_EMULATE=1`, `LUMI_COLLECT_ERRORS=1`)

## Lo que falta y depende de ti

1. **Imagen de referencia de Facturar** para el ajuste visual milimétrico final
   (posiciones/colores exactos). Ya hay una comparativa propia en
   `backups/lumi/pos-comparativa-r15.png`.
2. **Aprobación por sección** para ejecutar el retiro del legacy. Al aprobar, el
   orden será: respaldo/tag → redirección de `/dashboard` a `/app` → retiro por
   grupos según `RETIRO-LEGACY.md` → verificación completa. Nada se publica sin
   tu autorización.

## Últimos commits

```
e9f1d29 Verificacion integral final
254d918 Venta completa de regresion validada
e7e131f Devoluciones/Cambios como legacy
0ee8496 Reporte detalle + plan de retiro
b5d4e64 Paneles Envio/Apartado como legacy
d84ca06 Modal Nuevo cliente como legacy
```
