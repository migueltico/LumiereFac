<div class="wiki-page">
    <header class="wiki-hero">
        <span class="wiki-eyebrow"><i class="bi bi-star-fill"></i> Manual actualizado · Diciembre 2026</span>
        <h1>Guía de Lumiere</h1>
        <p>Todo lo que necesitás para vender, cobrar, entregar, apartar, devolver y usar saldos. Esta guía acompaña el rediseño de <strong>Facturar</strong> y reúne las funciones nuevas en un solo lugar.</p>

        <div class="wiki-meta">
            <span><i class="bi bi-clock-history"></i> Actualizada en diciembre 2026</span>
            <span><i class="bi bi-lightning-charge"></i> Incluye devoluciones, abonos, apartados y saldos</span>
            <span><i class="bi bi-shield-check"></i> Conserva el flujo de cobro conocido</span>
        </div>
    </header>

    <div class="wiki-layout">
        <aside class="wiki-nav" aria-label="Contenido de la guía">
            <p class="wiki-nav-title">Contenido</p>
            <a href="#novedades"><i class="bi bi-star-fill"></i> Novedades</a>
            <a href="#facturar"><i class="bi bi-receipt"></i> Facturar paso a paso</a>
            <a href="#pagos"><i class="bi bi-credit-card"></i> Formas de pago</a>
            <a href="#envio"><i class="bi bi-truck"></i> Envíos</a>
            <a href="#apartado"><i class="bi bi-bookmark-check"></i> Apartados y abonos</a>
            <a href="#entregas"><i class="bi bi-box-seam"></i> Entregas y pendientes</a>
            <a href="#devoluciones"><i class="bi bi-arrow-counterclockwise"></i> Devoluciones y saldo</a>
            <a href="#cajas"><i class="bi bi-cash-stack"></i> Cajas</a>
            <a href="#historial"><i class="bi bi-clock-history"></i> Historial</a>
            <a href="#admin"><i class="bi bi-gear"></i> Administración</a>
            <a href="#notas"><i class="bi bi-journal-text"></i> Notas</a>
            <a href="#impresion"><i class="bi bi-printer"></i> Impresión</a>
            <a href="#sistema"><i class="bi bi-grid"></i> Otros módulos</a>
        </aside>

        <main class="wiki-content">
            <section class="wiki-section" id="novedades">
                <h2><i class="bi bi-star-fill"></i> Lo nuevo en Facturar</h2>
                <p>El rediseño mantiene lo que ya conocés, pero deja las acciones importantes más a la vista y separa con claridad la venta, el pago y la entrega.</p>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3><i class="bi bi-plus-lg"></i> Nueva factura</h3><p>El botón ámbar de arriba a la izquierda limpia la pantalla para empezar otra venta sin perderte.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-percent"></i> Descuentos visibles</h3><p>La casilla ya viene habilitada y el selector muestra los descuentos disponibles desde el primer momento.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-cash-stack"></i> Total protagonista</h3><p>El total se adapta a montos grandes y muestra envío, descuento y saldo a favor de forma clara.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-truck"></i> Envíos con datos</h3><p>Persona, teléfono, dirección, referencia y notas se guardan y salen impresos después del pago.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-box-seam"></i> Entregas a mano</h3><p>Marcá enviado y registrá abonos desde el panel de Entregas, sin cambiar de sección.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-arrow-left-right"></i> Cambios con saldo a favor</h3><p>Al usar el saldo en una factura nueva, el resumen muestra el Total de la venta, el saldo aplicado y el Total a pagar. Si el saldo cubre todo, el monto a pagar queda en ₡0 y el efectivo en 0: no se cobra nada.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-arrow-left-right"></i> Devoluciones y saldo</h3><p>La devolución genera la nota de crédito y deja el saldo a favor listo para la próxima venta.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-calendar3"></i> Devoluciones a 3 semanas</h3><p>El plazo pasó a 21 días y es configurable. En apartados cuenta desde el último abono o desde el retiro marcado.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-bag-check"></i> Retiro del apartado</h3><p>El botón <strong>Marcar retirado</strong> fija la fecha desde la que corre la devolución.</p></div>
                    <div class="wiki-card"><h3><i class="bi bi-code-square"></i> Mensajes con tags</h3><p>Los mensajes del ticket aceptan tags como <code>[[dias_devolucion]]</code> y se actualizan solos.</p></div>
                </div>
            </section>

            <section class="wiki-section" id="facturar">
                <h2><i class="bi bi-receipt"></i> Facturar paso a paso</h2>
                <p>El orden recomendado para una venta normal:</p>
                <div class="wiki-steps">
                    <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Elegí el tipo de venta</h3><p><strong>Local</strong> para cobrar en tienda, <strong>Envío</strong> si hay entrega a domicilio o <strong>Apartado</strong> si el cliente paga por partes.</p></div></div>
                    <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Buscá el cliente</h3><p>Podés buscarlo por nombre o cédula. El cliente genérico sirve para una venta rápida de local; para envío o apartado usá el cliente real.</p></div></div>
                    <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Agregá productos</h3><p>Escaneá el código o buscalo con el buscador. La tabla muestra precio, descuento, stock y total de cada línea.</p></div></div>
                    <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Aplicá descuento si corresponde</h3><p>Marcá <strong>Aplicar descuento</strong>, elegí la opción y revisá el nuevo total. Si desmarcás la casilla, el descuento se quita.</p></div></div>
                    <div class="wiki-step"><span class="wiki-step-num">5</span><div><h3>Revisá y cobrá</h3><p>Presioná <strong>FACTURAR</strong>, revisá el resumen y confirmá. La factura se puede imprimir en el momento y queda disponible para reimprimir.</p></div></div>
                </div>
                <div class="wiki-callout"><i class="bi bi-lightbulb"></i><div>Si el cliente tiene saldo a favor, usá <strong>Cambio o devoluciones</strong> antes de cobrar. El saldo se descuenta del total y el resto se cobra con el método que elijas.</div></div>
            </section>

            <section class="wiki-section" id="pagos">
                <h2><i class="bi bi-credit-card"></i> Formas de pago</h2>
                <p>El cobro abre con <strong>Efectivo</strong> seleccionado. Si el pago se reparte, agregá otro método; solo se muestran los métodos activos. Cada método tiene su propio monto y también podés cambiar o quitar el método actual antes de revisar la venta.</p>
                <div class="wiki-badges">
                    <span class="wiki-badge blue"><i class="bi bi-cash"></i> Efectivo</span>
                    <span class="wiki-badge blue"><i class="bi bi-credit-card-2-front"></i> Tarjeta</span>
                    <span class="wiki-badge blue"><i class="bi bi-building"></i> Transferencia</span>
                    <span class="wiki-badge blue"><i class="bi bi-phone"></i> SINPE Móvil</span>
                </div>
                <table class="wiki-table">
                    <thead><tr><th>Modalidad de envío</th><th>Qué hace</th><th>Cuándo usarla</th></tr></thead>
                    <tbody>
                        <tr><td>Contado</td><td>Cobra el total en el momento de facturar.</td><td>Cuando el cliente paga antes de que salga el pedido.</td></tr>
                        <tr><td>Contra entrega</td><td>No registra pago inicial; la factura queda por cobrar.</td><td>Cuando el cliente paga al recibir el paquete.</td></tr>
                        <tr><td>Abono inicial</td><td>Registra una parte ahora y deja el saldo pendiente.</td><td>Cuando el cliente adelanta una parte del total.</td></tr>
                    </tbody>
                </table>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3>Agregar métodos</h3><p>Usá <strong>Agregar otro método de pago</strong> para sumar tarjeta, transferencia o SINPE. El método nuevo inicia en cero para que repartas el total.</p></div>
                    <div class="wiki-card"><h3>Cambiar o quitar</h3><p>Cada método activo tiene <strong>Cambiar</strong> para reemplazarlo y <strong>Quitar</strong> cuando hay más de uno. Si queda uno solo, el cobro vuelve al modo simple.</p></div>
                    <div class="wiki-card"><h3>Paga con y vuelto</h3><p>En efectivo indicás cuánto entrega el cliente. El sistema calcula el vuelto y lo muestra antes de confirmar la factura.</p></div>
                    <div class="wiki-card"><h3>Redondeo de pagos</h3><p>En Administración → Configuración del sistema se puede activar el redondeo de “Paga con” y definir el múltiplo.</p></div>
                    <div class="wiki-card"><h3>Varias tarjetas</h3><p>Dentro de Tarjeta, <strong>Agregar otra tarjeta</strong> permite dividir el monto entre varios plásticos.</p></div>
                </div>
                <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>En contra entrega el campo de pago se deshabilita para evitar mezclar cobros. Si el cliente adelanta dinero, elegí <strong>Abono inicial</strong>; si el abono cubre todo el total, usá <strong>Contado</strong>.</div></div>
            </section>

            <section class="wiki-section" id="envio">
            <h2><i class="bi bi-truck"></i> Envíos: del pedido a la entrega</h2>
            <p>Un envío no termina cuando se imprime la factura: hay que preparar el pedido, entregarlo y, si quedó saldo, cobrarlo. Esta sección explica el recorrido completo y cómo se relacionan los datos de envío con el pago.</p>

            <h3>1. Preparar el envío</h3>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Elegí Envío</h3><p>En <strong>Tipo de venta</strong> seleccioná <strong>Envío</strong>. Se abre el formulario de entrega y Facturar agrega el costo del envío al total.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Completá los datos de entrega</h3><p>Persona que recibe, teléfono, dirección, referencia y notas. La dirección es el dato más importante: sin dirección el envío no debería guardarse. El costo de envío es opcional y se suma al total de la factura.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Elegí la condición del envío</h3><p>En el modal de cobro, dentro de <strong>Condición del envío</strong>, elegí si se cobra ahora, al recibir o con un abono inicial. Esta decisión cambia el flujo posterior.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Revisá y confirmá</h3><p>En la revisión verificá los datos de entrega, el costo y el pago. Al confirmar se genera la factura y el pedido queda en la cola de entregas.</p></div></div>
            </div>

            <h3>2. Qué significa cada condición</h3>
            <table class="wiki-table">
                <thead><tr><th>Condición</th><th>Qué se cobra al facturar</th><th>Cómo queda la factura</th></tr></thead>
                <tbody>
                    <tr><td><strong>Contado</strong></td><td>El total completo, con el método de pago elegido.</td><td>Pagada, pendiente de preparar y entregar.</td></tr>
                    <tr><td><strong>Contra entrega</strong></td><td>Nada. El modal oculta los métodos porque el cobro se hace cuando el cliente recibe.</td><td>Pendiente de cobro y de entrega. No se puede marcar entregada hasta que esté pagada.</td></tr>
                    <tr><td><strong>Abono inicial</strong></td><td>Una parte del total. En un envío podés abonar cualquier monto mayor que cero y menor que el total; si cubre todo, el sistema te recomienda usar Contado.</td><td>Con saldo pendiente. El resto se cobra después en Entregas pendientes.</td></tr>
                </tbody>
            </table>
            <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>Si en Abono inicial cargás el total completo, el sistema te avisa y te recomienda usar <strong>Contado</strong>, para que no quede una factura marcada como abono sin saldo real.</div></div>

            <h3>3. Después de facturar</h3>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>Entregas pendientes</h3><p>El botón <strong>Entregas</strong> de Facturar abre el panel rápido con los envíos recientes, su saldo y sus acciones.</p></div>
                <div class="wiki-card"><h3>Marcar enviado</h3><p>Registra que el pedido salió del negocio. Sirve para seguimiento; no elimina una deuda pendiente.</p></div>
                <div class="wiki-card"><h3>Cobrar saldo</h3><p>Si el cliente paga todo lo que falta, abrí <strong>Cobrar saldo</strong>, elegí el método y registrá el cobro. El saldo queda en cero.</p></div>
                <div class="wiki-card"><h3>Abonar</h3><p>Si entrega una parte, usá <strong>Abonar</strong>. Se genera un recibo y el saldo baja, pero la factura sigue pendiente.</p></div>
            </div>

            <h3>4. Cerrar la entrega</h3>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Saldo en cero</h3><p>Contado ya está pagado; contra entrega y abono inicial deben quedar sin saldo después de <strong>Cobrar saldo</strong> o de uno o varios abonos.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Entregar</h3><p>En <strong>Entregas y pendientes</strong>, cuando la factura está pagada aparece el estado <strong>Listo para entregar</strong> y el botón <strong>Entregar</strong>. Ese botón cierra la factura como entregada.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Cancelar un envío impago</h3><p>Si el envío todavía no se pagó y se cancela, usá la acción de cancelar pendiente. El sistema devuelve el stock. No la uses si el pedido ya fue entregado o cobrado.</p></div></div>
            </div>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>No hay caja abierta</h3><p>Los abonos y cobros necesitan una caja abierta. Si no la hay, el sistema te muestra la opción de ir a Facturar o abrir caja.</p></div>
                <div class="wiki-card"><h3>Envío vencido</h3><p>Los pendientes que superan el plazo configurado pasan a <strong>Inconclusos</strong>. Se ocultan de la cola activa para no mezclarlos, pero podés reactivarlos si todavía corresponde gestionarlos.</p></div>
                <div class="wiki-card"><h3>Datos del envío</h3><p>La persona, dirección, referencia y notas salen impresas al final de la factura y de la copia. Revisalos antes de confirmar.</p></div>
                <div class="wiki-card"><h3>Cliente genérico</h3><p>Para un envío usá un cliente real con sus datos de contacto. El cliente genérico sirve para ventas rápidas de local, no para entregas a domicilio.</p></div>
            </div>
        </section>

