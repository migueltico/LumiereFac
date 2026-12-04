-- Envío automático de correo y control de duplicados.
SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_automatico TINYINT NOT NULL DEFAULT 0 AFTER email_habilitado', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_automatico');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_documentos ADD COLUMN email_enviado TINYINT NOT NULL DEFAULT 0 AFTER enviado_el', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_documentos' AND COLUMN_NAME='email_enviado');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_documentos ADD COLUMN email_enviado_el DATETIME NULL AFTER email_enviado', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_documentos' AND COLUMN_NAME='email_enviado_el');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_documentos ADD COLUMN email_error TEXT NULL AFTER email_enviado_el', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_documentos' AND COLUMN_NAME='email_error');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
