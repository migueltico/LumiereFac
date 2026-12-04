-- Base mínima para el futuro multi-tienda.
-- La app actual sigue trabajando con una base por tienda; esta tabla queda
-- preparada para consolidar documentos y sucursales más adelante.
INSERT INTO sucursal (idsucursal, descripcion, ubicacion, estado)
VALUES
    (1, 'Lumiere Alajuela', 'Alajuela', 1),
    (2, 'Lumiere Heredia', 'Heredia', 1),
    (3, 'Lumiere San José', 'San José', 1)
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    ubicacion = VALUES(ubicacion),
    estado = VALUES(estado);
