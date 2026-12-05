ALTER TABLE log
  ADD COLUMN nivel ENUM('info','validacion','error','critico') NOT NULL DEFAULT 'info' AFTER accion;

ALTER TABLE log_archivo
  ADD COLUMN nivel ENUM('info','validacion','error','critico') NOT NULL DEFAULT 'info' AFTER accion;

UPDATE log
SET nivel = CASE
  WHEN accion <> 'Error' THEN 'info'
  WHEN detalle REGEXP 'Stock insuficiente|El precio|El IVA|descuento|Abono revertido|saldo|mayor a cero|excede|Error al logear|no existe|no coincide|no está permitido|inválid|vencid|permiso'
    THEN 'validacion'
  WHEN detalle REGEXP 'No se pudo insertar|deadlock|SQLSTATE|PDOException|Error de base|conexión|conexion|timeout|Lock wait|Duplicate entry|No se pudo generar'
    THEN 'critico'
  ELSE 'error'
END;

UPDATE log_archivo
SET nivel = CASE
  WHEN accion <> 'Error' THEN 'info'
  WHEN detalle REGEXP 'Stock insuficiente|El precio|El IVA|descuento|Abono revertido|saldo|mayor a cero|excede|Error al logear|no existe|no coincide|no está permitido|inválid|vencid|permiso'
    THEN 'validacion'
  WHEN detalle REGEXP 'No se pudo insertar|deadlock|SQLSTATE|PDOException|Error de base|conexión|conexion|timeout|Lock wait|Duplicate entry|No se pudo generar'
    THEN 'critico'
  ELSE 'error'
END;
