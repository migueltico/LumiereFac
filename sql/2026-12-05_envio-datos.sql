SET @add := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='facturas' AND COLUMN_NAME='envio_persona'
);
SET @sql := IF(@add=0,
  'ALTER TABLE facturas ADD COLUMN envio_persona VARCHAR(120) NULL AFTER monto_envio, ADD COLUMN envio_telefono VARCHAR(50) NULL AFTER envio_persona, ADD COLUMN envio_direccion VARCHAR(255) NULL AFTER envio_telefono, ADD COLUMN envio_referencia VARCHAR(255) NULL AFTER envio_direccion, ADD COLUMN envio_notas VARCHAR(255) NULL AFTER envio_referencia',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
