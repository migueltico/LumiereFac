-- Entradas de inventario por compra.
-- Flujo alterno al ajuste manual: no reemplaza addstock ni updateStock.
-- Cada compra actualiza el stock dentro de una transacción y deja detalle.

CREATE TABLE IF NOT EXISTS compras (
    idcompra BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idsucursal INT NOT NULL DEFAULT 1,
    idproveedor INT NOT NULL DEFAULT 1,
    proveedor_nombre VARCHAR(120) NOT NULL,
    numero_factura VARCHAR(60) DEFAULT NULL,
    fecha DATE NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    impuesto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado TINYINT NOT NULL DEFAULT 1 COMMENT '1 recibida, 2 anulada',
    observaciones VARCHAR(255) DEFAULT NULL,
    idusuario INT NOT NULL,
    request_id VARCHAR(64) DEFAULT NULL,
    creado_el TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idcompra),
    UNIQUE KEY uq_compra_request (request_id),
    KEY idx_compra_fecha (fecha),
    KEY idx_compra_usuario (idusuario),
    CONSTRAINT fk_compra_usuario FOREIGN KEY (idusuario) REFERENCES usuario (idusuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS detalles_compras (
    iddetallecompra BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idcompra BIGINT UNSIGNED NOT NULL,
    idproducto INT NOT NULL,
    cantidad INT NOT NULL,
    costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    actualiza_costo TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (iddetallecompra),
    KEY idx_detalle_compra (idcompra),
    KEY idx_detalle_compra_producto (idproducto),
    CONSTRAINT fk_detalle_compra FOREIGN KEY (idcompra) REFERENCES compras (idcompra) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_compra_producto FOREIGN KEY (idproducto) REFERENCES producto (idproducto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS movimientos_inventario (
    idmovimiento BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idproducto INT NOT NULL,
    tipo ENUM('compra', 'anulacion_compra', 'ajuste') NOT NULL,
    referencia_tipo VARCHAR(30) DEFAULT NULL,
    referencia_id VARCHAR(64) DEFAULT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT DEFAULT NULL,
    stock_nuevo INT DEFAULT NULL,
    costo_unitario DECIMAL(12,2) DEFAULT NULL,
    idusuario INT DEFAULT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idmovimiento),
    KEY idx_mov_producto_fecha (idproducto, fecha),
    KEY idx_mov_referencia (referencia_tipo, referencia_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
