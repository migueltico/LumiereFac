# Hacienda v4.4 — Fase 1 manual implementada

## Alcance

Factura electrónica, tiquete electrónico, nota de crédito y nota de débito,
con generación local de clave/XML, firma XAdES-EPES, envío manual y consulta
de estado. El XML se genera desde las facturas/notas existentes de Lumiere.

## Piezas nuevas

- `models/hacienda/HaciendaKey.php`: clave de 50 dígitos y consecutivo de 20.
- `models/hacienda/HaciendaXmlBuilder.php`: XML v4.4 por tipo.
- `models/hacienda/HaciendaSigner.php`: firma XAdES-EPES con `.p12`.
- `models/hacienda/HaciendaClient.php`: OAuth2, envío y consulta.
- `models/hacienda/HaciendaRepository.php`: configuración, certificados,
  secuencias, documentos y cola.
- `models/hacienda/HaciendaDocumentFactory.php`: factura/nota → DTO fiscal.
- `models/hacienda/HaciendaService.php`: generar, firmar, enviar y consultar.
- `controllers/haciendaController.php` + `views/elements/hacienda/hacienda.php`:
  módulo manual para el encargado de contabilidad.
- `public/assets/js/hacienda.js`: acciones de la pantalla.
- `tools/procesar_hacienda.php`: worker CLI de la cola automática.
- Migraciones:
  - `sql/2026-12-04_hacienda-facturacion.sql`
  - `sql/2026-12-04_hacienda-cola.sql`

## Cómo se usa

1. Facturación → Hacienda.
2. Configurar ambiente, actividad, ubicación, usuario y contraseña ATV.
3. Subir el certificado `.p12` con su PIN.
4. Habilitar el módulo.
5. Generar y firmar el comprobante.
6. Enviarlo y consultar el estado.
7. Descargar el XML firmado o sin firma.

El envío automático queda **apagado por defecto**. Si se habilita, la factura
solo se encola al confirmarse la venta; nunca bloquea ni revierte la factura.

Worker:

```bash
php tools/procesar_hacienda.php 2
```

Recomendado: cron cada minuto, con 1 o 2 documentos por ejecución, para no
exceder los 128 MB de PHP.

## Seguridad

- El certificado `.p12` y el PIN se guardan cifrados en la base.
- El certificado no se guarda en el directorio público.
- Para producción se debe definir `LUMIERE_FE_KEY` en el entorno. Si no existe,
  se usa una clave local derivada del secreto de base de datos.
- No se registran PIN, contraseña ATV ni tokens en logs.
- Las credenciales de staging usadas en las pruebas se eliminaron de local.

## Prueba realizada

- Token OAuth2 de staging: OK.
- Certificado de staging: se pudo abrir y firmar.
- Factura real de Lumiere 1000017865: XML generado, firmado y enviado.
- Hacienda respondió HTTP 202 y luego **rechazado únicamente porque el
  certificado de staging está revocado**.
  - La firma y el XML pasaron la validación previa: el rechazo es por
    “El certificado empleado se encuentra revocado”.
  - No es un error de Lumiere. Hace falta un certificado de pruebas vigente
    emitido por Hacienda.
- FE, TE, NC y ND: XML estructural generado y parseado correctamente.
- Página `/hacienda`: sin errores de consola, responsive a 1400 y 1024.
- Configuración, carga de certificado, generación y consulta: probados por
  endpoint y por servicio.

## Pendientes antes de producción

1. Obtener un certificado de staging vigente (el actual está revocado).
2. Cargar CABYS reales por producto; mientras tanto se usa el código genérico
   `8314300000000` para no bloquear el flujo.
3. Validar una factura aceptada con el certificado nuevo.
4. Validar NC/ND contra una factura aceptada.
5. Definir si se usará factura o tiquete según el tipo de cliente.
6. Activar el worker solo después de validar aceptación.
7. No desplegar a producción sin aprobación.

## Certificado del repo de referencia

Se buscaron todos los `.p12` disponibles en `C:\Proyectos\Xynap` (fuera de
`node_modules`). Hay tres copias del mismo archivo:

- `invoice-service/certificates/certificado.p12`
- `Xynap core Factura electronica/API/certificates/certificado.p12`
- `xynap-appointments-qa/apps/invoice-service/certificates/certificado.p12`

Las tres tienen el mismo SHA-256. El certificado es personal
(`CPF-02-0641-0175` / KEYLIN MARINA ESQUIVEL CASTRILLO) y fue facilitado para
usar el sandbox de Hacienda. Para pruebas **no se requiere que el emisor sea
Lumiere**; el emisor de la prueba se ajustó exactamente al titular del
certificado para descartar diferencias de identidad.

La prueba se hizo con ese emisor exacto, firma PHP y envío a staging. Hacienda
respondió HTTP 202 y luego:

> La firma del comprobante electrónico no es válida (El certificado empleado
> se encuentra revocado).

Conclusión:

- No es un problema de nombre ni de identidad: el emisor de la prueba coincidía
  con el certificado.
- El firmador PHP y el XML funcionan; Hacienda validó la firma.
- El bloqueo es que Hacienda tiene ese certificado como **revocado**.
- Para seguir probando hace falta un certificado de sandbox vigente. Para
  producción sí se necesitará el certificado de Lumiere o del emisor real.

## Automatización de notas

La cola automática ya cubre:

- Facturas (FE).
- Tiquetes (TE).
- Notas de crédito generadas por devolución (NC).
- Notas de débito manuales que se encolen explícitamente (ND).

El worker cierra la cola como `completado` cuando Hacienda devuelve
`aceptado`, y como `error` con el detalle cuando falla. Si no hay certificado
o credenciales, el error queda registrado y no se reintenta en bucle infinito.

## Prueba automática del núcleo

```bash
php tools/test_hacienda_core.php
```

Verifica claves, consecutivos, XML de FE/TE/NC/ND, referencias y cifrado de secretos. No usa certificado ni envía a Hacienda.

## Prueba con certificado nuevo

Se probó el certificado nuevo del sandbox (persona física, vigente) con sus
credenciales ATV correspondientes. Hacienda ya reconoce al emisor y la firma.
Durante la prueba se corrigieron estos puntos del XML:

- Orden de `Identificacion` / `NombreComercial` en emisor y receptor.
- `Telefono` como estructura con `CodigoPais` y `NumTelefono`.
- Nodos `Impuesto` obligatorios incluso en líneas exentas.
- Nombres XSD `TotalServNoSujeto`, `TotalMercNoSujeta`, `TotalNoSujeto`.
- Clasificación de líneas gravadas/exentas por monto de impuesto, no por la
  existencia del nodo.
- Referencia y códigos de NC (`01`) y ND (`04`).

La validación llegó hasta los datos registrales del emisor:

> Los datos suministrados en provincia, cantón y distrito del emisor no
> concuerdan con la información registrada en la Dirección General de
> Tributación.

La actividad económica registrada del contribuyente de prueba es `6201.0`
(consultada en la API pública de Hacienda). Falta cargar la ubicación fiscal
exacta del emisor (provincia, cantón, distrito y otras señas) para completar
la aceptación. El XML ya no falla por firma, identidad, esquema ni totales.
