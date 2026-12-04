-- Cola de envío automático. Sin Redis: MySQL + proceso CLI.
CREATE TABLE IF NOT EXISTS fe_cola (
    idcola BIGINT NOT NULL AUTO_INCREMENT,
    ambiente ENUM('staging','production') NOT NULL,
    tipo ENUM('FE','TE','NC','ND') NOT NULL DEFAULT 'FE',
    idfactura_ref BIGINT DEFAULT NULL,
    idnota_ref BIGINT DEFAULT NULL,
    estado ENUM('pendiente','procesando','completado','error') NOT NULL DEFAULT 'pendiente',
    intentos INT NOT NULL DEFAULT 0,
    ultimo_error TEXT DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    procesado_el DATETIME DEFAULT NULL,
    PRIMARY KEY (idcola),
    KEY idx_fe_cola_estado (estado),
    KEY idx_fe_cola_factura (idfactura_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
