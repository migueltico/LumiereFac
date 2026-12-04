# Validación integral de flujos — 2026-12-04

Entorno: local (`maindb`, MySQL 8.4, Docker).
Método: producto y caja temporales, factura generada por `facturacionModel`,
devolución por la lógica real, notas, compra, ajuste manual y precios.
Todo el fixture se eliminó al terminar.

## Resultado

| Paso | Resultado |
|---|---|
| Producto inicia con stock 10 | OK |
| Factura de 2 unidades | OK |
| Factura descuenta stock 10 → 8 | OK |
| Nota de crédito manual de ₡100 | OK |
| Nota de débito manual de ₡50 | OK |
| Crédito mayor al disponible es rechazado | OK |
| Devolución de 1 unidad | OK |
| Devolución devuelve stock 8 → 9 | OK |
| Nota de crédito automática por devolución | OK |
| Compra de 2 unidades a costo ₡1.200 | OK |
| Compra suma stock 9 → 11 | OK |
| Compra actualiza costo a ₡1.200 y conserva venta en ₡1.000 | OK |
| Ajuste manual suma 1 unidad → stock 12 | OK |
| Cambio de precio viejo después de compra: costo ₡1.100 / venta ₡1.500 | OK |
| Cambio de precio conserva stock 12 | OK |
| Segunda compra de 1 unidad | OK |
| Segunda compra sube stock 12 → 13 y conserva venta ₡1.500 | OK |
| Venta posterior de 2 unidades a ₡1.500 | OK |
| Venta descuenta stock 13 → 11 | OK |
| Movimientos de inventario registrados | OK |
| Limpieza del fixture y restauración de consecutivos | OK |

## Conclusiones

- La compra y el ajuste manual **conviven**: la compra suma stock y el ajuste
  viejo también suma; no se pisan.
- La compra **no cambia** `precio_venta` ni `isNew`.
- Cambiar precios desde la pantalla vieja **no altera** el stock que dejó la
  compra.
- Una compra posterior a un cambio de precio **no revierte** el precio de venta.
- Una venta posterior usa el precio actual del catálogo y descuenta el stock
  acumulado.
- La devolución devuelve stock y saldo, y genera su nota de crédito.
- La nota manual de crédito es documental: no mueve caja ni saldo por sí sola.
- El límite de crédito se calcula contra el total de la factura menos las notas
  de crédito emitidas.

## Riesgos que siguen abiertos

1. `precio_costo` histórico mezcla colones y dólares. La compra guarda el costo
   tal como se ingresa; falta decidir la moneda oficial.
2. Las notas manuales no generan saldo a favor; eso requiere un libro de saldos
   único.
3. La facturación electrónica de Hacienda no está incluida; estas notas son
   documentos internos.
4. La validación se ejecutó sobre una base local; las migraciones a las demás
   tiendas deben aplicarse con `tools/migrar_novedades.php`.
