USE maindb;

-- Nuevo permiso: ver el dashboard y las estadisticas.
-- Solo el Administrador lo trae por defecto; los demas roles lo reciben
-- desde Permisos cuando el administrador lo active.
UPDATE rol
SET permisos = JSON_SET(permisos, '$.dashboard_modulo', 'on')
WHERE idrol = 1 AND permisos IS NOT NULL AND JSON_VALID(permisos);

SELECT idrol, rol, JSON_UNQUOTE(JSON_EXTRACT(permisos, '$.dashboard_modulo')) AS dashboard_modulo
FROM rol ORDER BY idrol;
