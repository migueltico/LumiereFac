ALTER TABLE facturas
    ADD COLUMN sinpe TINYINT(1) NOT NULL DEFAULT 0 AFTER transferencia,
    ADD COLUMN referencia_sinpe VARCHAR(80) DEFAULT NULL AFTER banco_transferencia,
    ADD COLUMN monto_sinpe DOUBLE(10,2) NOT NULL DEFAULT 0 AFTER monto_transferencia;

ALTER TABLE recibos
    ADD COLUMN sinpe TINYINT(1) NOT NULL DEFAULT 0 AFTER transferencia,
    ADD COLUMN referencia_sinpe VARCHAR(80) DEFAULT NULL AFTER banco_transferencia,
    ADD COLUMN monto_sinpe DOUBLE(22,2) NOT NULL DEFAULT 0 AFTER monto_transferencia;

ALTER TABLE cajas
    ADD COLUMN sinpes DOUBLE(22,2) NOT NULL DEFAULT 0 AFTER transferencias;
