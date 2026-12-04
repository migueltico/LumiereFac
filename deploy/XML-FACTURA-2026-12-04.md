# XML preliminar de factura — Hacienda v4.4

## Estado

El sistema **no tiene conexión con Hacienda**. La descarga XML es una
estructura preliminar para revisión y futura integración, no un comprobante
fiscal válido.

## Versión de referencia

- Esquema oficial de factura electrónica **v4.4**:
  `https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/facturaElectronica`
- La versión 4.4 entró en vigencia en 2025.
- La segunda revisión de 4.4 agrega los códigos 13 a 17 de la nota 9 y 19-20
  de la nota 10, con plazo del 1 de noviembre de 2026. Esos códigos aplican a
  notas de crédito/débito y referencias; no se usan en esta factura preliminar.

Fuentes:
- Hacienda, Anexos y Estructuras v4.4.
- Tico Factura, actualización de la versión 4.4 (segunda revisión).
- XSD v4.4 de factura electrónica.

## Qué genera

Endpoint autenticado:

`GET /facturacion/xmlFactura?fac=<consecutivo>`

Devuelve `application/xml` con descarga:

`factura-<consecutivo>-borrador-v4.4.xml`

Incluye:

- `FacturaElectronica` con namespace v4.4.
- `Clave` de 50 posiciones (estructura preliminar).
- `NumeroConsecutivo` de 20 posiciones.
- `FechaEmision`.
- `Emisor` con datos de `generalinfo`.
- `Receptor` con datos del cliente.
- `CondicionVenta`.
- `DetalleServicio` con líneas, cantidades, precios, descuentos e IVA.
- `ResumenFactura`, totales y medios de pago.
- Comentario XML que indica que es un borrador sin firma ni envío.
- Elemento `ds:Signature` vacío como marcador de la firma pendiente.

## Qué falta para que sea válido

- Código CABYS real por producto (hoy `0000000000000`).
- Código de actividad económica del emisor.
- Provincia, cantón, distrito y barrio reales.
- Cédula y correo del receptor cuando correspondan.
- Clave con código de seguridad válido.
- Certificado de firma digital y firma XAdES-EPES.
- Validación contra XSD y envío/consulta en Hacienda.
- Definir si la factura será electrónica o si el XML es solo un borrador
  contable interno.

## Seguridad

- El endpoint exige sesión y permiso de historial de facturas.
- No expone facturas de otras bases: usa la base de la sesión.
- El XML no se envía a ningún servicio externo.
