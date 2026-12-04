CREATE TABLE IF NOT EXISTS movimientos_caja (
    idmovimiento INT NOT NULL AUTO_INCREMENT,
    idcaja INT NOT NULL,
    tipo ENUM('ingreso','egreso') NOT NULL,
    categoria VARCHAR(50) NOT NULL,
    monto DECIMAL(12,2) NOT NULL,
    referencia VARCHAR(100) DEFAULT NULL,
    comentario VARCHAR(255) DEFAULT NULL,
    idusuario INT DEFAULT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (idmovimiento),
    KEY idx_movimientos_caja_idcaja (idcaja),
    KEY idx_movimientos_caja_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE cajas
    ADD COLUMN motivo_diferencia VARCHAR(60) DEFAULT NULL AFTER comentario;