<section class="wiki-section" id="apartado">
            <h2><i class="bi bi-bookmark-check"></i> Apartados y abonos</h2>
            <p>Un apartado reserva productos y permite pagarlos en varias veces. La factura queda abierta con un saldo pendiente, y cada pago posterior se registra como abono con su recibo.</p>

            <h3>1. Crear un apartado</h3>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Cliente real</h3><p>Buscá y seleccioná al cliente que va a pagar el apartado. No uses el cliente genérico: el saldo y los recibos deben quedar asociados a una persona concreta.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Tipo Apartado</h3><p>Elegí <strong>Apartado</strong> en Tipo de venta, agregá los productos y verificá precios, descuentos e IVA.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Primer abono</h3><p>En el cobro elegí el método y cargá el monto inicial. Debe cubrir al menos <strong>un tercio del total</strong>; el sistema lo redondea hacia arriba a la centena para el mínimo.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Confirmar</h3><p>Se genera la factura del apartado, el primer recibo y el saldo pendiente. La fecha límite se calcula con los días configurados para apartados.</p></div></div>
            </div>

            <h3>2. Seguir abonando</h3>
            <p>El apartado ya creado no se cobra de nuevo desde cero. Se abona sobre la misma factura:</p>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Entrá a Entregas y pendientes</h3><p>En Facturación abrí <strong>Entregas y pendientes</strong>. También podés consultar el estado desde el menú <strong>Apartados</strong>.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Filtrá Apartados</h3><p>En la página de pendientes elegí el filtro <strong>Solo apartados</strong> o <strong>Tipo: Apartado</strong>. Vas a ver total, abonado y saldo de cada uno.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Abonar</h3><p>Presioná <strong>Abonar</strong>, elegí efectivo, tarjeta, transferencia o SINPE y registrá el monto. Se genera un recibo nuevo; no se crea otra factura.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Repetir hasta completar</h3><p>Se pueden hacer varios abonos. Cuando la suma de recibos cubre el total, el apartado se cierra automáticamente.</p></div></div>
            </div>
            <div class="wiki-callout"><i class="bi bi-cash-stack"></i><div>Para abonar necesitás una caja abierta. Si la caja está cerrada, el botón cambia a <strong>Abonar en Facturar</strong> para que puedas abrirla y continuar. El abono no se registra si la caja se cerró en otra pestaña.</div></div>

            <h3>3. Estados y vencimiento</h3>
            <table class="wiki-table">
                <thead><tr><th>Estado</th><th>Qué significa</th><th>Qué podés hacer</th></tr></thead>
                <tbody>
                    <tr><td><strong>Abierto</strong></td><td>Todavía tiene saldo pendiente.</td><td>Registrar abonos, consultar recibos y ver el detalle.</td></tr>
                    <tr><td><strong>Pagado</strong></td><td>Los recibos cubren el total.</td><td>Consultar el historial; el apartado se cierra automáticamente.</td></tr>
                    <tr><td><strong>Vencido</strong></td><td>Pasó la fecha límite configurada y todavía tiene saldo.</td><td>Se puede consultar y regularizar; revisá el filtro <strong>Vencidos</strong> del menú Apartados.</td></tr>
                </tbody>
            </table>
            <p>El plazo se define en <strong>Administración → Configuración del sistema</strong> con los días de vigencia de apartado. Los pendientes que superan el plazo de inconclusos se separan de la cola activa para no mezclarlos con la operación diaria.</p>

            <h3>4. Marcar el retiro del apartado</h3>
            <p>Cuando el cliente se lleva el producto, abrí <strong>Facturación → Historial → Apartados</strong>, filtrá por <strong>Pagados</strong> y presioná <strong>Marcar retirado</strong>.</p>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>Qué registra</h3><p>La fecha y hora en que el cliente retiró. Después el apartado muestra el estado <strong>Retirado</strong> con su fecha, y el botón desaparece.</p></div>
                <div class="wiki-card"><h3>Para qué sirve</h3><p>Las tres semanas de devolución cuentan desde ese día. Si no se marca, el sistema usa el último abono como respaldo.</p></div>
            </div>
            <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>Solo se puede marcar cuando el apartado está pagado completo. Si todavía tiene saldo pendiente, el botón no aparece y el sistema rechaza la operación.</div></div>

            <h3>5. Abono no es lo mismo que saldo a favor</h3>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>Abono</h3><p>Es dinero que el cliente entrega ahora para pagar una factura pendiente. Se guarda en un recibo y reduce el saldo del apartado o del envío.</p></div>
                <div class="wiki-card"><h3>Saldo a favor</h3><p>Es un crédito que nace de una devolución de productos. No es dinero entregado por el cliente. Se usa para descontar una compra futura del mismo cliente.</p></div>
                <div class="wiki-card"><h3>Recibo</h3><p>Cada abono genera su comprobante. Podés revisar los recibos y el acumulado desde el detalle del apartado o del pendiente.</p></div>
                <div class="wiki-card"><h3>Dónde se ven</h3><p>El apartado muestra productos, abonado, saldo, recibos y fecha límite. El saldo a favor se consulta en <strong>Saldos a favor</strong> y en la cuenta del cliente.</p></div>
            </div>
        </section>

