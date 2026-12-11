USE maindb;

-- Devoluciones a 3 semanas (21 dias).
-- La regla de apartados ya no cuenta desde la factura: el plazo corre desde
-- el ultimo abono, que es cuando el cliente termina de pagar y retira.
UPDATE configuraciones
SET valor = '21',
    etiqueta = 'Días para devolución',
    descripcion = 'Días para registrar una devolución. En una venta de contado cuentan desde la factura. En un apartado cuentan desde el último abono, que es cuando el cliente termina de pagar y retira el producto.'
WHERE clave = 'devolucion_dias';

SELECT clave, valor, etiqueta, descripcion FROM configuraciones WHERE clave = 'devolucion_dias';
