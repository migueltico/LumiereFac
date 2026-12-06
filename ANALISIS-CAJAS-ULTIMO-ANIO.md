# Análisis de cajas — últimos 12 meses

## Fuente

- Base de producción descargada el 2026-12-04.
- Archivo: `E:\Lumiere\backups\prod\maindb-20261204-033904.sql.gz`.
- Restaurada en el MySQL local `maindb`.
- Respaldo de la base local anterior: `E:\Lumiere\backups\local-maindb-20261203-213950.sql.gz`.
- Periodo analizado: cajas con `fecha_init` entre `2025-12-03` y `2026-12-03`.
- No se modificó ningún dato de producción.

## Volumen

| Indicador | Valor |
|---|---:|
| Cajas en el periodo | 338 |
| Cajas con comentario | 317 |
| Cajas con diferencia distinta de cero | 116 |
| Diferencias negativas (faltante) | 77 |
| Diferencias positivas (sobrante) | 39 |
| Suma de faltantes | ₡515.464,45 |
| Suma de sobrantes | ₡196.085,19 |
| Suma neta | −₡319.379,26 |
| Diferencia absoluta acumulada | ₡711.549,64 |

El 34 % de las cajas cerradas en el año tuvo alguna diferencia. No todas las diferencias tienen una explicación útil.

## Calidad de los comentarios

- 317 comentarios, pero **83** contienen una explicación real.
- **60 de las 116 diferencias (51,7 %)** no tienen una razón útil:
  - 59 comentarios solo tienen el patrón “vale … caja …”.
  - 1 diferencia no tiene comentario.
- La mayor parte de los comentarios son anotaciones de conteo de efectivo, por ejemplo:
  - `vale 40.000 caja 29090`
  - `VALE 50.000 CAJA 22090`
  - `CAJA 24.865 VALE 20.000`
- Ese formato no permite saber por qué se produjo la diferencia.

## Problemas identificados con más frecuencia

Las categorías pueden solaparse: un comentario puede mencionar correos y otro gasto.

| Categoría | Casos | Suma absoluta | Suma neta |
|---|---:|---:|---:|
| Correos / envíos | 18 | ₡119.445,00 | −₡110.095,00 |
| Factura duplicada o cobro doble | 6 | ₡167.330,00 | −₡167.330,00 |
| Gastos operativos/personales pagados de caja | 10 | ₡105.083,43 | −₡56.986,57 |
| Método de pago incorrecto (tarjeta/transferencia) | 5 | ₡37.800,00 | +₡14.000,00 |
| Devoluciones | 3 | ₡33.365,00 | −₡33.365,00 |
| Envío/SINPE | 6 | ₡33.885,00 | −₡33.885,00 |
| Caja abierta por error o accidente | 6 | ₡0,00 | ₡0,00 |
| Fecha incorrecta | 3 | ₡0,00 | ₡0,00 |
| Vuelto/menudo | 2 | ₡2.900,00 | +₡1.900,00 |
| Día no trabajado | 1 | ₡0,00 | ₡0,00 |

### 1. Correos: el problema más frecuente

18 comentarios mencionan correos/envíos. Es la causa individual más repetida.

Ejemplos reales, sin datos personales:

- `diferencia correos`
- `2450 correos`
- `diferencia por correos de CR`
- `Diferencia de 5215 por envío a correos`
- `DIFERENCIA LOS 4 ENVIOS DE CORREO DE COSTA RICA`

Patrón probable: se paga el envío con efectivo de la caja, pero ese egreso no queda registrado como movimiento de caja. El sistema espera más efectivo del que físicamente queda.

### 2. Facturas duplicadas/dobles: el problema más caro

6 casos, pero suman ₡167.330 de diferencia negativa. Es el mayor impacto monetario.

Ejemplos:

- `factura duplicada de 63.700`
- `factura doble sin querer`
- `se abonó doble a un apartado`
- `duplicado de factura #15279 por 22.400`

Esto ya está parcialmente atacado por las validaciones de idempotencia y transacciones implementadas, pero conviene reforzar la detección visual y de servidor.

