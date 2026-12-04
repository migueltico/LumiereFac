-- Configuración de correo SMTP para enviar XML/PDF al cliente.
SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_habilitado TINYINT NOT NULL DEFAULT 0 AFTER password_encrypted', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_habilitado');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_host VARCHAR(150) NULL AFTER email_habilitado', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_host');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_port INT NOT NULL DEFAULT 2525 AFTER email_host', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_port');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_security ENUM(''tls'',''ssl'',''none'') NOT NULL DEFAULT ''tls'' AFTER email_port', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_security');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_usuario VARCHAR(160) NULL AFTER email_security', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_usuario');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_password_encrypted VARCHAR(500) NULL AFTER email_usuario', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_password_encrypted');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_from VARCHAR(150) NULL AFTER email_password_encrypted', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_from');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_from_name VARCHAR(100) NULL AFTER email_from', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_from_name');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_reply_to VARCHAR(150) NULL AFTER email_from_name', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_reply_to');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_test_to VARCHAR(150) NULL AFTER email_reply_to', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_test_to');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_adjuntar_xml TINYINT NOT NULL DEFAULT 1 AFTER email_test_to', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_adjuntar_xml');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_adjuntar_pdf TINYINT NOT NULL DEFAULT 1 AFTER email_adjuntar_xml', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_adjuntar_pdf');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_validado TINYINT NOT NULL DEFAULT 0 AFTER email_adjuntar_pdf', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_validado');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE fe_config ADD COLUMN email_validado_el DATETIME NULL AFTER email_validado', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fe_config' AND COLUMN_NAME='email_validado_el');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
