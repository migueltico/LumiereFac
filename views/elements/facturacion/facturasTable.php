<?php
$tipos = array(1 => 'Local', 2 => 'Envío', 3 => 'Apartado');
$tipoPendiente = function ($tipo) use ($tipos) {
    return $tipos[(int) $tipo] ?? 'N/D';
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
                <th data-type="1">Estado</th>
                <th data-type="0" data-sort="false">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($facturas)) : ?>
                <tr>
                    <td colspan="8" class="sec-empty">
                        <i class="bi bi-inbox"></i>
                        No hay facturas pendientes con esos filtros.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($facturas as $factura) : ?>
                    <tr>
                        <td class="fac-num" data-value="<?= (int) $factura['consecutivo'] ?>"><?= (int) $factura['consecutivo'] ?></td>
                        <td><?= htmlspecialchars((string) $factura['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="sec-badge <?= (int) $factura['tipo'] === 2 ? 'sec-badge-envio' : 'sec-badge-local' ?>">
                                <?= htmlspecialchars($tipoPendiente($factura['tipo']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars((string) $factura['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-value="<?= (int) $factura['cancelado'] ?>">
                            <?= (int) $factura['cancelado'] === 1
                                ? '<span class="sec-badge sec-badge-pagado">Pagado</span>'
                                : '<span class="sec-badge sec-badge-abierto">Sin pago</span>' ?>
                        </td>
                        <td data-value="<?= (float) $factura['total'] ?>"><strong>₡<?= number_format((float) $factura['total'], 2, '.', ',') ?></strong></td>
                        <td data-value="<?= (int) $factura['fac_estado'] ?>">
                            <?= (int) $factura['fac_estado'] === 1
                                ? '<span class="sec-badge sec-badge-pagado">Habilitada</span>'
                                : '<span class="sec-badge sec-badge-abierto">Pendiente</span>' ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Acciones de factura">
                                <?php if ((int) $factura['tipo'] === 2 && !(int) $factura['cancelado']) : ?>
                                    <button type="button" class="btn btn-outline-primary BtncancelPendingFac" title="Registrar pago antes del envío" data-id="<?= (int) $factura['consecutivo'] ?>">
                                        <i class="bi bi-cash-coin"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if ((int) $factura['fac_estado'] === 0) : ?>
                                    <button type="button" class="btn btn-outline-danger cancelarPendienteFac" title="Cancelar factura pendiente y devolver stock" data-id="<?= (int) $factura['consecutivo'] ?>">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-secondary productosPendienteBtn" title="Ver productos" data-id="<?= (int) $factura['consecutivo'] ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if ((int) $factura['tipo'] === 2 && (int) $factura['cancelado']) : ?>
                                    <button type="button" class="btn btn-outline-success facturaChangeState" title="Marcar como habilitada" data-id="<?= (int) $factura['consecutivo'] ?>">
                                        <i class="bi bi-check2"></i>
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
