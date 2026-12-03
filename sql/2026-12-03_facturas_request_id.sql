-- Idempotencia de facturación.
-- Permite que un reintento (doble click, timeout o respuesta perdida) no cree
-- una segunda factura para la misma venta. El POS envía requestId en el JSON
-- a /facturacion/facturaVenta; el servidor reutiliza la factura existente si
-- ese requestId ya fue registrado.
--
-- El script es idempotente: se puede ejecutar varias veces sin error.
-- Aplicar UNA vez sobre cada base de datos de facturación:
--   mysql -u root -p maindb < sql/2026-12-03_facturas_request_id.sql

-- 1) Columna request_id (solo si no existe).
SET @db_actual := DATABASE();
SET @existe_columna := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_actual
    AND TABLE_NAME = 'facturas'
    AND COLUMN_NAME = 'request_id'
);
SET @sql_columna := IF(
  @existe_columna = 0,
  'ALTER TABLE facturas ADD COLUMN request_id VARCHAR(64) NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE stmt_columna FROM @sql_columna;
EXECUTE stmt_columna;
DEALLOCATE PREPARE stmt_columna;

-- 2) Índice único (solo si no existe). MySQL permite múltiples NULL;
--    las facturas históricas y los clientes viejos quedan con NULL.
SET @existe_indice := (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_actual
    AND TABLE_NAME = 'facturas'
    AND INDEX_NAME = 'uq_facturas_request_id'
);
SET @sql_indice := IF(
  @existe_indice = 0,
  'CREATE UNIQUE INDEX uq_facturas_request_id ON facturas (request_id)',
  'SELECT 1'
);
PREPARE stmt_indice FROM @sql_indice;
EXECUTE stmt_indice;
DEALLOCATE PREPARE stmt_indice;
