-- Índices de rendimiento (idempotente, MySQL 8).
-- Aplicar por base de datos de facturación:
--   mysql -u USUARIO -p NOMBRE_BASE < sql/2026-12-03_indices-rendimiento.sql
--
-- Justificación:
--  - facturas.formatDate: filtros del dashboard y reportes por rango de fechas.
--  - facturas.idcaja: totales y cierres de caja.
--  - facturas.idcliente: reportes por cliente.
--  - cajas(estado, fecha_init): filtro del historial de cajas.
-- detalle_factura.idfactura ya tiene índice (FK_detalle_venta_venta).

SET @db_actual := DATABASE();

-- facturas(formatDate)
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_actual AND TABLE_NAME = 'facturas' AND INDEX_NAME = 'idx_facturas_formatDate');
SET @sentencia := IF(@existe = 0, 'CREATE INDEX idx_facturas_formatDate ON facturas (formatDate)', 'SELECT 1');
PREPARE stmt FROM @sentencia; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- facturas(idcaja)
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_actual AND TABLE_NAME = 'facturas' AND INDEX_NAME = 'idx_facturas_idcaja');
SET @sentencia := IF(@existe = 0, 'CREATE INDEX idx_facturas_idcaja ON facturas (idcaja)', 'SELECT 1');
PREPARE stmt FROM @sentencia; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- facturas(idcliente)
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_actual AND TABLE_NAME = 'facturas' AND INDEX_NAME = 'idx_facturas_idcliente');
SET @sentencia := IF(@existe = 0, 'CREATE INDEX idx_facturas_idcliente ON facturas (idcliente)', 'SELECT 1');
PREPARE stmt FROM @sentencia; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- cajas(estado, fecha_init)
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_actual AND TABLE_NAME = 'cajas' AND INDEX_NAME = 'idx_cajas_estado_fecha');
SET @sentencia := IF(@existe = 0, 'CREATE INDEX idx_cajas_estado_fecha ON cajas (estado, fecha_init)', 'SELECT 1');
PREPARE stmt FROM @sentencia; EXECUTE stmt; DEALLOCATE PREPARE stmt;
