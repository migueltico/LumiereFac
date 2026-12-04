-- Limpieza conservadora de tablas legacy vacías.
-- No borra datos: renombra tablas muertas para conservar su estructura y poder
-- revertirlas. Aplicar después de un respaldo completo y con la app detenida.
--
-- Antes de ejecutar verificar que siguen vacías:
--   SELECT COUNT(*) FROM pagos_por_factura;       -- 0
--   SELECT COUNT(*) FROM tipo_venta;              -- 0
--   SELECT COUNT(*) FROM historico_ingresos;      -- 0
--   SELECT COUNT(*) FROM apartado;                -- 0
--
-- Reversión:
--   RENAME TABLE pagos_por_factura_legacy TO pagos_por_factura; ...

RENAME TABLE pagos_por_factura TO pagos_por_factura_legacy;
RENAME TABLE tipo_venta TO tipo_venta_legacy;
RENAME TABLE historico_ingresos TO historico_ingresos_legacy;
RENAME TABLE apartado TO apartado_legacy;

-- Catálogo base para el futuro multi-tienda. No se usa todavía en la app.
INSERT INTO sucursal (idsucursal, descripcion, ubicacion, estado)
VALUES
    (1, 'Lumiere Alajuela', 'Alajuela', 1),
    (2, 'Lumiere Heredia', 'Heredia', 1),
    (3, 'Lumiere San José', 'San José', 1)
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), estado = VALUES(estado);
