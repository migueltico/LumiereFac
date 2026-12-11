USE maindb;

-- Corregir textos con doble codificacion (UTF-8 leido como Latin-1)
-- y una etiqueta con palabras sobrantes en la configuracion del sistema.
UPDATE configuraciones
SET descripcion = 'Después de este plazo, los envíos y apartados sin cerrar pasan a la pestaña Inconclusos.'
WHERE clave = 'pendientes_inconclusos_meses';

UPDATE configuraciones
SET etiqueta = 'Múltiplo de redondeo'
WHERE clave = 'redondeo_pagos_multiplo';

UPDATE configuraciones
SET etiqueta = 'Redondear pago en efectivo'
WHERE clave = 'redondeo_pagos_activo';

UPDATE configuraciones
SET descripcion = 'Sugiere el pago en efectivo redondeado hacia arriba. El total de la factura no cambia.'
WHERE clave = 'redondeo_pagos_activo';

SELECT clave, etiqueta, descripcion FROM configuraciones ORDER BY grupo, orden;
