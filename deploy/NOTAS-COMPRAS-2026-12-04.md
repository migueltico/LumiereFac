# Notas de crédito/débito y compras de inventario

Rama: `feat/notas-credito-debito`
Base: `8ef3b6b` (estado de producción al crear la rama).

## 1. Qué se agregó

- Notas de crédito y débito con numeración propia (`NC-000001`, `ND-000001`).
- Referencia obligatoria a una factura.
- Descuento del disponible de la factura para notas de crédito.
- Anulación lógica de notas.
- Vista imprimible.
- Nota de crédito automática al registrar una devolución (best-effort; no bloquea la devolución).
- Entradas de inventario por compra con proveedor, factura, líneas, costo y actualización de stock.
- Movimientos de inventario (`movimientos_inventario`) para trazabilidad.
- Catálogo de proveedores con **Proveedor ocasional** por defecto.
- Descarga XML preliminar por factura, basada en el esquema Hacienda v4.4 (sin firma ni envío).
- Índices de rendimiento y limpieza conservadora de tablas legacy vacías.
- Permisos de rol para el módulo de notas.
- Script de migración multi-base.

## 2. Migraciones

Archivos:

- `sql/2026-12-04_notas-credito-debito.sql`
- `sql/2026-12-04_compras-inventario.sql`
- `sql/2026-12-04_proveedores.sql`
- `sql/2026-12-04_indices-rendimiento-v2.sql`
- `sql/2026-12-04_multitienda-base.sql`
- `sql/2026-12-04_hacienda-facturacion.sql`
- `sql/2026-12-04_hacienda-cola.sql`
- `sql/2026-12-04_hacienda-config-cabys.sql`
- `sql/2026-12-04_cabys-catalogo-manual.sql`
- `sql/2026-12-04_hacienda-email.sql`
- `sql/2026-12-04_hacienda-email-auto.sql`
- `sql/2026-12-04_hacienda-config-barrio.sql`
- `sql/2026-12-04_limpieza-segura.sql` (manual, opcional)

Aplicar en **todas las bases configuradas en `DB_NAME`**:

```bash
docker exec lumiere_alajuela php /var/www/html/tools/migrar_novedades.php
docker exec lumiere_alajuela php /var/www/html/tools/migrar_novedades.php --apply
```

El script:

- Hace simulación por defecto.
- Recorre todas las bases configuradas.
- Aplica notas, compras e índices.
- Es idempotente para esas tres migraciones.
- **No** ejecuta la limpieza legacy.

La limpieza de tablas legacy es aparte y manual:

```bash
# Primero verificar que las tablas siguen vacías.
docker exec mysql_db mysql -uroot -p... -D maindb < sql/2026-12-04_limpieza-segura.sql
```

Renombra `pagos_por_factura`, `tipo_venta`, `historico_ingresos` y `apartado`
a `*_legacy`; no borra datos.

## 3. Antes de producción

```bash
# Respaldo de código
cd /var/www/lumiere
tar czf /var/backups/lumiere/code-before-notas-compras.tgz -C /var/www lumiere

# Respaldo de cada base
docker exec mysql_db mysqldump -uroot -p... \
  --single-transaction --routines --triggers --events maindb \
  > /var/backups/lumiere/maindb-before-notas-compras.sql
```

Verificar que no haya pruebas locales en la base de producción:

```sql
SELECT * FROM notas_credito_debito WHERE request_id LIKE 'test-%';
SELECT * FROM compras WHERE proveedor_nombre LIKE '%prueba%';
```

## 4. Después de migrar

1. Entrar como Administrador.
2. Revisar **Permisos** y habilitar en los roles:
   - `notas_modulo`
   - `notas_crear`
3. Probar:
   - `/notas`: listado, crear nota de crédito, crear nota de débito, detalle, PDF.
   - `/inventario/compras`: crear compra de un producto con stock conocido.
   - Verificar que `producto.stock` subió exactamente.
   - Verificar que `producto.precio_venta` e `isNew` no cambiaron.
   - Verificar que el ajuste manual (`/inventario/addstock`) sigue funcionando.
   - Historial: debe aparecer el módulo `Notas` y la acción de compra.

## 5. Rollback

Las tablas nuevas son aditivas. Para desactivar el módulo:

1. Revertir código a `8ef3b6b`.
2. Dejar las tablas nuevas si se quiere conservar la información.
3. Si se aplicó la limpieza legacy:

```sql
RENAME TABLE pagos_por_factura_legacy TO pagos_por_factura;
RENAME TABLE tipo_venta_legacy TO tipo_venta;
RENAME TABLE historico_ingresos_legacy TO historico_ingresos;
RENAME TABLE apartado_legacy TO apartado;
```

## 6. Decisiones pendientes antes de usar en producción

- Confirmar si las notas son **internas** o deben ir a Hacienda. Hoy son documentos internos.
- Definir si una nota de crédito manual debe generar saldo a favor automáticamente. Hoy la devolución mueve saldo y la nota manual solo documenta.
- Definir la moneda del costo de compra (`precio_costo` histórico mezcla CRC/USD).
- Definir retención y respaldo de `compras`/`notas`.


## Variable nueva

Definir `LUMIERE_FE_KEY` en el entorno antes de cargar certificados o credenciales de Hacienda. Si no existe, se usa una clave local derivada del secreto de base de datos y no debe rotarse después de cargar datos.
