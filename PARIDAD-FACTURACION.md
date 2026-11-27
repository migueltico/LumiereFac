# Paridad de Facturación (SPA Lumi vs app anterior)

Regla de esta etapa: la app anterior (`/dashboard`) es la **referencia de flujo**.
Cada pantalla Lumi debe replicar las mismas acciones, botones y comportamiento;
solo se permiten mejoras visuales mínimas. El legacy **no se retira** hasta que
el usuario apruebe cada sección.

Validación por pantalla: captura legacy + captura SPA, mismas acciones y datos,
consola limpia (`LUMI_COLLECT_ERRORS=1`) y suite Lumi.

## Estado

| Pantalla | Flujo legacy | Estado SPA Lumi |
|---|---|---|
| **Facturas Pendientes** | Tabla con indicadores Pago (Envío)/Estado; botón ₡ (ver productos si envío sin pagar), botón Ver productos siempre, botón ✓ (cambiar estado si envío pagado); modal de productos con columnas #ID/Cantidad/Descripción/IVA/Talla/Precio/Descuento/Total | ✅ **Igualada y verificada** (ronda 1). Mismas columnas, indicadores y 3 acciones; `changeStateFac` probado con factura real, recargó lista y actualizó estado. |
| Cajas | Tarjetas por estado (pendiente/abierta/cerrada), abrir/cerrar/ver estado, cajas del último mes | ✅ **Igualado y verificado**: abrir caja, abrir caja existente, cerrar con totales sistema/contados y diferencia (incluyendo caja base), cajas del último mes. Flujo probado con caja de prueba y limpiado. |
| Historial de Facturas | Filtro de fechas, filas del día con detalle de productos/abonos | ✅ Verificado: filtros por fecha, listado del día y detalle con productos, totales y abonos (diseño libre). |
| Reimpresión de facturas | Búsqueda por # (vacío = últimas 100 del usuario) e impresión de copia | ✅ Igualado: usa los mismos endpoints (searchFacByNumber y eprintFact), lista y botón IMPRIMIR COPIA FAC# como el legacy. |
| Apartados | Se crean desde POS y se abonan desde el POS; listado de pendientes | ✅ Listado con saldos, detalle de productos/abonos y acciones equivalentes (creación y abono ya vienen del POS). Verificado. |
| POS / Facturar | Búsqueda de productos (modal), cliente (modal), carrito, descuentos, tipo Local/Envío/Apartado, pagos y multipago (modal), cambio/devoluciones, envío, cierre, impresión | ⏳ **En progreso (ronda POS 1)**: reconstruida la pantalla con la misma estructura, campos, botones, tabla, total, modales de producto/cliente (con alta rápida), modal de pago con multipago y tarjetas extra, envío, descuentos, reimpresión y formatos del legacy. Completado también **cambio/devoluciones y saldo** (devolución aplicada, saldo consultado y aplicado al total/pago igual que el legacy). Completado también **abono de apartados existentes desde el POS** (switch Abono, selector de apartados del cliente, modal con productos y métodos de pago, comprobante). Completado también **ofertas automáticas** (descuento, prefijo de oferta, límite de cantidad y usos) y venta completa validada con factura real. Pendiente solo la validación milimétrica contra la referencia final del usuario. |

## Checklist para aprobar cada pantalla

- [ ] Mismas columnas/indicadores y botones que la app anterior.
- [ ] Mismas acciones y mismo orden del flujo (modales, confirmaciones, impresión).
- [ ] Captura lado a lado legacy vs SPA.
- [ ] Suite Lumi 175/175.
- [ ] Aprobación explícita del usuario antes de retirar el legacy de esa sección.

## Siguiente

1. POS: inventario de pasos legacy (modales de producto/cliente/pago, tipos de venta, multipago, devoluciones) y reconstrucción 1:1.
2. Cajas e Historial.
3. Reimpresión y Apartados.
4. Secciones fuera de Facturación en el mismo esquema.







## Comparación fina SPA vs legacy (ronda 14)

Se compararon capturas al mismo viewport (1600x1200): estado vacío y con producto.
Imagen comparativa: `E:\Lumiere\backups\lumi\pos-comparativa-r14.png`.

Ajustes aplicados:

- Al agregar producto ya **no aparece un aviso que empuje el layout** (el legacy no lo muestra).
- El código escaneado **permanece en el input** después de agregar, como en legacy.
- Se agregaron los ids legacy `PrintFactBtn` y `rePrintFactBtn` a los botones FACTURAR y Reimprimir.

Diferencias restantes conocidas:

- El shell (barra superior y menú lateral) es el nuevo diseño; el legacy tiene otro ancho de menú y altura de topbar. El contenido interno (campos, total, búsqueda, tabla, footer) conserva orden, tamaños y acciones.
- Pendiente la imagen de referencia del usuario para cualquier ajuste milimétrico adicional.

