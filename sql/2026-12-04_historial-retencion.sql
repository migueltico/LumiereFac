-- Historial: índices, resumen permanente y archivo de registros antiguos.
-- La tabla `log` sigue siendo la fuente del historial en línea.
-- Los registros que se archivan se conservan en `log_archivo` y sus conteos
-- diarios quedan en `log_resumen_diario`.
--
-- Uso manual (elegir la retención en días):
--   CALL sp_historial_archivar(365, 5000);
--
-- El procedimiento es idempotente sobre los registros ya archivados: mueve en
-- lotes, no borra la fila original hasta que la copia quedó en `log_archivo`.

ALTER TABLE log
    ADD INDEX idx_log_fecha (creado_el),
    ADD INDEX idx_log_modulo_fecha (modulo, creado_el),
    ADD INDEX idx_log_accion_fecha (accion, creado_el),
    ADD INDEX idx_log_usuario_fecha (idusuario, creado_el);

CREATE TABLE IF NOT EXISTS log_archivo (
    idlog INT NOT NULL,
    accion VARCHAR(45) DEFAULT NULL,
    modulo VARCHAR(45) DEFAULT NULL,
    detalle VARCHAR(255) DEFAULT NULL,
    datos TEXT,
    idusuario INT DEFAULT NULL,
    creado_el TIMESTAMP NULL DEFAULT NULL,
    archivado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idlog),
    KEY idx_log_archivo_fecha (creado_el),
    KEY idx_log_archivo_usuario (idusuario)
) ENGINE=InnoDB ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS log_resumen_diario (
    dia DATE NOT NULL,
    accion VARCHAR(45) NOT NULL DEFAULT '',
    modulo VARCHAR(45) NOT NULL DEFAULT '',
    total INT UNSIGNED NOT NULL DEFAULT 0,
    usuarios INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (dia, accion, modulo),
    KEY idx_log_resumen_dia (dia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

-- La tabla en línea se mantiene comprimida porque `datos` es texto JSON.
-- Si MySQL rechaza esta opción, se puede omitir: el archivado funciona igual.
ALTER TABLE log ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=8;

-- Retención automática: una vez al mes, a partir del día siguiente a la
-- instalación. El evento queda habilitado y se conserva si se reinicia MySQL.
SET PERSIST event_scheduler = ON;
DROP EVENT IF EXISTS ev_historial_retencion;
CREATE EVENT ev_historial_retencion
ON SCHEDULE EVERY 1 MONTH
STARTS CURRENT_TIMESTAMP + INTERVAL 1 DAY
ON COMPLETION PRESERVE
ENABLE
DO CALL sp_historial_archivar(365, 5000);
