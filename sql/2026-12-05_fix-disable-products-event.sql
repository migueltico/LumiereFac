-- Evita que el evento diario de productos inactive bloquee las ventas.
-- 1) Índice para la búsqueda MAX(fecha) por producto.
SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detalle_factura'
      AND INDEX_NAME = 'idx_detalle_producto_fecha'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE detalle_factura ADD INDEX idx_detalle_producto_fecha (idproducto, fecha)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Reemplaza la consulta del evento por una lectura agregada (sin locks de detalle)
-- y lo mueve a las 08:00 UTC (02:00 Costa Rica), fuera de horario de ventas.
ALTER EVENT `Disable_Products`
ON SCHEDULE EVERY 1 DAY STARTS '2026-12-06 08:00:00'
ON COMPLETION PRESERVE ENABLE
DO
UPDATE producto AS p
LEFT JOIN (
    SELECT f.idproducto, MAX(f.fecha) AS ultima
    FROM detalle_factura f
    WHERE f.fecha IS NOT NULL
    GROUP BY f.idproducto
) d ON d.idproducto = p.idproducto
SET p.estado = 0
WHERE p.stock <= 0
  AND p.estado = 1
  AND (d.ultima IS NULL OR d.ultima < DATE(NOW() - INTERVAL 2 MONTH));
