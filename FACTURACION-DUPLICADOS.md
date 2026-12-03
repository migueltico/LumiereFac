# Facturas duplicadas en Facturación

Diagnóstico y corrección sobre la versión original (`master`), sin tocar producción.

## Síntoma

De vez en cuando aparecen dos o más facturas con **los mismos productos, cliente,
caja, montos y forma de pago**, con consecutivos distintos y diferencias de
segundos o minutos.

Ejemplos reales encontrados en la base local:

| Factura A | Fecha A | Factura B | Fecha B | Diferencia | Total |
|---|---|---|---|---|---|
| 1000014414 | 2025-08-06 22:34:24 | 1000014415 | 2025-08-06 22:35:04 | 40 s | 30 800 |
| 1000014415 | 2025-08-06 22:35:04 | 1000014416 | 2025-08-06 22:35:04 | 0 s | 30 800 |
| 1000017752 | 2026-11-27 02:12:56 | 1000017753 | 2026-11-27 02:13:43 | 47 s | 10 900 |

Las tres filas del primer caso tienen exactamente los mismos productos, cantidades,
precios, cliente, caja, usuario y pago. No es un problema de numeración: el campo
`consecutivo` ya es `UNIQUE`; son **facturas distintas creadas por el mismo intento
de venta**.

Consulta para revisar casos históricos (solo lectura):

```sql
SELECT a.consecutivo, a.fecha, b.consecutivo, b.fecha, a.idcliente, a.total,
       TIMESTAMPDIFF(SECOND, a.fecha, b.fecha) AS segundos
FROM facturas a
JOIN facturas b
  ON a.idfactura < b.idfactura
 AND a.idcliente = b.idcliente
 AND a.total = b.total
 AND a.idcaja = b.idcaja
 AND a.idusuario = b.idusuario
 AND ABS(TIMESTAMPDIFF(SECOND, a.fecha, b.fecha)) <= 600
WHERE a.fecha >= '2025-01-01'
  AND (SELECT GROUP_CONCAT(CONCAT(d.idproducto, ':', d.cantidad, '@', d.precio)
                           ORDER BY d.idproducto)
       FROM detalle_factura d WHERE d.idfactura = a.consecutivo)
    = (SELECT GROUP_CONCAT(CONCAT(d.idproducto, ':', d.cantidad, '@', d.precio)
                           ORDER BY d.idproducto)
       FROM detalle_factura d WHERE d.idfactura = b.consecutivo)
ORDER BY a.fecha DESC;
```

No se borró ninguna factura histórica: la consulta es solo para auditoría.

## Causa raíz

En `public/assets/js/facturacion.js`:

1. El botón `#btnMakeFact` ("Generar Venta") se deshabilita al primer clic y
   activa `localStorage.fac_active_btn = 1`.
2. Al confirmar el pago en el Swal, `printFact()` llamaba a **`habilitarBotonFac()`**
   inmediatamente **antes** de hacer el `fetch` a `/facturacion/facturaVenta`.
3. Esa llamada volvía a habilitar el botón y ponía `fac_active_btn = 0` mientras
   la petición seguía en vuelo. El modal permanecía abierto y el carrito intacto,
   así que un segundo clic (o un reintento por lentitud/impresión) enviaba otra
   venta completa.
4. El endpoint PHP no tenía idempotencia: cada POST válido insertaba una factura
   nueva. La única protección era el bloqueo del frontend, que quedaba liberado
   demasiado pronto.
5. Además, al abrir de nuevo el modal de pago con `#PrintFactBtn` se borraba el
   bloqueo (`fac_active_btn = 0`), incluso si había una factura en proceso.

## Corrección aplicada

### Frontend (`public/assets/js/facturacion.js`)

- Se eliminó `habilitarBotonFac()` de la confirmación de pago.
- `#btnMakeFact` permanece **deshabilitado** hasta que el servidor responde.
- `#PrintFactBtn` ya **no libera** el bloqueo si hay una factura en proceso;
  muestra "Factura en proceso" y no reabre el modal.
- Si la petición falla (red/servidor), recién ahí se libera el botón para
  reintentar y se muestra un mensaje; el reintento conserva el mismo token.
- Cada intento de venta lleva un `requestId` único; al completar la venta se
  genera uno nuevo.

### Backend (`controllers/facturacionController.php`, `models/facturacionModel.php`)

- El token `requestId` se valida/recorta y se guarda en `facturas.request_id`.
- Antes de insertar se busca el token:
  - si ya existe, **se devuelve la factura existente** (mismo consecutivo) y no
    se inserta otra, no se vuelve a descontar stock;
  - si dos peticiones iguales llegan a la vez, el índice único hace fallar una y
    también se devuelve la factura ganadora.
- En apartados, si el token ya existe se devuelve el **recibo existente** y no se
  crea otro abono.
- Si la columna `request_id` aún no existe (base sin migrar), el sistema sigue
  funcionando como antes, sin idempotencia.

## Migración necesaria en la base

Aplicar **una vez** en la base de facturación:

```bash
mysql -u root -p maindb < sql/2026-12-03_facturas_request_id.sql
```

El script agrega `facturas.request_id VARCHAR(64) NULL` y su índice único. Es
idempotente (se puede ejecutar varias veces sin error) y se puede aplicar antes o
después del código: el código detecta si la columna existe.

## Pruebas realizadas

- **Doble clic real en la app original**: con la petición retrasada 2,5 s, el
  botón quedó deshabilitado y los dos clics posteriores produjeron **1 sola**
  petición a `/facturacion/facturaVenta`; se creó una única factura.
- **Mismo token enviado dos veces** por POST: una sola factura, mismo consecutivo;
  la segunda respuesta devolvió el comprobante existente.
- **Token distinto**: creó una factura nueva (no bloquea ventas legítimas).
- **Petición sin token** (cliente viejo): siguió funcionando y guardó
  `request_id = NULL`.
- **Apartado con token repetido**: una factura y un solo recibo.
- Los datos de prueba se eliminaron; se restauró stock, consecutivos y cajas.
  Las facturas reales `1000017750`, `1000017751`, `1000017752`, `1000017753`
  quedaron intactas.

## Pendiente / recomendaciones

- Las facturas duplicadas **históricas no se borran automáticamente**; hay que
  revisarlas manualmente con el negocio antes de cualquier limpieza.
- No se publicó ni se desplegó nada. Este cambio vive en la rama local
  `fix/facturas-duplicadas`, partiendo de `master`.
- Para producción: aplicar la migración SQL y desplegar el código con aprobación
  explícita.
