SET @add := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='facturas' AND COLUMN_NAME='modalidad_pago');
SET @sql := IF(@add=0,'ALTER TABLE facturas ADD COLUMN modalidad_pago VARCHAR(20) NOT NULL DEFAULT ''contado'' AFTER tipo','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
