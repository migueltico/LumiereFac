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
  - `sql/2026-12-04_hacienda-config-cabys.sql`

## Configuración independiente del emisor

La pantalla **Facturación → Hacienda** no está atada a Lumiere. Ahí se configuran:

- Razón social y cédula del emisor.
- Tipo de identificación (física, jurídica, DIMEX, NITE).
- Nombre comercial.
- Teléfono y correo.
- Actividad económica.
- Provincia, cantón, distrito, barrio y otras señas.
- Ambiente de pruebas o producción.
- Usuario y contraseña ATV.
- Certificado `.p12` y PIN.
- Envío manual o automático.

El módulo usa esos datos para el emisor. Los datos generales de la tienda solo
sirven como respaldo si algún campo fiscal está vacío.

## CABYS sugeridos

Se cargaron códigos reales del catálogo CABYS de Hacienda para este tipo de
tienda, no códigos inventados. El catálogo incluye:

- Blusas, camisetas, camisas.
- Pantalones, faldas, vestidos.
- Fajas, faja braga, faja sostén y corsés.
- Cinturones, bolsos, carteras, gorras y bufandas.
- Calzado y calzado tipo tenis.
- Prendas y accesorios de vestir en general.

**Un producto lleva un código CABYS.** El catálogo puede tener varios códigos
para una misma categoría (por ejemplo, blusa normal, blusa escolar o blusa
n.c.p.); el sistema sugiere el más probable y el usuario puede corregirlo.

La pantalla tiene:

- **Vista previa**: muestra qué código sugeriría a cada producto sin modificar
  nada.
- **Asignar sugeridos**: asigna los códigos a productos que no tengan CABYS.

La asignación es revisable. No se ejecutó masivamente en las pruebas para no
modificar los 4.532 productos de la copia local sin revisión.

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

## Resultado final en staging

Con el certificado nuevo y las credenciales ATV correctas, usando los datos
registrales reales del emisor (tomados del RUT), Hacienda aceptó los cuatro
comprobantes:

| Tipo | Estado | Clave |
|---|---|---|
| Factura electrónica | **aceptado** | `50604122600020667069200100001010000000701107028406` |
| Tiquete electrónico | **aceptado** | `50604122600020667069200100001040000000501176970191` |
| Nota de crédito | **aceptado** | `50604122600020667069200100001030000000701162103435` |
| Nota de débito | **aceptado** | `50604122600020667069200100001020000000701140317332` |

Los cuatro son de sandbox y no tienen validez fiscal.

### Por qué se necesitan los datos reales del emisor

Aunque sea sandbox, Hacienda valida el comprobante contra el padrón del
contribuyente autenticado. No basta con firmar: debe coincidir el emisor, la
actividad económica y el domicilio fiscal. Con datos aleatorios Hacienda
responde con errores como:

- `-37` provincia/cantón/distrito no concuerdan con el padrón.
- `-407` código de actividad no registrado para el contribuyente.
- `-16` envío extemporáneo.

Por eso se usaron los datos del RUT: Alajuela, Grecia, Puente de Piedra,
actividad `6201.0` y la dirección registrada.

### Correcciones de XML que salieron de la prueba

- Orden de `Identificacion` / `NombreComercial` en emisor y receptor.
- `Telefono` como estructura `CodigoPais` / `NumTelefono`.
- Nodo `Impuesto` obligatorio incluso en líneas exentas.
- Nombres XSD `TotalServNoSujeto`, `TotalMercNoSujeta`, `TotalNoSujeto`.
- Clasificación de líneas gravadas/exentas por monto de impuesto.
- CABYS de prueba con tarifa 13% y totales de factura/IVA cuadrados.
- Códigos de referencia NC `01` y ND `04`.
- La nota debe usar el mismo receptor que la factura original; ahora el sistema
  lo valida antes de firmar.

### Seguridad

- El `.p12`, el PIN y las credenciales se usaron solo en local.
- No se guardaron en el repositorio ni en logs.
- Los datos temporales de la prueba se restauraron y se eliminaron.
- No se tocó producción.

## Pendientes antes de producción

1. Cargar el CABYS real de cada producto; el código genérico es solo para pruebas.
2. Emitir el certificado de producción del emisor real; el certificado actual es personal de sandbox.
3. Probar con una factura real de Lumiere, no con datos temporalmente ajustados.
4. Definir cuándo se emite factura y cuándo tiquete según el cliente.
5. Activar el worker y el envío automático después de validar en producción.
6. Agregar PDF/QR y envío por correo como siguientes mejoras.
7. No desplegar a producción sin aprobación.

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
