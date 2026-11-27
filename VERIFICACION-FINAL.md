# Verificación integral final (previa a aprobación)

Fecha: 2026-11-26 · Rama `lumi-migracion` · Sin push · Producción intacta.

## 1. Suite Lumi

```
ESTADO: ok · 175/175
```

## 2. Build Lumi

`node tools/lumi/compilar.mjs` recompiló todos los componentes y **no dejó
diferencias pendientes** (`git status` limpio después del build).

## 3. Rutas SPA (24)

Todas cargan con consola limpia (`window.__lumiErrors` vacío):

- `/app`, `/app/inicio`, `/app/dashboard`
- `/app/clientes`, `/app/usuarios`, `/app/productos`
- `/app/admin/general`, `/app/admin/gastos`, `/app/admin/descuentos`,
  `/app/admin/ofertas`, `/app/admin/descuentos-lote`,
  `/app/admin/categorias-precios`, `/app/admin/categorias-tallas`
- `/app/roles`, `/app/historial`
- `/app/inventario/stock`, `/app/inventario/etiquetas`
- `/app/reportes`
- `/app/facturacion/facturar`, `/app/facturacion/cajas`,
  `/app/facturacion/pendientes`, `/app/facturacion/historial`,
  `/app/facturacion/apartados`, `/app/facturacion/reprint`

Nota: el capturador necesita esperas de 3–5 s (Facturar ~6,5 s) porque varias
pantallas cargan catálogos/estadísticas; al darles ese tiempo cargan sin errores
de aplicación. No hubo fallos de consola en ninguna ruta.

## 4. Endpoints (todos 200)

### APIs y JSON
| Endpoint | Resultado |
|---|---|
| `/api/sesion` | 200 JSON |
| `/api/menu` | 200 JSON |
| `/facturacion/pos/estado.json` | 200 JSON |
| `/facturacion/cajas.json` | 200 JSON |
| `/facturacion/pendientes.json` | 200 JSON |
| `/facturacion/apartados.json` | 200 JSON |
| `/facturacion/historial.json` | 200 JSON |
| `/clientes/lista.json` | 200 JSON |
| `/inventario/productos.json` | 200 JSON |
| `/usuarios/lista.json` | 200 JSON |

### HTML/PDF que produce el servidor para el SPA
| Endpoint | Resultado |
|---|---|
| `/facturacion/getlast/prints` | 200 HTML |
| `/facturacion/searchFacByNumber` | 200 HTML |
| `/facturacion/searchFacByNumberGeneral` | 200 HTML |
| `/facturacion/reprintFact` | 200 HTML |
| `/inventario/addtableProduct/getproductTraslado` | 200 HTML |
| `/inventario/gettraslado` | 200 HTML |
| `/admin/ofertas/getproduct` | 200 HTML |
| `/admin/ofertas/getofertasbyid` | 200 JSON |
| `/getPassword/:db/:identificador` | 200 HTML |

### Reportes
| Endpoint | Resultado |
|---|---|
| `/reportes/rxfacDia` | 200 HTML |
| `/reportes/rxfacDiaDetalle` | 200 HTML |
| `/reportes/rxfacDiaDetallePDF` | 200 HTML/PDF |
| `/reportes/etiquetasPDF` | 200 PDF |

## 5. Pruebas funcionales recientes

- **Venta completa de regresión** por el SPA: producto + cliente Genérico + efectivo
  → factura de prueba creada correctamente, stock actualizado y sin errores.
- Datos de prueba limpiados: factura/detalle/pagos eliminados, stock restaurado a 12,
  consecutivo restaurado a 1000017751; facturas reales 1000017750 y 1000017751 intactas.
- Modales de Facturar comparados con legacy: pago, reimpresión con acordeón,
  búsqueda de producto/cliente, nuevo cliente, devoluciones/cambios.
- Reportes: detalle de factura funciona dentro del iframe sin Bootstrap/jQuery.
- Secciones revisadas una por una contra el legacy (ver `PARIDAD-SECCIONES.md`).

## 6. Pendiente para cerrar el objetivo

1. Imagen de referencia del usuario para el ajuste visual final de **Facturar**.
2. Aprobación del usuario por sección para ejecutar el retiro del legacy según
   `RETIRO-LEGACY.md` (actualmente `/dashboard` sigue disponible como respaldo).

Sin cambios en producción y sin push.
