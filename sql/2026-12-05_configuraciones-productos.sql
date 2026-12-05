-- Configuraciones del sistema y control de inactivación de productos.
CREATE TABLE IF NOT EXISTS configuraciones (
    idconfiguracion INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave VARCHAR(80) NOT NULL,
    valor VARCHAR(255) NOT NULL DEFAULT '',
    tipo ENUM('texto','entero','decimal','booleano') NOT NULL DEFAULT 'texto',
    grupo VARCHAR(60) NOT NULL DEFAULT 'general',
    etiqueta VARCHAR(120) NOT NULL,
    descripcion VARCHAR(255) DEFAULT NULL,
    minimo DECIMAL(10,2) DEFAULT NULL,
    maximo DECIMAL(10,2) DEFAULT NULL,
    orden INT NOT NULL DEFAULT 0,
    editable TINYINT NOT NULL DEFAULT 1,
    actualizado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    actualizado_por INT DEFAULT NULL,
    PRIMARY KEY (idconfiguracion),
    UNIQUE KEY uq_configuracion_clave (clave),
    KEY idx_configuracion_grupo (grupo, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO configuraciones (clave, valor, tipo, grupo, etiqueta, descripcion, minimo, maximo, orden)
VALUES
('devolucion_dias', '15', 'entero', 'facturacion', 'Días para devolución', 'Días después de la factura en que se permite registrar una devolución.', 1, 365, 10),
('apartado_dias', '30', 'entero', 'facturacion', 'Días de vigencia de apartado', 'Días después de la factura para considerar vencido un apartado.', 1, 365, 20),
('productos_inactivar_meses', '6', 'entero', 'inventario', 'Meses para inactivar producto sin stock', 'Meses que debe permanecer un producto en stock cero antes de inhabilitarlo automáticamente.', 1, 60, 30)
ON DUPLICATE KEY UPDATE
    etiqueta = VALUES(etiqueta),
    descripcion = VALUES(descripcion),
    tipo = VALUES(tipo),
    grupo = VALUES(grupo),
    minimo = VALUES(minimo),
    maximo = VALUES(maximo),
    orden = VALUES(orden);

-- Fecha desde la que el producto está en stock cero. Se mantiene con triggers.
SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto' AND COLUMN_NAME = 'fecha_stock_cero'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE producto ADD COLUMN fecha_stock_cero DATE NULL AFTER stock',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE producto
SET fecha_stock_cero = CASE WHEN stock <= 0 THEN CURDATE() ELSE NULL END
WHERE fecha_stock_cero IS NULL OR (stock > 0 AND fecha_stock_cero IS NOT NULL);

SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto'
      AND INDEX_NAME = 'idx_producto_inactivacion'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE producto ADD INDEX idx_producto_inactivacion (stock, estado, fecha_stock_cero)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

DROP TRIGGER IF EXISTS trg_producto_stock_cero_ins;
DROP TRIGGER IF EXISTS trg_producto_stock_cero_upd;

DELIMITER //
CREATE TRIGGER trg_producto_stock_cero_ins
BEFORE INSERT ON producto
FOR EACH ROW
BEGIN
    IF NEW.stock <= 0 THEN
        SET NEW.fecha_stock_cero = CURDATE();
    ELSE
        SET NEW.fecha_stock_cero = NULL;
    END IF;
END//

CREATE TRIGGER trg_producto_stock_cero_upd
BEFORE UPDATE ON producto
FOR EACH ROW
BEGIN
    IF NEW.stock > 0 THEN
        SET NEW.fecha_stock_cero = NULL;
    ELSEIF OLD.stock <> NEW.stock OR OLD.stock = 0 THEN
        -- Al llegar a cero comienza a contar; si ya estaba en cero conserva
        -- la fecha original (no reinicia el plazo con ediciones de precio).
        SET NEW.fecha_stock_cero = IF(OLD.stock <> NEW.stock, CURDATE(), COALESCE(OLD.fecha_stock_cero, CURDATE()));
    ELSE
        SET NEW.fecha_stock_cero = COALESCE(OLD.fecha_stock_cero, CURDATE());
    END IF;
END//
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_desactivar_productos_inactivos;
DELIMITER //
CREATE PROCEDURE sp_desactivar_productos_inactivos()
BEGIN
    DECLARE v_meses INT DEFAULT 6;
    DECLARE v_afectados INT DEFAULT 0;

    SELECT CAST(valor AS UNSIGNED) INTO v_meses
    FROM configuraciones
    WHERE clave = 'productos_inactivar_meses'
    LIMIT 1;

    IF v_meses IS NULL OR v_meses < 1 THEN
        SET v_meses = 6;
    END IF;

    UPDATE producto
    SET estado = 0
    WHERE stock <= 0
      AND estado = 1
      AND fecha_stock_cero IS NOT NULL
      AND fecha_stock_cero < DATE_SUB(CURDATE(), INTERVAL v_meses MONTH)
    LIMIT 1000;

    SET v_afectados = ROW_COUNT();
    IF v_afectados > 0 THEN
        INSERT INTO log (accion, modulo, detalle, datos, idusuario)
        VALUES (
            'Actualizar',
            'Inventario',
            CONCAT('Se inactivaron ', v_afectados, ' producto(s) con stock cero por más de ', v_meses, ' mes(es)'),
            JSON_OBJECT('afectados', v_afectados, 'meses', v_meses),
            0
        );
    END IF;
END//
DELIMITER ;

DROP EVENT IF EXISTS Disable_Products;
CREATE EVENT Disable_Products
ON SCHEDULE EVERY 1 DAY STARTS '2026-12-06 08:00:00'
ON COMPLETION PRESERVE ENABLE
DO CALL sp_desactivar_productos_inactivos();
