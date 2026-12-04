-- Índices faltantes para reportes, facturación, inventario y notas.
-- Idempotente: se puede aplicar en cada base de tienda.
SET @db_actual := DATABASE();

-- facturas: fechas, caja y cliente para reportes/caja.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='facturas' AND INDEX_NAME='idx_facturas_fecha');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_facturas_fecha ON facturas (fecha)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='facturas' AND INDEX_NAME='idx_facturas_formatDate');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_facturas_formatDate ON facturas (formatDate)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='facturas' AND INDEX_NAME='idx_facturas_idcaja');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_facturas_idcaja ON facturas (idcaja)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='facturas' AND INDEX_NAME='idx_facturas_idcliente');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_facturas_idcliente ON facturas (idcliente)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- detalle_factura: producto para reportes y compras.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='detalle_factura' AND INDEX_NAME='idx_detalle_producto');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_detalle_producto ON detalle_factura (idproducto)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- recibos: factura y fecha.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='recibos' AND INDEX_NAME='idx_recibos_factura');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_recibos_factura ON recibos (idfactura)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='recibos' AND INDEX_NAME='idx_recibos_fecha');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_recibos_fecha ON recibos (fecha)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- devoluciones y saldos.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='devoluciones' AND INDEX_NAME='idx_devoluciones_fecha');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_devoluciones_fecha ON devoluciones (fechaDevolucion)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='transacciones_saldos' AND INDEX_NAME='idx_ts_fac');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_ts_fac ON transacciones_saldos (fac)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='transacciones_saldos' AND INDEX_NAME='idx_ts_ref');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_ts_ref ON transacciones_saldos (ref)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- producto: filtros de catálogo.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='producto' AND INDEX_NAME='idx_prod_categoria');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_prod_categoria ON producto (idcategoria)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='producto' AND INDEX_NAME='idx_prod_talla');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_prod_talla ON producto (idtalla)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='producto' AND INDEX_NAME='idx_prod_catprecio');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_prod_catprecio ON producto (categoriaPrecio)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- notas: vínculo con una devolución futura.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_actual AND TABLE_NAME='notas_credito_debito' AND INDEX_NAME='idx_nota_devolucion');
SET @sql := IF(@existe=0, 'CREATE INDEX idx_nota_devolucion ON notas_credito_debito (iddevolucion)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
