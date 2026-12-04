<?php
require_once __DIR__ . '/comprasHelpers.php';
$filas = $filas ?? ($data ?? array());
$totalFilas = (int) ($total ?? count($filas));
$pagina = (int) ($page ?? 1);
$porPagina = (int) ($perPage ?? 25);
?>
<div id="comprasResultado" data-total="<?= $totalFilas ?>" data-page="<?= $pagina ?>" data-per-page="<?= $porPagina ?>" data-monto="<?= (float) ($monto ?? 0) ?>" data-unidades="<?= (int) ($unidades ?? 0) ?>">
    <div class="table-responsive">
        <table class="table compras-tabla mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Factura proveedor</th>
                    <th class="text-right">Líneas</th>
                    <th class="text-right">Unidades</th>
                    <th class="text-right">Total</th>
                    <th>Usuario</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="comprasTablaBody">
                <?php if (empty($filas)) : ?>
                    <tr><td colspan="9"><div class="compras-vacio"><i class="bi bi-box-seam"></i><strong>No hay compras en este período</strong><span>Registrá una entrada por compra o ajustá las fechas.</span></div></td></tr>
                <?php else : ?>
                    <?php foreach ($filas as $compra) : ?>
                        <tr data-idcompra="<?= (int) $compra['idcompra'] ?>">
                            <td><strong>#<?= (int) $compra['idcompra'] ?></strong></td>
                            <td class="text-nowrap"><?= comprasEsc($compra['fecha_format']) ?></td>
                            <td><?= comprasEsc($compra['proveedor_nombre']) ?></td>
                            <td><?= comprasEsc($compra['numero_factura'] ?: '—') ?></td>
                            <td class="text-right"><?= number_format((int) $compra['lineas'], 0, '.', ',') ?></td>
                            <td class="text-right"><?= number_format((int) $compra['unidades'], 0, '.', ',') ?></td>
                            <td class="text-right"><strong><?= comprasMoney($compra['total']) ?></strong></td>
                            <td><?= comprasEsc($compra['usuario']) ?></td>
                            <td class="text-right"><button type="button" class="btn btn-sm btn-link compra-detalle-btn" data-id="<?= (int) $compra['idcompra'] ?>">Detalle</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="compras-pie">
        <span>Mostrando <strong id="compraMostrados"><?= count($filas) ?></strong> de <strong id="compraTotal"><?= number_format($totalFilas, 0, '.', ',') ?></strong></span>
        <button type="button" class="btn btn-sm btn-outline-primary <?= count($filas) < $totalFilas ? '' : 'd-none' ?>" id="btnCargarMasCompras"><i class="bi bi-arrow-down-circle"></i> Cargar más</button>
    </div>
</div>
