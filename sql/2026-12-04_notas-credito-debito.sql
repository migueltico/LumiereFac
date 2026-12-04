-- Notas de crédito y débito.
-- Aditivo: no modifica facturas, recibos, devoluciones ni cajas existentes.
-- La nota nace con su propio consecutivo y referencia la factura original.

CREATE TABLE IF NOT EXISTS notas_consecutivos (
    tipo ENUM('credito', 'debito') NOT NULL,
    idsucursal INT NOT NULL DEFAULT 1,
    serie VARCHAR(10) NOT NULL,
    ultimo BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (tipo, idsucursal, serie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS notas_credito_debito (
    idnota BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo ENUM('credito', 'debito') NOT NULL,
    idsucursal INT NOT NULL DEFAULT 1,
    serie VARCHAR(10) NOT NULL,
    consecutivo BIGINT UNSIGNED NOT NULL,
    idfactura_ref BIGINT NOT NULL,
    idcliente INT NOT NULL,
    idcaja INT DEFAULT NULL,
    idusuario INT NOT NULL,
    motivo VARCHAR(80) NOT NULL,
    detalle VARCHAR(255) DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    impuesto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL,
    estado TINYINT NOT NULL DEFAULT 1 COMMENT '1 emitida, 2 anulada',
    origen ENUM('manual', 'devolucion') NOT NULL DEFAULT 'manual',
    iddevolucion INT DEFAULT NULL,
    request_id VARCHAR(64) DEFAULT NULL,
    formatDate DATE NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idnota),
    UNIQUE KEY uq_nota_numero (idsucursal, serie, consecutivo),
    UNIQUE KEY uq_nota_request (request_id),
    KEY idx_nota_factura (idfactura_ref),
    KEY idx_nota_cliente (idcliente),
    KEY idx_nota_fecha (fecha),
    KEY idx_nota_formatdate (formatDate),
    KEY idx_nota_tipo (tipo, estado),
    KEY idx_nota_devolucion (iddevolucion),
    CONSTRAINT fk_nota_cliente FOREIGN KEY (idcliente) REFERENCES cliente (idcliente) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_nota_usuario FOREIGN KEY (idusuario) REFERENCES usuario (idusuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_nota_caja FOREIGN KEY (idcaja) REFERENCES cajas (idcaja) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS detalles_notas (
    iddetallenota BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idnota BIGINT UNSIGNED NOT NULL,
    idproducto INT DEFAULT NULL,
    concepto VARCHAR(200) NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL DEFAULT 1.00,
    precio_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (iddetallenota),
    KEY idx_detalle_nota (idnota),
    KEY idx_detalle_nota_producto (idproducto),
    CONSTRAINT fk_detalle_nota FOREIGN KEY (idnota) REFERENCES notas_credito_debito (idnota) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_nota_producto FOREIGN KEY (idproducto) REFERENCES producto (idproducto) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO notas_consecutivos (tipo, idsucursal, serie, ultimo) VALUES
    ('credito', 1, 'NC', 0),
    ('debito', 1, 'ND', 0);
