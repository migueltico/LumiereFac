ALTER TABLE fe_config
  ADD COLUMN cabys_envio VARCHAR(13) NULL AFTER codigo_actividad,
  ADD COLUMN concepto_envio VARCHAR(160) NULL AFTER cabys_envio,
  ADD COLUMN tarifa_iva_envio DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER concepto_envio;
