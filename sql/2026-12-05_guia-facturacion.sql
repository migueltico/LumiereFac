SET @add := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuario' AND COLUMN_NAME='guia_facturacion_vista');
SET @sql := IF(@add=0,'ALTER TABLE usuario ADD COLUMN guia_facturacion_vista TINYINT(1) NOT NULL DEFAULT 0','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @add2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuario' AND COLUMN_NAME='guia_facturacion_el');
SET @sql2 := IF(@add2=0,'ALTER TABLE usuario ADD COLUMN guia_facturacion_el DATETIME NULL','SELECT 1');
PREPARE stmt2 FROM @sql2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;