### 3. Gastos operativos o personales pagados de caja

10 casos con ₡105.083 de movimiento absoluto:

- gasolina
- pollo
- cucharas
- canje de modelo
- boleta
- Uber
- almuerzo
- reposiciones

No hay un flujo formal de movimientos de caja. Se anota en el comentario, pero el sistema no lo descuenta del total esperado.

### 4. Método de pago inconsistente

5 casos: una factura se registra como transferencia pero se cobra con tarjeta, o al revés. No siempre produce diferencia, pero daña la conciliación por método de pago.

### 5. Cajas abiertas por error, fechas incorrectas o días sin trabajo

- 6 cajas abiertas por error/accidente.
- 3 fechas mal o del mes pasado.
- 1 día sin trabajar.

No mueven dinero, pero ensucian los reportes y obligan a corregir manualmente.

## Lectura del problema

El problema no es solo “la gente se equivoca al contar”. Hay tres causas estructurales:

1. **No existe un registro de movimientos de caja.** Los gastos de correos, gasolina, compras y devoluciones se pagan con efectivo, pero el sistema solo conoce facturas y recibos.
2. **El motivo de la diferencia no es un dato estructurado.** Es texto libre y muchas veces solo contiene el conteo de billetes.
3. **Los errores de captura no se previenen antes de cerrar.** Facturas duplicadas, método de pago equivocado y fechas incorrectas se corrigen después, cuando ya generaron una diferencia.

## Ajustes recomendados

### Prioridad alta

1. **Módulo de movimientos de caja**
   - Tabla `movimientos_caja`:
     - `idcaja`
     - `tipo` (ingreso/egreso)
     - `categoria` (correos, gasolina, compras, devolución, otros)
     - `monto`
     - `referencia`
     - `idusuario`
     - `fecha`
   - El total esperado de la caja debe incluir estos movimientos.
   - Especialmente importante para correos y gastos operativos.

2. **Detección de facturas y abonos duplicados**
   - Advertencia si en los últimos minutos existe otra factura del mismo cliente con el mismo total.
   - Token de idempotencia para abonos, igual que el de facturas.
   - Evitar que un doble clic o una segunda pestaña creen un cobro doble.

3. **Motivo obligatorio cuando hay diferencia**
   - Agregar `motivo_diferencia` con opciones:
     - Correos
     - Factura duplicada
     - Devolución
     - Método de pago
     - Gasto operativo
     - Vuelto
     - Otro
   - Si `ABS(diferencia) > 0.01`, el backend debe rechazar el cierre sin motivo.
   - Esto también permite reportes automáticos por causa.

### Prioridad media

4. **Conciliación por método de pago**
   - Mostrar en el cierre un resumen por efectivo, tarjeta y transferencia.
   - Validar que lo declarado coincida con las facturas antes de cerrar.
   - Alertar cuando una factura tenga métodos incompatibles.

5. **Protección al abrir caja**
   - Fecha por defecto: hoy en Costa Rica.
   - Permitir fechas anteriores solo con confirmación y motivo.
   - Permitir cancelar una caja vacía abierta por error, con auditoría.

6. **Reporte mensual de diferencias por motivo**
   - Ver evolución de correos, duplicados, gastos y errores de método.
   - Permite atacar la causa, no solo documentar el faltante.

## Conclusión

El problema más frecuente identificable son los **correos/envíos no registrados como movimiento de caja**. El más costoso son las **facturas duplicadas**. La causa transversal es que el sistema no tiene un lugar estructurado para registrar egresos de caja ni motivos de diferencia.

La primera mejora que yo implementaría es el módulo de movimientos de caja, empezando por correos y gastos operativos, junto con el motivo obligatorio de diferencia. Después reforzaría duplicados y conciliación de métodos de pago.

## Nota metodológica

- Clasificación por palabras clave y revisión manual de comentarios; algunas categorías se solapan.
- Los montos son los guardados en `cajas.diferencia`.
- La base local quedó con la copia de producción; la base anterior está respaldada.