### Ronda 15 · modal de pago

Comparado el modal de pago legacy (`FacSendModal`) vs SPA con cliente Genérico y producto:

- Modal SPA ajustado a **800 px** de ancho, como el legacy.
- Botón **Añadir mas tarjetas +** movido **arriba** de la primera tarjeta, en el mismo orden que legacy.
- Mismos campos: habilitar selección múltiple, Efectivo/Monto, Tarjeta/últimos 4/monto, Banco/Referencia/Monto, Imprimir, Generar Venta, Cerrar.
- Imagen comparativa de 3 estados (vacío, con producto, modal de pago): `E:\Lumiere\backups\lumi\pos-comparativa-r15.png`.

### Ronda 16 · modal Reimprimir Fac

Se comparó el modal legacy (`reimprimirModal`) vs SPA:

- Modal SPA a **1120 px** como el legacy.
- Se restauró el acordeón: al hacer clic en una factura se despliega el detalle (montos, productos y botón verde **IMPRIMIR COPIA FAC#...**), sin depender de Bootstrap.
- Se dieron estilos a las tarjetas, alerta de montos, tabla y botón de copia, porque el HTML viene del servidor con clases legacy.
- Footer `Cerrar` alineado a la izquierda como el legacy.
- Verificado abrir/cerrar acordeón y visibilidad del botón de copia; sin errores de consola.
- Capturas: `pos-spa-reprint-r16b.png` y `pos-spa-reprint-expand-r16.png`.

### Ronda 17 · modales de búsqueda producto/cliente

- Ambos modales abren **vacíos**, igual que legacy (antes el SPA precargaba resultados).
- Ancho **800 px** para ambos (legacy usa `modal-lg`) y footer alineado a la izquierda.
- La búsqueda por descripción/código y la selección siguen funcionando: 20 tarjetas al buscar "jeans", sin errores de consola.
- Capturas: `pos-spa-buscarprod-r17b.png` (vacío), `pos-spa-buscarprod-results-r17.png` (resultados) y `pos-spa-buscarcli-r17.png`.

### Ronda 18 · modal Nuevo cliente

- Título cambiado a **"Nuevo cliente"** (antes "Agregar Nuevo Cliente"), igual que legacy.
- Ancho ajustado a ~500 px.
- Marcas rojas de obligatorio (*) en **Nombre** y **Teléfono**, como el legacy.
- Mismos campos (Nombre, Cédula, Teléfono, Correo, Dirección, Dirección 2), botones Cancelar/Agregar y validaciones.
- Captura: `pos-spa-nuevocliente-r18b.png`.

### Ronda 19 · paneles Envio / Apartado / Cambios

- Se eliminó el bloqueo del SPA al cambiar a **Envio/Apartado sin cliente**: el legacy deja cambiar el tipo y valida al facturar. La validación de cliente no genérico se movió a **FACTURAR**.
- Se agregaron los ids legacy `precioEnvioWrapper`, `precioEnvio` y `apartadosSelect`.
- Verificado: al pulsar Envio aparece Precio Envío con 0.00; al pulsar Apartado aparece el switch **Abono** (y el selector de apartados al activarlo).
- Panel de **Cambio o devoluciones** comparado: misma estructura visible (Devoluciones, campo # factura, reset); etiquetas de Saldo Actual/Nuevo Saldo se muestran al consultar factura, como legacy.
- Sin errores de consola.

### Ronda 21 · modal Devoluciones/Cambios

- El modal abre con la misma estructura inicial que legacy: búsqueda de factura, resumen **Fecha Venta / Saldo / Fecha Max. Devol.**, encabezados de productos (Código, Descripción, Cant, Precio, Desc., IVA, Total, Cant. Cambio, Seleccionar, Monto) y línea **Total Nuevo Saldo**.
- Ancho ajustado a **800 px** como el legacy.
- Al consultar una factura se cargan sus productos y se permite marcar devoluciones; el total nuevo saldo se calcula con lo seleccionado.
- Captura: `pos-spa-devol-r21b.png`. Sin errores de consola.

### Ronda 22 · venta completa de regresión

Prueba end-to-end por el SPA (producto real, cliente Genérico, pago efectivo):

- Producto agregado por código, cliente Genérico seleccionado y modal de pago abierto.
- **Generar Venta** respondió correctamente: factura de prueba creada (consecutivo 1000017752, total ₡6.900, caja 2217), stock 12 → 11 y recibo generado sin errores de consola.
- Datos de prueba limpiados: factura, detalle y pagos eliminados; stock restaurado a 12; consecutivo restaurado a 1000017751.
- Facturas reales 1000017750 y 1000017751 intactas.
