# Paridad por secciones (fuera de Facturar)

Regla vigente: **Facturar** debe ser idéntico al legacy. Las demás secciones pueden
tener diseño libre, pero **deben conservar los mismos flujos, botones y acciones**.
La app anterior (`/dashboard`) sigue disponible como referencia y respaldo; no se
retira hasta que el usuario apruebe cada sección.

## Estado

| Sección | Acciones legacy | Estado SPA |
|---|---|---|
| Clientes | Lista/búsqueda/paginación compartida (`clientes-tabla`), Nuevo, Editar, Eliminar lógico | ✅ La vista legacy ya monta el mismo componente Lumi; el SPA usa la misma tabla y los endpoints `addNewClient`/`updateClienteById`/`deleteCliente`. Flujo equivalente verificado por comparación y smoke. |
| Productos | Lista/búsqueda (`productos-tabla`), Nuevo, Editar, imágenes, Imprimir etiquetas y **Traslado** | ✅ **Traslado agregado**: botón en la cabecera y modal con pestañas Lista/Crear usando los mismos endpoints (`gettraslado`, `getTrasladobyId`, `acceptTraslado`, `cancelarTraslado`, `devolucionTrasladoBtn`, `insertTraslado`, `getproductTraslado`); nueva API `tiendas.json`. Verificado: lista, pestañas, selector de tienda y agregar producto por código. No se creó un traslado real para no alterar inventario de otra tienda. |
| Usuarios | Lista (`usuarios-tabla`), Nuevo, Editar, Deshabilitar, link de contraseña | ✅ Verificado con usuario de prueba: crear (usuario y link generados), editar, generar link y deshabilitar (estado 3, sale de la lista). Datos de prueba limpiados. Cambio de contraseña propio (menú de perfil legacy) queda pendiente de revisar a nivel de shell. |
| Admin (General/Gastos/Categorías/Descuentos/Lote/Ofertas) | Formularios, tablas y CRUD de cada pestaña | ✅ **Ofertas** igualada al legacy: búsqueda de producto por código + tabla de productos (ya no códigos a mano), carga de productos al editar vía `getofertasbyid`, alta/baja/edición verificadas y limpiadas. General y Gastos revisados: mismos campos y acciones (guardar, agregar/quitar línea, recargar). Categorías, tallas, descuentos y lote en smoke sin errores. |
| Roles | Matriz de permisos, Nuevo rol, Guardar | ✅ Verificado: Administrador 54/54, Cajero 18, guardado sin cambios netos, validación de nuevo rol. BD intacta. |
| Dashboard | Gráfico de productos más vendidos y ventas de la semana (2 canvases legacy) | ✅ Verificado: SPA usa los mismos endpoints y muestra los mismos datos (top suma 59, semana 33) en tarjetas + dona + barras (diseño libre). Legacy con 2 gráficos sin errores. |
| Stock y Precios | Búsqueda, inactivos, sugerido, guardar stock/precios y actualización rápida de stock/mínimo | ✅ Verificado: calcular sugerido, guardar precios/stock y botones rápidos **+ Stock / + Min. Stock** (con modal propio en vez de prompt nativo, diseño libre) actualizan sin cambios netos en la prueba. |
| Impresión de etiquetas | Seleccionar productos desde la lista, cargar cola, cantidades, Nueva cola y PDF | ✅ Verificado: el botón de imprimir de la tabla de Productos agrega el producto a la cola compartida; la página de etiquetas tiene **Cargar productos seleccionados**, cantidades, quitar, nueva cola y Generar PDF (mismo endpoint `etiquetasPDF`). Cola cargada correctamente en prueba. |
| Reportes | Selector de 4 reportes, fechas, método de pago, HTML, PDF, Excel del detalle y detalle de factura | ✅ Verificado: los 4 reportes generan HTML, PDF/Excel y el **detalle de factura dentro del reporte detallado** abre ahora sin Bootstrap/jQuery (puente propio en el iframe, mismo endpoint `searchFacByNumberGeneral`). Sin errores. |
| Historial de logs | Filtros (fechas, acción, módulo, usuario, por página), tabla y paginación | ✅ Verificado: filtros equivalentes, primeras 20 filas, filtro por acción y “Cargar más” (20 → 40). Se agregó **Ir arriba** como en legacy. Sin errores. |

## Próximo

1. Usuarios: comparar modales/acciones y probar CRUD.
2. Admin y Roles.
3. Dashboard, Stock, Etiquetas, Reportes e Historial.
4. Aprobación por sección y retiro del legacy correspondiente.