<section class="wiki-section" id="entregas">
            <h2><i class="bi bi-box-seam"></i> Entregas y pendientes</h2>
            <p>Este módulo reúne lo que falta cerrar: envíos por preparar, envíos por cobrar y apartados con saldo. Hay dos accesos y conviene conocer la diferencia.</p>

            <h3>Panel rápido desde Facturar</h3>
            <p>El botón <strong>Entregas</strong> de la barra de Facturar abre un panel con los envíos más recientes. Desde ahí podés:</p>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>Cobrar saldo</h3><p>Para contra entrega o cuando falta el pago completo. Abre el cobro con el saldo pendiente ya calculado; elegís el método y se genera el recibo.</p></div>
                <div class="wiki-card"><h3>Abonar</h3><p>Para pagos parciales. El saldo baja, pero el envío sigue pendiente hasta completar el pago y marcarlo entregado.</p></div>
                <div class="wiki-card"><h3>Marcar enviado</h3><p>Registra que el pedido salió del negocio. No sustituye el cobro ni la entrega final.</p></div>
                <div class="wiki-card"><h3>Estado del saldo</h3><p>La etiqueta <strong>Por cobrar</strong> indica que falta dinero; <strong>Pagada</strong> indica que ya se cubrió el total.</p></div>
            </div>

            <h3>Página completa de Entregas y pendientes</h3>
            <p>Desde el menú lateral entrás a una vista con estadísticas, filtros y dos pestañas:</p>
            <ul class="wiki-list">
                <li><strong>Activos:</strong> envíos y apartados que todavía requieren acción.</li>
                <li><strong>Inconclusos:</strong> pendientes que superaron el plazo configurado sin cerrarse. Se mantienen fuera de la cola diaria, pero se pueden reactivar si todavía hay que gestionarlos.</li>
            </ul>
            <p>Podés filtrar por situación —envíos listos, envíos por cobrar o solo apartados— y por tipo de factura. Las acciones cambian según el caso:</p>
            <table class="wiki-table">
                <thead><tr><th>Acción</th><th>Cuándo aparece</th><th>Qué hace</th></tr></thead>
                <tbody>
                    <tr><td><strong>Abonar</strong></td><td>En un apartado abierto, con caja abierta.</td><td>Registra un pago parcial o total y genera un recibo.</td></tr>
                    <tr><td><strong>Entregar</strong></td><td>En un envío pagado, con estado Listo para entregar.</td><td>Cierra la factura como entregada y la saca de la cola activa.</td></tr>
                    <tr><td><strong>Reactivar</strong></td><td>En un pendiente marcado Inconcluso.</td><td>Lo vuelve a incluir en la cola activa para gestionarlo.</td></tr>
                    <tr><td><strong>Cancelar</strong></td><td>En un envío impago, antes de entregar.</td><td>Cancela el pendiente y devuelve el stock de los productos.</td></tr>
                </tbody>
            </table>

            <h3>Orden recomendado para cerrar un envío</h3>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Facturar</h3><p>Cargá los datos y elegí la condición: contado, contra entrega o abono inicial.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Preparar</h3><p>Armá el pedido y usá <strong>Marcar enviado</strong> cuando salga del negocio.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Cobrar el saldo</h3><p>Si falta dinero, usá <strong>Cobrar saldo</strong> para el total pendiente o <strong>Abonar</strong> para una parte.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Entregar</h3><p>Cuando no quede saldo, marcá <strong>Entregar</strong> para cerrar la factura como entregada.</p></div></div>
            </div>
            <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>Una factura contra entrega no se puede marcar entregada mientras tenga saldo. Primero se cobra, después se entrega. Si el cobro se hace con tarjeta o transferencia, el comprobante queda asociado al recibo del abono.</div></div>
        </section>

