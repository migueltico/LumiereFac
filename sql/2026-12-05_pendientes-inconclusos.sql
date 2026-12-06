-- Estado Inconcluso para pendientes antiguos sin seguimiento.
INSERT INTO configuraciones (clave, valor, tipo, grupo, etiqueta, descripcion, minimo, maximo, orden)
VALUES ('pendientes_inconclusos_meses', '3', 'entero', 'facturacion', 'Meses para marcar pendientes inconclusos', 'Después de este plazo, los envíos y apartados sin cerrar pasan a la pestaña Inconclusos.', 1, 24, 25)
ON DUPLICATE KEY UPDATE
    etiqueta = VALUES(etiqueta),
    descripcion = VALUES(descripcion),
    tipo = VALUES(tipo),
    grupo = VALUES(grupo),
    minimo = VALUES(minimo),
    maximo = VALUES(maximo),
    orden = VALUES(orden);

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facturas' AND COLUMN_NAME = 'inconcluso'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE facturas ADD COLUMN inconcluso TINYINT(1) NOT NULL DEFAULT 0 AFTER estado',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facturas' AND COLUMN_NAME = 'inconcluso_el'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE facturas ADD COLUMN inconcluso_el DATETIME NULL AFTER inconcluso',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facturas'
      AND INDEX_NAME = 'idx_facturas_pendientes_inconcluso'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE facturas ADD INDEX idx_facturas_pendientes_inconcluso (estado, inconcluso, tipo, fecha)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @meses := (SELECT CAST(valor AS UNSIGNED) FROM configuraciones WHERE clave = 'pendientes_inconclusos_meses' LIMIT 1);
SET @meses := IFNULL(@meses, 3);
UPDATE facturas
SET inconcluso = 1, inconcluso_el = NOW()
WHERE estado = 0
  AND tipo IN (2, 3)
  AND inconcluso = 0
  AND fecha < DATE_SUB(NOW(), INTERVAL @meses MONTH);

DROP PROCEDURE IF EXISTS sp_marcar_pendientes_inconclusos;
DELIMITER //
CREATE PROCEDURE sp_marcar_pendientes_inconclusos()
BEGIN
    DECLARE v_meses INT DEFAULT 3;
    DECLARE v_afectados INT DEFAULT 0;

    SELECT CAST(valor AS UNSIGNED) INTO v_meses
    FROM configuraciones
    WHERE clave = 'pendientes_inconclusos_meses'
    LIMIT 1;
    IF v_meses IS NULL OR v_meses < 1 THEN SET v_meses = 3; END IF;

    UPDATE facturas
    SET inconcluso = 1, inconcluso_el = NOW()
    WHERE estado = 0
      AND tipo IN (2, 3)
      AND inconcluso = 0
      AND fecha < DATE_SUB(NOW(), INTERVAL v_meses MONTH)
    LIMIT 1000;

    SET v_afectados = ROW_COUNT();
    IF v_afectados > 0 THEN
        INSERT INTO log (accion, modulo, detalle, datos, idusuario)
        VALUES ('Actualizar', 'Facturacion', CONCAT('Se marcaron ', v_afectados, ' pendiente(s) como inconcluso(s)'),
                JSON_OBJECT('afectados', v_afectados, 'meses', v_meses), 0);
    END IF;
END//
DELIMITER ;

DROP EVENT IF EXISTS Mark_Pending_Inconclusos;
CREATE EVENT Mark_Pending_Inconclusos
ON SCHEDULE EVERY 1 DAY STARTS '2026-12-06 08:10:00'
ON COMPLETION PRESERVE ENABLE
DO CALL sp_marcar_pendientes_inconclusos();
