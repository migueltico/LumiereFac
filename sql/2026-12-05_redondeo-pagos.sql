INSERT INTO configuraciones (clave, valor, tipo, grupo, etiqueta, descripcion, minimo, maximo, orden, editable)
VALUES
('redondeo_pagos_activo', '0', 'booleano', 'pagos', 'Redondear paga con en efectivo', 'Sugiere el pago en efectivo redondeado hacia arriba. El total de la factura no cambia.', NULL, NULL, 10, 1),
('redondeo_pagos_multiplo', '100', 'entero', 'pagos', 'Múltiplo de redondeo', 'Ejemplo: 100 redondea a la centena siguiente; 1000 al mil siguiente. Solo aplica al sugerir Paga con.', 1, 1000, 20, 1)
ON DUPLICATE KEY UPDATE etiqueta = VALUES(etiqueta), descripcion = VALUES(descripcion), grupo = VALUES(grupo), orden = VALUES(orden), editable = VALUES(editable);
