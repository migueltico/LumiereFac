-- Conserva el nivel (info/validacion/error/critico) al archivar el historial.
DROP PROCEDURE IF EXISTS sp_historial_archivar;

DELIMITER //
CREATE PROCEDURE sp_historial_archivar(IN p_dias INT, IN p_lote INT)
BEGIN
    DECLARE v_corte DATETIME;
    DECLARE v_lote INT DEFAULT 5000;
    DECLARE v_filas INT DEFAULT 1;

    SET v_corte = DATE_SUB(CURDATE(), INTERVAL GREATEST(p_dias, 30) DAY);
    SET v_lote = GREATEST(COALESCE(p_lote, 5000), 100);

    WHILE v_filas > 0 DO
        INSERT IGNORE INTO log_archivo
            (idlog, accion, modulo, nivel, detalle, datos, idusuario, creado_el)
        SELECT idlog, accion, modulo, nivel, detalle, datos, idusuario, creado_el
        FROM log
        WHERE creado_el < v_corte
        ORDER BY idlog ASC
        LIMIT v_lote;

        SET v_filas = ROW_COUNT();

        IF v_filas > 0 THEN
            DELETE l
            FROM log l
            INNER JOIN log_archivo a ON a.idlog = l.idlog
            WHERE l.creado_el < v_corte;
        END IF;
    END WHILE;

    -- El resumen se reconstruye para los días afectados combinando ambas tablas,
    -- así se puede volver a ejecutar sin duplicar conteos.
    REPLACE INTO log_resumen_diario (dia, accion, modulo, total, usuarios)
    SELECT DATE(creado_el) AS dia,
           COALESCE(accion, '') AS accion,
           COALESCE(modulo, '') AS modulo,
           COUNT(*) AS total,
           COUNT(DISTINCT idusuario) AS usuarios
    FROM (
        SELECT creado_el, accion, modulo, idusuario
        FROM log
        WHERE creado_el < v_corte
        UNION ALL
        SELECT creado_el, accion, modulo, idusuario
        FROM log_archivo
        WHERE creado_el < v_corte
    ) historial
    GROUP BY DATE(creado_el), COALESCE(accion, ''), COALESCE(modulo, '');
END//
DELIMITER ;
