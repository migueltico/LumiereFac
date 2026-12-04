-- Reclasificar únicamente pagos que quedaron marcados explícitamente como SINPE
-- en el campo banco_transferencia durante la etapa en que se compartió el método.
UPDATE facturas
SET sinpe = 1,
    monto_sinpe = COALESCE(monto_transferencia, 0),
    referencia_sinpe = referencia_transferencia,
    transferencia = 0,
    monto_transferencia = 0,
    banco_transferencia = NULL,
    referencia_transferencia = NULL
WHERE transferencia = 1
  AND UPPER(TRIM(COALESCE(banco_transferencia, ''))) = 'SINPE';

UPDATE recibos
SET sinpe = 1,
    monto_sinpe = COALESCE(monto_transferencia, 0),
    referencia_sinpe = referencia_transferencia,
    transferencia = 0,
    monto_transferencia = 0,
    banco_transferencia = NULL,
    referencia_transferencia = NULL
WHERE transferencia = 1
  AND UPPER(TRIM(COALESCE(banco_transferencia, ''))) = 'SINPE';
