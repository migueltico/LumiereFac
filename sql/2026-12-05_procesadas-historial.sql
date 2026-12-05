CREATE TABLE IF NOT EXISTS facturas_procesadas_historial (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  idfactura BIGINT NOT NULL,
  accion ENUM('procesada','desmarcada') NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  idusuario INT NOT NULL DEFAULT 0,
  KEY idx_fph_factura (idfactura),
  KEY idx_fph_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
