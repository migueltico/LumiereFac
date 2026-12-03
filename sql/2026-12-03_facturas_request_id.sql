-- Idempotencia de facturación.
-- Permite que un reintento (doble click, timeout o respuesta perdida) no cree
-- una segunda factura para la misma venta. El POS envía requestId en el JSON
-- a /facturacion/facturaVenta; el servidor reutiliza la factura existente si
-- ese requestId ya fue registrado.
--
-- Aplicar UNA vez sobre la base de datos de facturación (maindb):
--   mysql -u root -p maindb < sql/2026-12-03_facturas_request_id.sql

ALTER TABLE facturas
  ADD COLUMN request_id VARCHAR(64) NULL DEFAULT NULL;

-- MySQL permite múltiples NULL en un índice UNIQUE; solo los tokens enviados
-- por el POS quedan protegidos contra duplicados concurrentes.
CREATE UNIQUE INDEX uq_facturas_request_id ON facturas (request_id);
