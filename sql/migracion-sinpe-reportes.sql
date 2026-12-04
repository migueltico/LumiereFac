-- Reportes con SINPE como método de pago independiente.
-- Aplicar DESPUÉS de migracion-sinpe.sql.

DROP PROCEDURE IF EXISTS `sp_reporteDiario`;
DELIMITER $$
CREATE PROCEDURE `sp_reporteDiario`(IN `param1` VARCHAR(50), IN `param2` VARCHAR(50))
BEGIN
CREATE TEMPORARY TABLE `tmp_reporteDiario` (
    efectivo DOUBLE(10,2),
    tarjeta DOUBLE(10,2),
    transferencia DOUBLE(10,2),
    sinpe DOUBLE(10,2),
    multipago_total DOUBLE(10,2),
    fecha DATE
);
INSERT INTO `tmp_reporteDiario`
SELECT f.monto_efectivo, f.monto_tarjeta, f.monto_transferencia, f.monto_sinpe, COALESCE(f.multipago_total,0), f.formatDate
FROM facturas AS f
WHERE f.formatDate BETWEEN param1 AND param2 AND f.estado <> 2;

INSERT INTO `tmp_reporteDiario`
SELECT r.monto_efectivo, r.monto_tarjeta, r.monto_transferencia, r.monto_sinpe, COALESCE(r.multipago_total,0), r.fechaFormat
FROM recibos AS r
WHERE r.fechaFormat BETWEEN param1 AND param2
  AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2);

SELECT SUM(efectivo) AS total_efectivo,
       SUM(tarjeta + COALESCE(multipago_total,0)) AS total_tarjeta,
       SUM(transferencia) AS total_transferencia,
       SUM(sinpe) AS total_sinpe,
       SUM(COALESCE(multipago_total,0)) AS total_multipago,
       (SUM(efectivo)+SUM(tarjeta + COALESCE(multipago_total,0))+SUM(transferencia)+SUM(sinpe)) AS total_diario,
       fecha, COUNT(fecha) AS cantidad
FROM `tmp_reporteDiario` GROUP BY fecha;

DROP TEMPORARY TABLE `tmp_reporteDiario`;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_reporteDiarioDetallado`;
DELIMITER $$
CREATE PROCEDURE `sp_reporteDiarioDetallado`(IN `param1` VARCHAR(50), IN `param2` VARCHAR(50))
BEGIN
DROP TABLE IF EXISTS `tmp_reporteDiarioDetallado`;
CREATE TEMPORARY TABLE tmp_reporteDiarioDetallado (
    docNum BIGINT(22),
    docRef BIGINT(22),
    efectivo DOUBLE(10,2),
    tarjeta DOUBLE(10,2),
    transferencia DOUBLE(10,2),
    sinpe DOUBLE(10,2),
    multipago_total DOUBLE(10,2),
    referencia_t VARCHAR(255),
    referencia_s VARCHAR(255),
    banco VARCHAR(50),
    descuento DOUBLE(10,2),
    impuesto DOUBLE(10,2),
    total DOUBLE(10,2),
    tipoDoc VARCHAR(50),
    doc VARCHAR(50),
    t_efectivo INT,
    t_tarjeta INT,
    t_transferencia INT,
    t_sinpe INT,
    caja INT,
    fecha DATE,
    fechaTime TIMESTAMP,
    n_tarjeta INT,
    n_tarjeta_multi VARCHAR(255)
);

INSERT INTO tmp_reporteDiarioDetallado
SELECT
 f.consecutivo,
 NULL,
 f.monto_efectivo,
 f.monto_tarjeta,
 f.monto_transferencia,
 f.monto_sinpe,
 COALESCE(f.multipago_total,0),
 f.referencia_transferencia,
 f.referencia_sinpe,
 f.banco_transferencia,
 f.descuento,
 f.impuesto,
 (f.monto_efectivo + f.monto_tarjeta + f.monto_transferencia + f.monto_sinpe),
 (CASE
    WHEN f.tipo = 1 THEN "Compra"
    WHEN f.tipo = 2 THEN "Envio"
    WHEN f.tipo = 3 THEN "Apartado"
 END),
 'FAC',
 f.efectivo,
 f.tarjeta,
 f.transferencia,
 f.sinpe,
 f.idcaja,
 f.formatDate,
 f.fecha,
 f.numero_tarjeta,
 f.multipago_string
FROM facturas AS f
WHERE f.formatDate BETWEEN param1 AND param2 AND f.estado <> 2;

INSERT INTO tmp_reporteDiarioDetallado
SELECT
 r.idrecibo,
 r.idfactura,
 r.monto_efectivo,
 r.monto_tarjeta,
 r.monto_transferencia,
 r.monto_sinpe,
 COALESCE(r.multipago_total,0),
 r.referencia_transferencia,
 r.referencia_sinpe,
 r.banco_transferencia,
 0,
 0,
 (r.monto_efectivo + r.monto_tarjeta + r.monto_transferencia + r.monto_sinpe),
 "Abono",
 'RECIBO',
 r.efectivo,
 r.tarjeta,
 r.transferencia,
 r.sinpe,
 r.idcaja,
 r.fechaFormat,
 r.fecha,
 r.numero_tarjeta,
 r.multipago_string
FROM recibos AS r
WHERE r.fechaFormat BETWEEN param1 AND param2
  AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2);

SELECT * FROM tmp_reporteDiarioDetallado ORDER BY fechaTime DESC;

DROP TEMPORARY TABLE tmp_reporteDiarioDetallado;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_reporteFacturaDetallada_por_metodo_pago`;
DELIMITER $$
CREATE PROCEDURE `sp_reporteFacturaDetallada_por_metodo_pago`(IN `param1` VARCHAR(50), IN `param2` VARCHAR(50), IN `param3` INT)
BEGIN
CREATE TEMPORARY TABLE tmp_reporteDiarioDetallado_metod_pago (
    docNum BIGINT(22),
    efectivo DOUBLE(10,2),
    tarjeta DOUBLE(10,2),
    transferencia DOUBLE(10,2),
    sinpe DOUBLE(10,2),
    total DOUBLE(10,2),
    tipoDoc VARCHAR(50),
    doc VARCHAR(50),
    t_efectivo INT,
    t_tarjeta INT,
    t_transferencia INT,
    t_sinpe INT,
    caja INT,
    fecha DATE,
    fechaTime TIMESTAMP
);

