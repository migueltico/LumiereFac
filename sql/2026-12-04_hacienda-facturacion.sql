-- Facturación electrónica CR v4.4 para Lumiere.
-- Aditivo: no modifica las facturas, recibos ni notas existentes.
CREATE TABLE IF NOT EXISTS fe_config (
    idfeconfig TINYINT NOT NULL DEFAULT 1,
    ambiente ENUM('staging','production') NOT NULL DEFAULT 'staging',
    habilitado TINYINT NOT NULL DEFAULT 0,
    envio_manual TINYINT NOT NULL DEFAULT 1,
    envio_automatico TINYINT NOT NULL DEFAULT 0,
    proveedor_sistemas VARCHAR(40) NOT NULL DEFAULT 'Lumiere',
    codigo_actividad VARCHAR(10) DEFAULT NULL,
    sucursal VARCHAR(3) NOT NULL DEFAULT '001',
    terminal VARCHAR(5) NOT NULL DEFAULT '00001',
    provincia VARCHAR(2) NOT NULL DEFAULT '1',
    canton VARCHAR(2) NOT NULL DEFAULT '01',
    distrito VARCHAR(2) NOT NULL DEFAULT '01',
    barrio VARCHAR(2) DEFAULT NULL,
    otras_senas VARCHAR(250) DEFAULT NULL,
    usuario_hacienda VARCHAR(160) DEFAULT NULL,
    password_encrypted VARCHAR(500) DEFAULT NULL,
    creado_por INT DEFAULT NULL,
    modificado_por INT DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (idfeconfig)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO fe_config (idfeconfig, ambiente, habilitado, envio_manual, envio_automatico)
VALUES (1, 'staging', 0, 1, 0)
ON DUPLICATE KEY UPDATE idfeconfig = idfeconfig;

CREATE TABLE IF NOT EXISTS fe_certificados (
    idcertificado INT NOT NULL AUTO_INCREMENT,
    alias VARCHAR(100) DEFAULT NULL,
    archivo_nombre VARCHAR(160) DEFAULT NULL,
    p12_encrypted LONGBLOB NOT NULL,
    pin_encrypted VARCHAR(500) NOT NULL,
    serial_number VARCHAR(100) DEFAULT NULL,
    emisor VARCHAR(300) DEFAULT NULL,
    valido_desde DATETIME DEFAULT NULL,
    valido_hasta DATETIME DEFAULT NULL,
    activo TINYINT NOT NULL DEFAULT 0,
    creado_por INT DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idcertificado),
    KEY idx_fe_cert_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS fe_secuencias (
    idsecuencia INT NOT NULL AUTO_INCREMENT,
    ambiente ENUM('staging','production') NOT NULL,
    tipo ENUM('FE','TE','NC','ND') NOT NULL,
    sucursal VARCHAR(3) NOT NULL DEFAULT '001',
    terminal VARCHAR(5) NOT NULL DEFAULT '00001',
    ultimo INT NOT NULL DEFAULT 0,
    PRIMARY KEY (idsecuencia),
    UNIQUE KEY uq_fe_secuencia (ambiente, tipo, sucursal, terminal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS fe_documentos (
    idfe BIGINT NOT NULL AUTO_INCREMENT,
    ambiente ENUM('staging','production') NOT NULL,
    tipo ENUM('FE','TE','NC','ND') NOT NULL,
    idfactura_ref BIGINT DEFAULT NULL,
    idnota_ref BIGINT DEFAULT NULL,
    clave CHAR(50) NOT NULL,
    consecutivo CHAR(20) NOT NULL,
    fecha_emision DATETIME NOT NULL,
    estado ENUM('generado','firmado','enviado','aceptado','rechazado','error','anulado') NOT NULL DEFAULT 'generado',
    xml_sin_firma LONGTEXT DEFAULT NULL,
    xml_firmado LONGTEXT DEFAULT NULL,
    respuesta_xml LONGTEXT DEFAULT NULL,
    http_status INT DEFAULT NULL,
    intentos INT NOT NULL DEFAULT 0,
    enviado_el DATETIME DEFAULT NULL,
    creado_por INT DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (idfe),
    UNIQUE KEY uq_fe_clave (clave),
    KEY idx_fe_factura (idfactura_ref),
    KEY idx_fe_nota (idnota_ref),
    KEY idx_fe_estado (estado),
    KEY idx_fe_ambiente (ambiente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- CABYS por producto. Se deja NULL para que se pueda completar desde la interfaz.
SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto' AND COLUMN_NAME = 'cabys'
);
SET @sql := IF(@col = 0, 'ALTER TABLE producto ADD COLUMN cabys VARCHAR(13) NULL AFTER codigo', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
