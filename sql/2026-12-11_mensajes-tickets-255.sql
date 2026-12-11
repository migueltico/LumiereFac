USE maindb;

-- Los mensajes de los tickets admiten tags como [[dias_devolucion]] y
-- pueden ser mas largos que 60 caracteres: se amplian para no truncarlos.
ALTER TABLE generalinfo
    MODIFY COLUMN mensaje_footer_fac VARCHAR(255) NULL DEFAULT NULL,
    MODIFY COLUMN mensaje_restricciones VARCHAR(255) NULL DEFAULT NULL;

SELECT COLUMN_NAME, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'maindb' AND TABLE_NAME = 'generalinfo'
  AND COLUMN_NAME IN ('mensaje_footer_fac', 'mensaje_restricciones');