INSERT INTO tmp_reporteDiarioDetallado_metod_pago
SELECT
 f.consecutivo,
 f.monto_efectivo,
 f.monto_tarjeta + COALESCE(f.multipago_total,0),
 f.monto_transferencia,
 f.monto_sinpe,
 (f.monto_efectivo + f.monto_tarjeta + COALESCE(f.multipago_total,0) + f.monto_transferencia + f.monto_sinpe),
 (CASE
    WHEN f.tipo = 1 THEN "Compra"
    WHEN f.tipo = 2 THEN "Envio"
    WHEN f.tipo = 3 THEN "Apartado"
 END),
 'FAC',
 f.efectivo,
 f.tarjeta,
 f.transferencia,
 f.sinpe,
 f.idcaja,
 f.formatDate,
 f.fecha
FROM facturas AS f
WHERE f.formatDate BETWEEN param1 AND param2
  AND f.estado <> 2
  AND (CASE
    WHEN param3 = 1 THEN f.efectivo = 1
    WHEN param3 = 2 THEN f.tarjeta = 1
    WHEN param3 = 3 THEN f.transferencia = 1
    WHEN param3 = 4 THEN f.sinpe = 1
  END);

INSERT INTO tmp_reporteDiarioDetallado_metod_pago
SELECT
 r.idrecibo,
 r.monto_efectivo,
 r.monto_tarjeta + COALESCE(r.multipago_total,0),
 r.monto_transferencia,
 r.monto_sinpe,
 (r.monto_efectivo + r.monto_tarjeta + COALESCE(r.multipago_total,0) + r.monto_transferencia + r.monto_sinpe),
 "Abono",
 'RECIBO',
 r.efectivo,
 r.tarjeta,
 r.transferencia,
 r.sinpe,
 r.idcaja,
 r.fechaFormat,
 r.fecha
FROM recibos AS r
WHERE r.fechaFormat BETWEEN param1 AND param2
  AND r.idfactura IN (SELECT consecutivo FROM facturas WHERE estado <> 2)
  AND (CASE
    WHEN param3 = 1 THEN r.efectivo = 1
    WHEN param3 = 2 THEN r.tarjeta = 1
    WHEN param3 = 3 THEN r.transferencia = 1
    WHEN param3 = 4 THEN r.sinpe = 1
  END);

SELECT * FROM tmp_reporteDiarioDetallado_metod_pago ORDER BY fecha DESC;

DROP TEMPORARY TABLE tmp_reporteDiarioDetallado_metod_pago;
END$$
DELIMITER ;
