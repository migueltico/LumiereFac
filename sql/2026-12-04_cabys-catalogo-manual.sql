-- Permite agregar códigos CABYS extra al catálogo sugerido.
SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE cabys_sugeridos ADD COLUMN origen ENUM(''sistema'',''manual'') NOT NULL DEFAULT ''sistema'' AFTER activo',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cabys_sugeridos' AND COLUMN_NAME = 'origen'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE cabys_sugeridos ADD COLUMN creado_por INT NULL AFTER origen',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cabys_sugeridos' AND COLUMN_NAME = 'creado_por'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE cabys_sugeridos ADD COLUMN creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER creado_por',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cabys_sugeridos' AND COLUMN_NAME = 'creado_el'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE cabys_sugeridos SET origen = 'sistema' WHERE origen IS NULL OR origen = '';
