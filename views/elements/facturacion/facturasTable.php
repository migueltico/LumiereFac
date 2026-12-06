<?php
$tipos = array(1 => 'Local', 2 => 'Envío', 3 => 'Apartado');
$tipoPendiente = function ($tipo) use ($tipos) {
    return $tipos[(int) $tipo] ?? 'N/D';
};
$hoy = new DateTime('today');
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
?>
<div class="table-responsive">
    <table class="table table-hover sec-tabla table sort" id="pendientesTabla">
        <thead>
            <tr>
                <th data-type="1"># Factura</th>
                <th data-type="0">Cliente</th>
                <th data-type="0">Tipo</th>
                <th data-type="0">Fecha</th>
                <th data-type="1">Pago</th>
                <th data-type="1">Total</th>
                <th data-type="1">Saldo</th>
                <th data-type="0">Situación</th>
                <th data-type="0" data-sort="false">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($facturas)) : ?>
                <tr>
                    <td colspan="9" class="sec-empty">
                        <i class="bi bi-inbox"></i>
                        No hay entregas ni pendientes con esos filtros.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($facturas as $factura) :
                    $tipo = (int) $factura['tipo'];
                    $esApartado = $tipo === 3;
                    $pagado = (float) ($factura['pagado'] ?? 0);
                    $saldo = max(0, (float) ($factura['saldo'] ?? 0));
                    $pagoCompleto = $saldo <= 0.005;
                    $dias = 0;
                    if (!empty($factura['fecha_base'])) {
                        $fechaFactura = new DateTime(date('Y-m-d', strtotime((string) $factura['fecha_base'])));
                        $dias = max(0, (int) $hoy->diff($fechaFactura)->days);
                    }
                    ?>
                    <tr>
                        <td class="fac-num" data-value="<?= (int) $factura['consecutivo'] ?>"><?= (int) $factura['consecutivo'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars((string) $factura['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($factura['cedula'])) : ?>
                                <small class="pending-contacto"><?= htmlspecialchars((string) $factura['cedula'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="sec-badge <?= $tipo === 2 ? 'sec-badge-envio' : 'sec-badge-local' ?>">
                                <?= htmlspecialchars($tipoPendiente($tipo), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <span><?= htmlspecialchars((string) $factura['fecha'], ENT_QUOTES, 'UTF-8') ?></span>
                            <small class="pending-contacto"><?= $dias ?> día(s)</small>
                        </td>
                        <td data-value="<?= $pagoCompleto ? 1 : 0 ?>">
                            <?php if ($pagoCompleto) : ?>
                                <span class="sec-badge sec-badge-pagado">Pagado</span>
                            <?php elseif ($pagado > 0) : ?>
                                <span class="sec-badge sec-badge-abierto">Pago parcial</span>
                            <?php else : ?>
                                <span class="sec-badge sec-badge-abierto">Sin pago</span>
                            <?php endif; ?>
                        </td>
                        <td data-value="<?= (float) $factura['total'] ?>"><strong>₡<?= $fmt($factura['total'] ?? 0) ?></strong></td>
                        <td data-value="<?= $saldo ?>"><strong class="<?= $saldo > 0 ? 'pending-saldo' : 'pending-saldo-ok' ?>">₡<?= $fmt($saldo) ?></strong></td>
                        <td>
                            <?php if ($pagoCompleto && $tipo === 2) : ?>
                                <span class="sec-badge sec-badge-pagado">Listo para entregar</span>
                            <?php elseif ($tipo === 2) : ?>
                                <span class="sec-badge sec-badge-abierto">Cobrar antes de entregar</span>
                            <?php else : ?>
                                <span class="sec-badge sec-badge-local">Apartado con saldo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Acciones de factura">
                                <button type="button" class="btn btn-outline-secondary verCuentaPendiente" title="Consultar cuenta y abonos" data-fac="<?= (int) $factura['consecutivo'] ?>">
                                    <i class="bi bi-person-lines-fill"></i>
                                </button>
                                <?php if ($tipo === 2 && $pagoCompleto) : ?>
                                    <button type="button" class="btn btn-outline-success facturaChangeState" title="Marcar como entregada" data-id="<?= (int) $factura['consecutivo'] ?>">
                                        <i class="bi bi-check2"></i> Entregar
                                    </button>
                                <?php endif; ?>
                                <?php if ($esApartado) : ?>
                                    <button type="button" class="btn btn-outline-primary irApartadosPendiente" title="Ir a apartados para registrar abono">
                                        <i class="bi bi-bookmark-check"></i> Abonar
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-secondary productosPendienteBtn" title="Ver productos" data-id="<?= (int) $factura['consecutivo'] ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if ($tipo === 2 && !$pagoCompleto) : ?>
                                    <button type="button" class="btn btn-outline-danger cancelarPendienteFac" title="Cancelar y devolver stock" data-id="<?= (int) $factura['consecutivo'] ?>">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../shared/paginacion.php'; ?>
