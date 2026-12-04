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
  - `sql/2026-12-04_cabys-catalogo-manual.sql`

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

En la copia local quedaron asignados los **14.760 productos** (incluyendo inactivos);
22 sin categoría se resolvieron por descripción y corrección manual.

La asignación es revisable. No se ejecutó masivamente en las pruebas para no
modificar los 4.532 productos de la copia local sin revisión.

## Catálogo CABYS: consulta, validación y extras

La pantalla **Facturación → Hacienda → Catálogo CABYS** permite:

- Buscar directamente en la API pública de Hacienda.
- Validar un código de 13 dígitos antes de guardarlo.
- Ver la descripción y la tarifa IVA que devuelve Hacienda.
- Agregar códigos extra al catálogo, aunque no estén en los sugeridos.
- Eliminar los códigos manuales que ya no se usen.

La validación se hace contra:

```text
https://api.hacienda.go.cr/fe/cabys?codigo=<codigo>
```

La búsqueda se hace contra:

```text
https://api.hacienda.go.cr/fe/cabys?q=<texto>
```

No requiere autenticación. Si el código no existe, el sistema no lo deja
agregar y muestra el error de Hacienda.

### Productos nuevos

El formulario de **Inventario → Nuevo producto** y el de edición ya incluyen
el campo CABYS. Si se escribe un código, se valida contra Hacienda antes de
guardar el producto.

### Productos existentes

Para los productos ya creados hay tres caminos:

1. **Asignar sugeridos** a los que no tengan CABYS, con vista previa.
2. **Buscar y validar** un código en el catálogo y asignarlo manualmente.
3. Revisar los que queden pendientes y corregirlos.

Cada producto debe terminar con **un** CABYS. El catálogo puede tener varios
códigos parecidos (por ejemplo, blusa, blusa escolar, blusa n.c.p.); el sistema
elige uno probable y el usuario decide si es correcto.

### ¿Cómo lo hacen empresas con miles de productos?

Normalmente con un catálogo CABYS, una regla de asignación por categoría o
descripción, carga masiva desde el proveedor y revisión de excepciones. No se
escribe un CABYS por producto a mano si se puede evitar. La estrategia correcta
es:

- asignación sugerida masiva,
- revisión de los casos dudosos,
- corrección manual,
- validación contra Hacienda.

El sistema ya cubre los tres primeros pasos; la importación CSV masiva queda
como siguiente mejora si se necesita cargar un archivo externo.

## Modo de facturación y consecutivos

La configuración tiene un selector claro:

- **No usar factura electrónica:** las facturas siguen siendo internas y no
  consumen consecutivo fiscal.
- **Solo envío manual:** se generan y firman, pero el contador decide cuándo
  enviar.
- **Manual + automático:** además del envío manual, las facturas se encolan
  para que el worker las envíe.

### Configurar el punto de partida

En **Consecutivos** se ingresa únicamente el **último consecutivo usado**.
Si se pone `11`, la próxima será `12`; el sistema calcula el siguiente
automáticamente.

No permite retroceder ni reutilizar un consecutivo. Hay una secuencia
independiente por tipo (FE, TE, NC, ND), ambiente, sucursal y terminal.

Si se facturó por fuera después de usar el sistema, se actualiza el último
número externo. Si Hacienda rechaza por duplicado, se avanza el consecutivo y
se genera un comprobante nuevo; no se reintenta el mismo XML.

## Asignación CABYS

El catálogo incluye códigos para ropa, calzado, fajas, accesorios, joyería,
belleza y accesorios en general. La pantalla permite:

- Buscar en Hacienda por texto.
- Validar un código exacto antes de agregarlo.
- Agregar códigos extra al catálogo.
- Asignar por categoría de producto con vista previa.
- Asignar por descripción con vista previa.
- Asignar manualmente en el formulario del producto.

Cada producto lleva **un** CABYS. El catálogo puede tener varias alternativas
para una misma categoría (por ejemplo, blusa normal, escolar o n.c.p.); la
asignación automática es sugerida y revisable.

Para miles de productos se usan asignación por categoría, sugerencias masivas
y revisión de excepciones; no se escriben uno por uno. La importación CSV
masiva queda como siguiente mejora.

## Permisos por rol

La pantalla **Permisos de Rol** incluye categorías separadas:

- **Hacienda / Facturación electrónica:** ver módulo, configurar emisor y
  certificado, generar/enviar/consultar, CABYS y consecutivos.
- **Correo:** configurar y probar correo.
- **Notas:** ver y emitir/anular notas.
- **Compras:** ver módulo y registrar compras/proveedores.

La regla central está en `config/Permissions.php`:

- `Permissions::isAdmin()` reconoce al rol Administrador por id, nombre o
  bandera `ADMIN`.
- `Permissions::can($permiso)` devuelve `true` para Administrador aunque el
  permiso sea nuevo y todavía no exista en el JSON guardado.
- Los controladores nuevos deben usar `Permissions::can()`.
- En la pantalla, el rol Administrador muestra todos los switches activos y
  bloqueados; no se puede guardar una restricción para ese rol.

Los roles anteriores que solo tienen `hacienda_modulo` conservan acceso
completo por compatibilidad. Los roles nuevos pueden recibir permisos
granulares. El rol Administrador sigue teniendo acceso total.

## Interfaz de Hacienda

La pantalla de Hacienda está separada en pestañas para no mezclar configuración,
emisión y catálogos:

- **Configuración:** emisor, certificado, modo y credenciales.
- **Consecutivos:** último número usado por tipo.
- **Generar comprobante:** XML fiscal de una factura o nota ya registrada.
- **Documentos:** estado, envío, consulta, correo y PDF.
- **CABYS:** asignación pendiente, asignación por categoría, alta/validación y
  catálogo completo.
- **Correo:** SMTP, prueba obligatoria, adjuntos y envío automático.
- **Guía:** explicación operativa.

Provincia, cantón y distrito son selects encadenados que usan
`public/assets/data/cr-locations.json`, copiado en local para no depender de
una API en cada carga. El barrio y las otras señas siguen siendo texto libre.

## Correo y PDF

El módulo ya tiene configuración SMTP y envío de comprobantes:

- Servidor, puerto y seguridad TLS/SSL.
- Usuario y contraseña cifrada.
- Remitente y nombre visible (Lumiere).
- Reply-To.
- Correo de prueba.
- Adjuntar XML.
- Adjuntar PDF.
- Enviar automáticamente al aceptar Hacienda.

El envío no se puede habilitar sin un test exitoso. Si se cambia el servidor, el
usuario, el remitente o la contraseña, la validación se reinicia.

El PDF se genera con Dompdf a partir de la factura y se adjunta solo si está
configurado. El correo se puede enviar manualmente desde cada documento o de
forma automática al pasar a aceptado. Los documentos con envío fallido guardan
el error para reintentar.

La configuración local se probó contra SMTP2GO con un correo real. Las
credenciales no están en el repositorio.

## Guía integrada

En la pantalla de Hacienda hay un botón **Guía** que abre
`/hacienda/guia` con:

- Modos de operación.
- Orden de configuración.
- Consecutivos y conflictos por facturación externa.
- CABYS.
- Correo y PDF.
- Errores frecuentes.
- Reglas de oro.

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

## Estado local después de las últimas pruebas

- **CABYS:** 14.760 de 14.760 productos con código asignado en la copia local.
- **Catálogo CABYS:** 28 códigos reales, ampliable con validación de Hacienda.
- **Correo:** configuración SMTP2GO guardada, test real exitoso y validación activa.
- **Envío automático:** disponible y apagado por defecto; se activa en la pantalla.
- **Adjuntos:** XML y PDF opcionales; probados con un correo real.
- **PDF:** generado con Dompdf y descargable desde el documento.
- **Guía:** disponible en `/hacienda/guia`.
- **Secretos:** la contraseña SMTP está cifrada en la base; no está en el repositorio.
- **Producción:** intacta; no se desplegó nada.

## Pendientes antes de producción

1. Revisar los CABYS asignados y que el IVA de cada producto coincida con el CABYS.
2. Cargar los datos y el certificado de producción del emisor real.
3. Probar con una factura real de Lumiere, no con datos temporalmente ajustados.
4. Definir cuándo se emite factura y cuándo tiquete según el cliente.
5. Definir el consecutivo inicial de producción y activar el worker.
6. Implementar QR en el PDF si se requiere para la entrega al cliente.
7. Verificar SPF/DKIM/DMARC del remitente antes de envíos masivos.
8. No desplegar a producción sin aprobación explícita.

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
