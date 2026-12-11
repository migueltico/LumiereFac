USE maindb;

-- Fecha en que el cliente retira el apartado.
-- Es la fecha desde la que corre el plazo de devolucion de un apartado.
-- Queda NULL en las facturas que no son apartados o que aun no se retiraron.
ALTER TABLE facturas
    ADD COLUMN fecha_retiro DATETIME NULL DEFAULT NULL AFTER fecha;

-- Indice para buscar por fecha de retiro cuando se calcule el plazo.
ALTER TABLE facturas
    ADD INDEX idx_facturas_retiro (tipo, fecha_retiro);

SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'maindb' AND TABLE_NAME = 'facturas' AND COLUMN_NAME = 'fecha_retiro';
