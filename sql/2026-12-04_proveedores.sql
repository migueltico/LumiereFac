-- Catálogo mínimo de proveedores para compras.
-- Incluye un proveedor ocasional (mock) para no obligar a registrar uno real.
CREATE TABLE IF NOT EXISTS proveedores (
    idproveedor INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    cedula VARCHAR(50) DEFAULT NULL,
    telefono VARCHAR(50) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    contacto VARCHAR(100) DEFAULT NULL,
    es_mock TINYINT NOT NULL DEFAULT 0,
    estado TINYINT NOT NULL DEFAULT 1,
    creado_por INT DEFAULT NULL,
    modificado_por INT DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultima_modificacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (idproveedor),
    KEY idx_proveedores_estado (estado),
    KEY idx_proveedores_mock (es_mock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO proveedores (idproveedor, nombre, es_mock, estado)
VALUES (1, 'Proveedor ocasional', 1, 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), es_mock = VALUES(es_mock), estado = VALUES(estado);

-- Agrega la referencia al proveedor sin romper compras existentes.
SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'idproveedor'
);
SET @sql := IF(@col = 0, 'ALTER TABLE compras ADD COLUMN idproveedor INT NULL DEFAULT 1 AFTER idsucursal', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE compras SET idproveedor = 1 WHERE idproveedor IS NULL;

SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'compras' AND INDEX_NAME = 'idx_compra_proveedor'
);
SET @sql := IF(@idx = 0, 'CREATE INDEX idx_compra_proveedor ON compras (idproveedor)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