<section class="wiki-section" id="devoluciones">
            <span id="cambios" aria-hidden="true"></span>
            <h2><i class="bi bi-arrow-counterclockwise"></i> Devoluciones y saldo a favor</h2>
            <p>Una devolución no devuelve efectivo automáticamente: devuelve el producto al stock y deja un <strong>saldo a favor</strong> para el mismo cliente. Ese saldo se puede usar en una compra posterior, siempre que esté vigente. El botón <strong>Cambio o devoluciones</strong> de Facturar reúne la búsqueda, el uso del saldo y el registro de la devolución.</p>

            <h3>1. Cómo hacer una devolución</h3>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Abrí Cambio o devoluciones</h3><p>En Facturar presioná el botón <strong>Cambio o devoluciones</strong>. Se abre el buscador de clientes y facturas.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Buscá al cliente o la factura</h3><p>Escribí el nombre, la cédula o el número de factura. El sistema muestra al cliente, sus facturas recientes y el saldo a favor disponible en cada una.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Registrá la devolución</h3><p>Presioná <strong>Registrar devolución</strong>, buscá la factura original y marcá los productos y cantidades que vuelven. El sistema calcula el monto a partir del detalle real de la factura, no del total que se escriba a mano.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Confirmá</h3><p>Al confirmar se actualiza el stock, se registra la devolución, se genera automáticamente la <strong>nota de crédito</strong> y el saldo queda disponible para el cliente.</p></div></div>
            </div>

            <h3>2. Reglas de la devolución</h3>
            <table class="wiki-table">
                <thead><tr><th>Tema</th><th>Cómo funciona</th></tr></thead>
                <tbody>
                    <tr><td><strong>Plazo</strong></td><td>La factura se puede devolver dentro de los días configurados en Administración. Por defecto son <strong>21 días</strong> (tres semanas). Si el plazo venció, el sistema no acepta la devolución.</td></tr>
                    <tr><td><strong>Plazo en apartados</strong></td><td>En un apartado el plazo no corre desde que se abrió, sino desde que el cliente terminó de pagar y retiró el producto. Si la tienda marcó el retiro, cuenta desde esa fecha; si no, desde el último abono.</td></tr>
                    <tr><td><strong>Productos</strong></td><td>Solo se pueden devolver productos que pertenecen a la factura. No se puede devolver una cantidad mayor a la facturada ni repetir unidades que ya fueron devueltas.</td></tr>
                    <tr><td><strong>Devoluciones parciales</strong></td><td>Podés devolver solo algunos productos o algunas unidades. El stock vuelve por la cantidad devuelta y el saldo se calcula proporcionalmente.</td></tr>
                    <tr><td><strong>Dinero</strong></td><td>La devolución no genera un reembolso en efectivo automático. Genera un saldo a favor del mismo cliente.</td></tr>
                    <tr><td><strong>Nota</strong></td><td>Se crea una nota de crédito como respaldo. Podés consultarla y reimprimirla desde <strong>Notas</strong>.</td></tr>
                    <tr><td><strong>Permisos</strong></td><td>El registro de devoluciones requiere permisos de Apartados/Cancelación. Si el botón no aparece o el sistema rechaza la operación, revisá el rol del usuario.</td></tr>
                </tbody>
            </table>
            <div class="wiki-callout"><i class="bi bi-exclamation-triangle"></i><div>La devolución afecta el stock y el saldo. Antes de confirmar, revisá la factura, los productos y las cantidades. Una devolución no se puede usar para cambiar el titular del saldo: el crédito queda para el cliente de la factura original.</div></div>

            <h3>3. Cómo usar el saldo a favor</h3>
            <p>El saldo a favor se aplica al facturar una nueva venta del mismo cliente. No se descuenta automáticamente: hay que seleccionar la factura de origen.</p>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Iniciá la nueva venta</h3><p>Cargá el cliente, los productos y los datos de la venta. El cliente debe ser el mismo al que pertenece el saldo.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Abrí Cambio o devoluciones</h3><p>Buscá al cliente y elegí la factura que tiene el saldo disponible. Vas a ver el monto, la fecha de vencimiento y el estado.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Usar saldo</h3><p>Presioná <strong>Usar saldo</strong>. El total a cobrar baja automáticamente. Si el saldo cubre una parte, pagás la diferencia; si cubre todo, no se cobra nada más.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Confirmar y revisar</h3><p>La revisión muestra el saldo aplicado y el saldo que queda. Si el saldo era mayor que la compra, el sobrante sigue disponible en la factura de origen.</p></div></div>
            </div>
            <h3>Cambio con producto nuevo</h3>
            <p>Un cambio es una devolución y una venta nueva del mismo cliente. El orden es: primero la devolución, después usar ese saldo en la factura nueva.</p>
            <div class="wiki-steps">
                <div class="wiki-step"><span class="wiki-step-num">1</span><div><h3>Registrá la devolución</h3><p>Con el botón <strong>Registrar devolución</strong> dentro de <strong>Cambio o devoluciones</strong>. Queda la nota de crédito y el saldo a favor del cliente.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">2</span><div><h3>Facturá el producto nuevo</h3><p>Agregá el producto nuevo a la factura y abrí <strong>Cambio o devoluciones</strong>. Buscá al cliente y tocá <strong>Usar saldo</strong> en la factura que tiene saldo.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">3</span><div><h3>Revisá el resumen</h3><p>El sistema selecciona solo al cliente dueño del saldo. El resumen muestra <strong>Total de la venta</strong>, <strong>Saldo a favor aplicado</strong> (con la factura de origen) y el <strong>Total a pagar</strong> ya rebajado. El botón queda como <strong>Saldo aplicado</strong>.</p></div></div>
                <div class="wiki-step"><span class="wiki-step-num">4</span><div><h3>Facturá y cobrá lo que queda</h3><p>Al presionar <strong>FACTURAR</strong>, el pago muestra la barra verde <strong>Saldo a favor aplicado</strong> y el monto a pagar real. Si el saldo cubre todo, el monto es ₡0 y el efectivo queda en 0: no se cobra nada.</p></div></div>
            </div>
            <div class="wiki-callout"><i class="bi bi-exclamation-triangle"></i><div>Si el saldo cubre todo el total, <strong>no cobres en efectivo</strong>. Con el saldo aplicado el sistema deja el monto en ₡0 y guarda la factura pagada con el saldo a favor. Si se cobra igual, ese efectivo va a aparecer de más en la caja.</div></div>
            <div class="wiki-grid">
                <div class="wiki-card"><h3>Saldo parcial</h3><p>Si el saldo es menor que la compra, se aplica completo y el cliente paga la diferencia con cualquier método.</p></div>
                <div class="wiki-card"><h3>Saldo mayor</h3><p>Si el saldo supera la compra, se usa solo lo necesario y el resto queda como saldo pendiente en la misma factura de origen.</p></div>
                <div class="wiki-card"><h3>Cliente distinto</h3><p>No se puede aplicar el saldo de otra persona. El sistema valida que la factura de origen y la nueva venta sean del mismo cliente.</p></div>
                <div class="wiki-card"><h3>Saldo vencido</h3><p>Un saldo con fecha límite pasada aparece como vencido y ya no se puede usar. El sistema conserva el registro para consulta.</p></div>
            </div>

            <h3>4. Consultar saldos a favor</h3>
            <p>El menú <strong>Saldos a favor</strong> muestra el resumen general y permite filtrar por cliente, estado y cantidad por página.</p>
            <table class="wiki-table">
                <thead><tr><th>Indicador</th><th>Qué muestra</th></tr></thead>
                <tbody>
                    <tr><td><strong>Clientes con saldo</strong></td><td>Cantidad de clientes que tienen al menos un saldo registrado.</td></tr>
                    <tr><td><strong>Saldos vigentes</strong></td><td>Saldos que todavía se pueden usar hoy.</td></tr>
                    <tr><td><strong>Monto vigente</strong></td><td>Suma del dinero disponible para aplicar.</td></tr>
                    <tr><td><strong>Saldos vencidos</strong></td><td>Saldos que ya pasaron su fecha límite y no se pueden reclamar.</td></tr>
                </tbody>
            </table>
            <p>La tabla muestra cliente, factura de origen, devolución, fecha de vencimiento, estado y saldo. Desde la cuenta del cliente también podés consultar sus devoluciones y saldos disponibles.</p>

            <h3>5. Devolución, nota y saldo: no son lo mismo</h3>
            <table class="wiki-table">
                <thead><tr><th>Concepto</th><th>Qué es</th><th>Dónde se ve</th></tr></thead>
                <tbody>
                    <tr><td><strong>Devolución</strong></td><td>El registro de los productos y cantidades que volvieron, con su monto calculado.</td><td>Cambio o devoluciones y cuenta del cliente.</td></tr>
                    <tr><td><strong>Nota de crédito</strong></td><td>Documento de respaldo de la devolución. Tiene numeración propia y comprobante.</td><td>Notas.</td></tr>
                    <tr><td><strong>Saldo a favor</strong></td><td>Crédito disponible del cliente para una compra futura, con vencimiento.</td><td>Saldos a favor, cuenta del cliente y revisión de pago.</td></tr>
                </tbody>
            </table>
        </section>

