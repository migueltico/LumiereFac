-- Las fechas se guardan en hora de Costa Rica (UTC-6).
SET time_zone = '-06:00';
ALTER TABLE cajas
    ADD COLUMN fecha_apertura DATETIME DEFAULT NULL AFTER fecha_init,
    ADD COLUMN fecha_cierre DATETIME DEFAULT NULL AFTER fecha_apertura;

-- Aproximación para cajas que ya estaban abiertas: se usa el timestamp de registro.
UPDATE cajas
SET fecha_apertura = fecha_close
WHERE estado = 1 AND fecha_apertura IS NULL AND fecha_close IS NOT NULL;

