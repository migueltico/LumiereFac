<?php
$cuenta = $cuenta ?? null;
$clientes = $clientes ?? array();
$error = $error ?? '';
$busqueda = $busqueda ?? '';
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
$fecha = function ($valor) {
    $timestamp = strtotime((string) $valor);
    return $timestamp ? date('d/m/Y h:i A', $timestamp) : '—';
};
$tipoTexto = function ($tipo) {
    $tipos = array(1 => 'Local', 2 => 'Envío', 3 => 'Apartado');
    return $tipos[(int) $tipo] ?? 'Factura';
};
$metodos = function ($recibo) use ($fmt) {
    $partes = array();
    if ((int) ($recibo['efectivo'] ?? 0) === 1) $partes[] = 'Efectivo';
    if ((int) ($recibo['tarjeta'] ?? 0) === 1) $partes[] = 'Tarjeta';
    if ((int) ($recibo['transferencia'] ?? 0) === 1) $partes[] = 'Transferencia';
    if ((int) ($recibo['sinpe'] ?? 0) === 1) $partes[] = 'SINPE';
    return $partes ? implode(' · ', $partes) : 'Pago';
};
?>
<?php if ($error !== '') : ?>
    <div class="consulta-cuenta-error">
        <i class="bi bi-exclamation-circle"></i>
        <strong>Sin resultados</strong>
        <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php elseif (!empty($clientes)) : ?>
    <div class="consulta-cuenta-opciones">
        <p class="mb-2">Encontramos varios clientes. Elegí el correcto:</p>
        <?php foreach ($clientes as $cliente) : ?>
            <button type="button" class="consulta-cuenta-cliente" data-id="<?= (int) $cliente['idcliente'] ?>">
                <span class="consulta-cuenta-avatar"><?= htmlspecialchars(mb_substr(trim((string) $cliente['nombre']), 0, 1), ENT_QUOTES, 'UTF-8') ?></span>
                <span>
                    <strong><?= htmlspecialchars((string) $cliente['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars(trim((string) (($cliente['cedula'] ?? '') . (($cliente['telefono'] ?? '') ? ' · ' . $cliente['telefono'] : ''))), ENT_QUOTES, 'UTF-8') ?: 'Sin cédula registrada' ?></small>
                </span>
                <i class="bi bi-chevron-right"></i>
            </button>
        <?php endforeach; ?>
    </div>
<?php elseif ($cuenta) :
    $cliente = $cuenta['cliente'];
    $resumen = $cuenta['resumen'];
    $facturas = $cuenta['facturas'];
    $devoluciones = $cuenta['devoluciones'];
    ?>
    <div class="consulta-cuenta-cliente-head">
        <span class="consulta-cuenta-avatar consulta-cuenta-avatar-lg"><?= htmlspecialchars(mb_substr(trim((string) $cliente['nombre']), 0, 1), ENT_QUOTES, 'UTF-8') ?></span>
        <div>
            <h5><?= htmlspecialchars((string) $cliente['nombre'], ENT_QUOTES, 'UTF-8') ?></h5>
            <span><?= htmlspecialchars(trim((string) (($cliente['cedula'] ?? '') . (($cliente['telefono'] ?? '') ? ' · ' . $cliente['telefono'] : '') . (($cliente['email'] ?? '') ? ' · ' . $cliente['email'] : ''))), ENT_QUOTES, 'UTF-8') ?: 'Sin datos de contacto' ?></span>
        </div>
    </div>

    <div class="consulta-cuenta-resumen">
        <div><span>Facturas</span><strong><?= (int) $resumen['facturas'] ?></strong></div>
        <div><span>Total facturado</span><strong>₡<?= $fmt($resumen['total']) ?></strong></div>
        <div><span>Total abonado</span><strong>₡<?= $fmt($resumen['abonado']) ?></strong></div>
        <div class="consulta-cuenta-resumen-saldo"><span>Saldo pendiente</span><strong>₡<?= $fmt($resumen['saldo']) ?></strong></div>
    </div>

    <?php if (!empty($devoluciones)) : ?>
        <div class="consulta-cuenta-bloque">
            <h6><i class="bi bi-cash-coin"></i> Saldos a favor</h6>
            <div class="table-responsive">
                <table class="table table-sm consulta-cuenta-tabla">
                    <thead><tr><th>Factura</th><th>Devolución</th><th>Vence</th><th>Saldo</th></tr></thead>
                    <tbody>
                        <?php foreach ($devoluciones as $devolucion) : ?>
                            <tr>
                                <td>#<?= (int) $devolucion['fac'] ?></td>
                                <td><?= $fecha($devolucion['fechaDevolucion'] ?? '') ?></td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime((string) $devolucion['fechaMaxReclamo'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><strong>₡<?= $fmt($devolucion['Saldo'] ?? 0) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="consulta-cuenta-bloque">
        <h6><i class="bi bi-receipt"></i> Facturas y apartados</h6>
        <?php if (empty($facturas)) : ?>
            <div class="consulta-cuenta-vacio">Este cliente no tiene facturas registradas.</div>
        <?php else : ?>
            <div class="consulta-cuenta-facturas">
                <?php foreach ($facturas as $factura) :
                    $saldoFactura = max(0, (float) $factura['saldo']);
                    $esApartado = (int) $factura['tipo'] === 3;
                    $estado = $saldoFactura <= 0 ? 'Pagada' : ($esApartado ? 'Con saldo' : 'Pagada');
                    $clase = $saldoFactura <= 0 ? 'consulta-estado-pagada' : 'consulta-estado-saldo';
                    ?>
                    <details class="consulta-cuenta-factura <?= !empty($factura['destacada']) ? 'is-destacada' : '' ?>" <?= !empty($factura['destacada']) ? 'open' : '' ?>>
                        <summary>
                            <span class="consulta-factura-numero">#<?= (int) $factura['consecutivo'] ?></span>
                            <span class="consulta-factura-datos">
                                <strong><?= $tipoTexto($factura['tipo']) ?></strong>
                                <small><?= $fecha($factura['fecha'] ?? '') ?></small>
                            </span>
                            <span class="consulta-factura-total">₡<?= $fmt($factura['total'] ?? 0) ?></span>
                            <span class="consulta-factura-abonado">Abonado: ₡<?= $fmt($factura['abonado'] ?? 0) ?></span>
                            <span class="consulta-estado <?= $clase ?>"><?= $estado ?></span>
                            <i class="bi bi-chevron-down consulta-factura-chevron"></i>
                        </summary>
                        <div class="consulta-factura-detalle">
                            <div class="consulta-factura-linea">
                                <span>Total factura</span><strong>₡<?= $fmt($factura['total'] ?? 0) ?></strong>
                            </div>
                            <div class="consulta-factura-linea">
                                <span>Total abonado</span><strong>₡<?= $fmt($factura['abonado'] ?? 0) ?></strong>
                            </div>
                            <div class="consulta-factura-linea consulta-factura-saldo">
                                <span>Saldo pendiente</span><strong>₡<?= $fmt($saldoFactura) ?></strong>
                            </div>
                            <?php if (!empty($factura['recibos'])) : ?>
                                <div class="consulta-abonos">
                                    <h6>Abonos registrados</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm consulta-cuenta-tabla">
                                            <thead><tr><th>Fecha</th><th>Abono</th><th>Forma de pago</th><th>Registrado por</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($factura['recibos'] as $recibo) : ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars((string) ($recibo['fecha_format'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td><strong>₡<?= $fmt($recibo['abono'] ?? 0) ?></strong></td>
                                                        <td><?= htmlspecialchars($metodos($recibo), ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td><?= htmlspecialchars((string) ($recibo['usuario'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="consulta-sin-abonos">Sin abonos registrados para esta factura.</div>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php else : ?>
    <div class="consulta-cuenta-inicial">
        <i class="bi bi-person-vcard"></i>
        <strong>Consultá una cuenta</strong>
        <span>Podés buscar por cliente o directamente por el número de factura.</span>
    </div>
<?php endif; ?>