<section class="wiki-section" id="cajas">
                <h2><i class="bi bi-cash-stack"></i> Cajas</h2>
                <p>La sección de Cajas también cambió. Ahora concentra la apertura, el cierre, los movimientos y el historial de cortes con una lectura más clara de los montos.</p>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3>Apertura</h3><p>Registrá la base inicial de la caja y dejá listo el turno para empezar a facturar.</p></div>
                    <div class="wiki-card"><h3>Cierre y arqueo</h3><p>Compará lo contado en efectivo, tarjeta, transferencia y SINPE contra lo que registró el sistema.</p></div>
                    <div class="wiki-card"><h3>Diferencia</h3><p>El cierre muestra la diferencia entre el conteo y el total esperado para detectar faltantes o sobrantes.</p></div>
                    <div class="wiki-card"><h3>Movimientos</h3><p>Agregá ingresos o egresos con categoría, monto y comentario sin mezclarlos con las ventas.</p></div>
                    <div class="wiki-card"><h3>Cortes anteriores</h3><p>Consultá el historial de cajas por fecha, usuario y sucursal, con el detalle de cada cierre.</p></div>
                    <div class="wiki-card"><h3>Relación con Facturar</h3><p>Una factura nueva necesita una caja abierta; si no hay caja, el sistema redirige a abrirla.</p></div>
                </div>
                <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>El cierre de caja incluye las ventas del turno y los movimientos manuales. Revisá el detalle antes de confirmar para que el arqueo coincida.</div></div>
            </section>

            <section class="wiki-section" id="historial">
                <h2><i class="bi bi-clock-history"></i> Historial</h2>
                <p>El Historial reúne las facturas emitidas y los cierres de caja. Es la referencia para consultar qué pasó, quién lo hizo y cuándo.</p>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3>Historial de facturas</h3><p>Filtrá por fecha, cliente, número de factura o estado para encontrar una venta específica.</p></div>
                    <div class="wiki-card"><h3>Detalle de la factura</h3><p>Consultá productos, pagos, saldo y datos de envío desde el detalle o la reimpresión.</p></div>
                    <div class="wiki-card"><h3>Marcar procesada</h3><p>Cuando corresponda, marcá una factura como procesada para separar el seguimiento operativo.</p></div>
                    <div class="wiki-card"><h3>Historial de cajas</h3><p>Revisá cortes anteriores con el resumen de efectivo, tarjeta, transferencia y SINPE.</p></div>
                    <div class="wiki-card"><h3>Logs del sistema</h3><p>El historial de actividad registra accesos y cambios importantes para auditoría.</p></div>
                    <div class="wiki-card"><h3>Reimpresión</h3><p>Desde el historial podés volver a imprimir una factura con su información original.</p></div>
                </div>
            </section>

            <section class="wiki-section" id="admin">
                <h2><i class="bi bi-gear"></i> Administración y configuración</h2>
                <p>La administración concentra la configuración que afecta a todo el sistema. Solo los usuarios con permisos pueden modificar estas reglas.</p>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3>Configuración del sistema</h3><p>Parámetros generales de la sucursal, datos de la empresa, impuestos y reglas de operación.</p></div>
                    <div class="wiki-card"><h3>Sucursales</h3><p>Datos de cada ubicación, encargados y configuración particular de la operación.</p></div>
                    <div class="wiki-card"><h3>Usuarios y permisos</h3><p>Creá usuarios, asigná roles y controlá qué módulos puede ver cada persona.</p></div>
                    <div class="wiki-card"><h3>Descuentos</h3><p>Administrá los descuentos disponibles en Facturar, su porcentaje y visibilidad.</p></div>
                    <div class="wiki-card"><h3>Categorías y tallas</h3><p>Organizá el catálogo para búsquedas, reportes y clasificación de productos.</p></div>
                    <div class="wiki-card"><h3>Datos generales</h3><p>Información de contacto, moneda, numeración y preferencias de impresión.</p></div>
                </div>
                <div class="wiki-callout"><i class="bi bi-shield-check"></i><div>Los cambios de configuración impactan en todo el sistema. Verificá el rol y el alcance antes de guardar.</div></div>

                <h3>Permiso de dashboard y estadísticas</h3>
                <p>El <strong>Dashboard</strong> (gráficos, resumen de ventas, productos, vendedores y mensuales) solo se ve si el rol tiene activado el permiso <strong>Dashboard y estadísticas</strong>.</p>
                <ul class="wiki-list">
                    <li>Se activa por rol en <strong>Permisos → Permisos por rol</strong>, en la categoría <strong>Dashboard</strong>.</li>
                    <li>El rol <strong>Administrador</strong> siempre lo tiene.</li>
                    <li>Quien no lo tiene ve un mensaje de bienvenida con su nombre y no ve el menú Dashboard.</li>
                    <li>Los datos del dashboard tampoco responden para ese usuario: el sistema rechaza las peticiones.</li>
                </ul>

                <h3>Plazos parametrizables</h3>
                <p>En <strong>Administración → Configuración del sistema</strong> se definen los días que usan los procesos automáticos. Los cambios se aplican a los procesos nuevos; no modifican registros históricos.</p>
                <table class="wiki-table">
                    <thead><tr><th>Parámetro</th><th>Qué controla</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Días para devolución</strong></td><td>Plazo para devolver una factura. Por defecto 21 días. En apartados cuenta desde el retiro marcado o desde el último abono.</td></tr>
                        <tr><td><strong>Días de vigencia de apartado</strong></td><td>Días después de la factura para considerar vencido un apartado.</td></tr>
                        <tr><td><strong>Meses para marcar pendientes inconclusos</strong></td><td>Cuando un envío o apartado pasa este plazo sin cerrar, se mueve a la pestaña Inconclusos.</td></tr>
                        <tr><td><strong>Meses para inactivar producto sin stock</strong></td><td>Cuánto debe durar un producto en stock cero antes de inhabilitarlo automáticamente.</td></tr>
                        <tr><td><strong>Redondeo de pagos</strong></td><td>Si se sugiere el pago en efectivo redondeado y con qué múltiplo.</td></tr>
                    </tbody>
                </table>

                <h3>Mensajes de tickets con tags</h3>
                <p>En <strong>Administración → General</strong> están los dos mensajes que salen en las facturas y recibos: <strong>Mensaje pie de página</strong> y <strong>Mensaje informativo</strong>. Los dos aceptan tags entre corchetes dobles, y al imprimir el sistema los reemplaza por su valor real.</p>
                <table class="wiki-table">
                    <thead><tr><th>Tag</th><th>Qué muestra</th></tr></thead>
                    <tbody>
                        <tr><td><code>[[dias_devolucion]]</code></td><td>Días configurados para devolución. Si no hay configuración usa 15.</td></tr>
                        <tr><td><code>[[dias_apartado]]</code></td><td>Días de vigencia del apartado.</td></tr>
                        <tr><td><code>[[nombre_local]]</code></td><td>Nombre del local.</td></tr>
                        <tr><td><code>[[telefono]]</code></td><td>Teléfono del local.</td></tr>
                        <tr><td><code>[[correo_info]]</code></td><td>Correo informativo.</td></tr>
                    </tbody>
                </table>
                <p>Ejemplo: si el mensaje dice <em>Cambios válidos en los próximos [[dias_devolucion]] días después de la compra</em>, la factura imprime el plazo real configurado. Los botones de la pantalla insertan el tag en el mensaje donde tengas el cursor.</p>
                <div class="wiki-callout"><i class="bi bi-info-circle"></i><div>Un tag desconocido se imprime tal cual, sin romper el mensaje. Para cambiar el plazo no hay que editar el mensaje: alcanza con cambiar los días en Configuración del sistema.</div></div>
            </section>

            <section class="wiki-section" id="notas">
                <h2><i class="bi bi-journal-text"></i> Notas de crédito y débito</h2>
                <p>La sección <strong>Notas</strong> muestra los documentos de ajuste con su propia numeración. Podés crear una nota manual o revisar las que genera automáticamente una devolución.</p>
                <div class="wiki-grid">
                    <div class="wiki-card"><h3>Nota de crédito</h3><p>Registra un monto a favor del cliente. Se usa en devoluciones, descuentos posteriores o correcciones.</p></div>
                    <div class="wiki-card"><h3>Nota de débito</h3><p>Registra un monto a cargo del cliente por un ajuste posterior.</p></div>
                    <div class="wiki-card"><h3>Estados</h3><p>Una nota emitida puede consultarse y, si corresponde, anularse desde la misma sección.</p></div>
                    <div class="wiki-card"><h3>Impresión</h3><p>Cada nota tiene su comprobante para imprimir o descargar.</p></div>
                </div>
            </section>

            <section class="wiki-section" id="impresion">
                <h2><i class="bi bi-printer"></i> Impresión y reimpresión</h2>
                <p>La factura se imprime al confirmar la venta. Si necesitás una copia, usá <strong>Reimprimir Fac</strong> o el acceso a la última factura en la barra superior.</p>
                <ul class="wiki-list">
                    <li>Los datos de envío aparecen al final, después del total y de los métodos de pago.</li>
                    <li>La dirección larga se ajusta en varias líneas sin cortarse.</li>
                    <li>La copia incluye la misma información que la factura original.</li>
                    <li>En contra entrega se imprime la leyenda correspondiente; en abono inicial se muestra el saldo pendiente.</li>
                </ul>
            </section>

            <section class="wiki-section" id="sistema">
                <h2><i class="bi bi-grid"></i> Otros módulos del sistema</h2>
                <p>Además de Facturar, Lumiere concentra la operación diaria en estos módulos:</p>
                <table class="wiki-table">
                    <thead><tr><th>Módulo</th><th>Para qué sirve</th></tr></thead>
                    <tbody>
                        <tr><td>Dashboard</td><td>Resumen de ventas, productos y vendedores. Requiere el permiso <strong>Dashboard y estadísticas</strong>; sin él se muestra una bienvenida.</td></tr>
                        <tr><td>Inventario</td><td>Productos, stock, precios, compras y etiquetas.</td></tr>
                        <tr><td>Clientes</td><td>Datos de clientes, consultas y cuentas.</td></tr>
                        <tr><td>Cajas</td><td>Apertura, cierre y movimientos de caja.</td></tr>
                        <tr><td>Entregas y pendientes</td><td>Facturas pendientes, envíos y cobros.</td></tr>
                        <tr><td>Historial de facturas</td><td>Consulta y seguimiento de facturas emitidas.</td></tr>
                        <tr><td>Notas</td><td>Créditos, débitos y ajustes documentales.</td></tr>
                        <tr><td>Reportes</td><td>Reportes de ventas, cajas y productos.</td></tr>
                        <tr><td>Usuarios y permisos</td><td>Accesos por rol y administración del equipo.</td></tr>
                    </tbody>
                </table>
                <h3>Alta de productos</h3>
                <p>Para crear un producto hacen falta la <strong>categoría</strong>, la <strong>lista de precio</strong> y la <strong>talla</strong>. Sin categoría o sin talla el sistema no permite guardarlo: muestra un aviso en vez de crearlo.</p>
                <div class="wiki-callout"><i class="bi bi-exclamation-triangle"></i><div>Si un producto que ya existe no aparece en Stock y precios o no se puede facturar, probablemente quedó sin categoría o sin talla válida. Se corrige abriéndolo con <strong>Editar producto</strong> y eligiendo los valores correctos.</div></div>
                <div class="wiki-callout"><i class="bi bi-question-circle"></i><div>¿No encontrás una función? Recorré el menú lateral o consultá la sección correspondiente dentro del sistema.</div></div>
            </section>

            <div class="wiki-footer-note">Esta guía describe el flujo actual de Lumiere. Las reglas de negocio particulares de tu sucursal (descuentos, días de apartado, cajas y permisos) se configuran en el módulo correspondiente.</div>
        </main>
    </div>
</div>

