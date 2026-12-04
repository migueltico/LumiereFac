# Migración de facturación electrónica a PHP — auditoría

## Fuente revisada

`C:\Proyectos\Xynap\xynap-core\apps\invoice-service`

Servicio NestJS/TypeScript con Prisma, Redis/BullMQ, API REST, test harness y
evidencia de comprobantes aceptados en staging para los 7 tipos documentales.

No se modificó el servicio externo.

## Lo que ya existe y funciona en Xynap

- Generación de XML v4.4 para FE, TE, FEX, FEC, NC, ND y REP.
- Generación de clave de 50 dígitos y consecutivo de 20.
- Firma XAdES-EPES con `.p12`.
- OAuth2 contra el IdP de Hacienda.
- Envío, consulta de estado, reintentos y conciliación.
- Catálogos: moneda, identificación, condición de venta, medios de pago,
  tarifas IVA, códigos de impuesto, unidades, referencias.
- CABYS, tipo de cambio BCCR, exoneraciones, validaciones fiscales.
- Credenciales de staging cifradas y certificado activo.
- Documentos aceptados de staging como evidencia.

## Lo que se validó desde este equipo

- El ambiente `staging`, los endpoints y el `client_id` están configurados.
- Las credenciales de staging existen y el token OAuth2 respondió correctamente.
- El certificado de staging se pudo descifrar y abrir; está vigente.
- PHP 7.4 local tiene `dom`, `libxml`, `openssl`, `curl` y `mbstring`.
- No hacen falta `zip` ni `soap` para esta integración.
- Una prueba de firma con el firmador PHP de referencia produjo una firma,
  pero Hacienda la rechazó por canonicalización/namespaces. El firmador PHP
  genérico **no es suficiente**; hay que portar el firmador exacto del servicio
  Xynap o adaptar xmlseclibs con el mismo contexto de namespaces.

## Situación actual de Lumiere

Lumiere **no está listo** para enviar comprobantes reales. Tiene la operación
comercial y un XML preliminar, pero le falta la capa fiscal:

- CABYS por producto.
- Actividad económica, provincia, cantón, distrito y barrio.
- Identificación y correo del receptor.
- Clave y consecutivo Hacienda.
- Desglose correcto de impuestos y totales.
- Firma XAdES-EPES.
- Cliente Hacienda (token, envío, consulta, estados y reintentos).
- Almacenamiento seguro de certificado y credenciales.
- XML válido de notas de crédito y débito.

## Decisión de arquitectura

No conviene levantar el NestJS completo en el servidor: consume más memoria,
necesita Redis y Postgres/SQLite y duplica la operación. Conviene portar el
núcleo fiscal a PHP y dejar la operación comercial en Lumiere.

Diseño propuesto:

```text
Factura / nota Lumiere
        |
        v
Builder XML v4.4 en PHP
        |
        v
Firmador XAdES-EPES en PHP
        |
        v
Cliente Hacienda (test/produccion)
        |
        v
Tabla de documentos, estados y reintentos
```

Sin Node ni Redis en producción. Un solo documento a la vez por proceso,
aprovechando los 128 MB de PHP.

## Fases

### Fase 1 — Factura electrónica manual

- Configuración de emisor y ambiente test/producción.
- Carga de certificado `.p12` y PIN cifrados.
- Generación de clave/consecutivo.
- XML FE v4.4.
- Firma XAdES-EPES portada del servicio Xynap.
- Botón manual: generar, firmar, enviar y consultar.
- Descarga de XML firmado y respuesta.
- Interruptor de envío automático apagado por defecto.

### Fase 2 — Notas de crédito y débito

- XML NC/ND v4.4 con referencia a la factura original.
- Códigos de referencia actualizados de la v4.4.
- Envío manual y luego automático en devoluciones.

### Fase 3 — Automatización

- Cola en MySQL (sin Redis).
- Procesamiento CLI de un documento a la vez.
- Reintentos, conciliación y estado.
- Envío automático opcional.

### Fase 4 — Otros documentos

- TE, FEX, FEC y REP solo si Lumiere los necesita.
- PDF con QR y envío por correo.

## Licencia y propiedad

El servicio Xynap es privado del proyecto y puede servir como fuente.
El API_Hacienda de CRLibre es **AGPL-3.0**; si se reutiliza código de firma o
generación hay que revisar la implicación de licencia antes de distribuir
Lumiere. Alternativa: portar la lógica del firmador Xynap manteniendo la
autoría y sin copiar dependencias AGPL.

## Seguridad

- Las credenciales y el certificado de prueba se leyeron solo en local.
- No se guardaron en el repositorio.
- Los archivos temporales de certificado, PIN y llave privada se eliminaron.
- No se envió nada a producción; las pruebas fueron en staging.
- El módulo debe guardar certificado y credenciales cifrados, fuera del
  directorio público, y nunca escribir el PIN ni el token en logs.
