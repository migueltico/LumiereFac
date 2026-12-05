ALTER TABLE facturas
  ADD COLUMN procesada TINYINT(1) NOT NULL DEFAULT 0 AFTER estado,
  ADD COLUMN procesada_el DATETIME NULL AFTER procesada,
  ADD COLUMN procesada_por INT NULL AFTER procesada_el;
