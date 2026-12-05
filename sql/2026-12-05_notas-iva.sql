ALTER TABLE detalles_notas
  ADD COLUMN iva DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER precio_unitario;
