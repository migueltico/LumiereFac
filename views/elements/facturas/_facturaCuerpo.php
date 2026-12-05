<?php
/**
 * Cuerpo único de la factura impresa y su reimpresión.
 * Recibe importes ya guardados en la factura; no recalcula IVA ni precios.
 */
$hasIva = ((float) $iva > 0) || array_reduce($items, function ($carry, $item) {
    return $carry || ((int) ($item['iva'] ?? 0) > 0);
}, false);
$hasDescuento = array_reduce($items, function ($carry, $item) {
    return $carry || ((float) ($item['descuento'] ?? 0) > 0);
}, false);
$etiquetaMetodoPago = function ($method) {
    $tipo = (string) ($method['methods']['tipo'] ?? '');
    $etiqueta = strtoupper($tipo) . ($tipo === 'tarjeta' ? '-' . ($method['methods']['tarjeta'] ?? '') : '');
    if (in_array($tipo, array('sinpe', 'transferencia'), true) && !empty($method['methods']['referencia'])) {
        $etiqueta .= ' · Ref. ' . htmlspecialchars((string) $method['methods']['referencia'], ENT_QUOTES, 'UTF-8');
    }
    return $etiqueta;
};
?>
<div class="row col">
    <h4 class='col-12 text-center mt-2'><?= htmlspecialchars((string) ($info['nombre_local'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
    <p class="col-12 text-center colFac" style="font-size: 1.1rem;"><?= htmlspecialchars((string) ($info['razon_social'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <p class="col-12 text-center colFac" style="font-size: 1.1rem;"><?= htmlspecialchars((string) ($info['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <p class="col-12 text-center colFac" style="font-size: 1.1rem;"><?= htmlspecialchars((string) ($info['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
</div>
<div class="row col mt-2">
    <p class="col-12 text-left colFac" style="font-size: 1.1rem;">Cliente: <?= htmlspecialchars((string) $nameCliente, ENT_QUOTES, 'UTF-8') ?></p>
    <p class="col-12 text-left colFac" style="font-size: 1.1rem;">Cajero: <?= htmlspecialchars((string) $nameVendedor, ENT_QUOTES, 'UTF-8') ?></p>
    <p class="col-12 text-left colFac" style="font-size: 1.1rem;">Tipo Doc: Tiquete</p>
    <p class="col-12 text-left colFac" style="font-size: 1.1rem;">Fac:&nbsp; <?= $factura['fac'] ?> &nbsp;&nbsp;&nbsp;&nbsp;<?= htmlspecialchars((string) $fechaMostrar, ENT_QUOTES, 'UTF-8') ?></p>
</div>
<br>
<div class="row col">
    <p class="col-12 text-left colFac" style="font-size: 1rem;">**********************************************************************</p>
</div>
<br>
<div class="row col">
    <div class="colFac col-1"><span class="text-center">Cant.</span></div>
    <div class="colFac col-7"><span class="text-right">&nbsp;&nbsp;Descripcion</span></div>
    <div class="colFac col-2"><span class="text-left">P. Unit. sin IVA</span></div>
    <div class="colFac col-2"><span class="text-right">&nbsp;&nbsp;Total</span></div>
</div>
<br>
<?php foreach ($items as $item) : ?>
    <?php $desc = explode(" | ", (string) ($item['descripcion'] ?? '')); ?>
    <div class="row col pb-1">
        <div class="col-1 colFac center"><span class="text-center"><?= (int) $item['cantidad'] ?></span></div>
        <div class="colFac col-7"><span class="text-left"><?= htmlspecialchars(strtoupper($desc[0]), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars(strtoupper((string) ($item['talla'] ?? '')), ENT_QUOTES, 'UTF-8') ?>)</span></div>
        <div class="col-2 colFac"><span><?= number_format((float) $item['precio'], 2, '.', ',') ?></span></div>
        <div class="colFac col-2 text-right"><span class="text-right"><?= number_format((float) $item['total_iva'], 2, '.', ',') ?></span></div>
        <div class="col-1 colFac"></div>
        <?php if ((float) $item['descuento'] != 0) : ?>
            <div class="colFac col-3"><span>DESC <?= strtoupper((string) $item['descuento']) ?>%</span></div>
            <div class="colFac col-4 text-left"><span class="text-right">SUB T. <?= number_format((float) $item['subtotal'], 2, '.', ',') ?></span></div>
        <?php endif; ?>
        <?php if ((int) $item['iva'] != 0) : ?>
            <div class="col-2 colFac"><span>IVA:<?= (int) $item['iva'] ?>%</span></div>
        <?php endif; ?>
        <div class="col-1 colFac"></div>
        <div class="col-12 colFac">
            <div style="margin-left:8%;font-size: 13px !important; width:100%"><?= $generator->getBarcode($item['cod'], $generator::TYPE_CODE_128, 2, 14) ?></div>
            <div style="margin-left:9%;margin-bottom:3px;font-size: 13px !important; width:100%">**<?= $item['cod'] ?>**</div>
        </div>
    </div>
<?php endforeach; ?>
<div class="row col">
    <p class="col-12 text-left colFac" style="font-size: 1rem;">**********************************************************************</p>
    <p class="col-12 text-left colFac" style="font-size: 1.1rem;">Cant. Art: <?= (int) $cantidadArticulos ?></p>
</div>
<div class="row col">
    <?php if ((float) $descuentoTotal > 0) : ?>
        <div class="col-9 text-right" style="font-size: 1.1rem;">DESC: </div>
        <div class="col-3 text-left" style="font-size: 1.1rem;"><?= number_format((float) $descuentoTotal, 2, '.', ',') ?></div>
    <?php endif; ?>
    <div class="col-9 text-right" style="font-size: 1.1rem;">SUBTOTAL: </div>
    <div class="col-3 text-left" style="font-size: 1.1rem;"><?= number_format((float) $subtotal, 2, '.', ',') ?></div>
    <?php if ($hasIva) : ?>
        <div class="col-9 text-right" style="font-size: 1.1rem;">I.V.A: </div>
        <div class="col-3 text-left" style="font-size: 1.1rem;"><?= number_format((float) $iva, 2, '.', ',') ?></div>
    <?php endif; ?>
    <?php if ((float) $envio > 0) : ?>
        <div class="col-9 text-right" style="font-size: 1.1rem;">ENVIO: </div>
        <div class="col-3 text-left" style="font-size: 1.1rem;"><?= number_format((float) $envio, 2, '.', ',') ?></div>
    <?php endif; ?>
    <div class="col-9 text-right" style="font-size: 1.1rem;">TOTAL A PAGAR: </div>
    <div class="col-3 text-left" style="font-size: 1.1rem;"><?= number_format((float) $total, 2, '.', ',') ?></div>
    <div class="col-12 text-right" style="font-size: 1.1rem;">-----------------------------------------</div>

    <?php if (!empty($hasPay) && !empty($methodPay)) : ?>
        <?php foreach ($methodPay as $method) : ?>
            <p class="col-9 text-right" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;"><?= $etiquetaMetodoPago($method) ?>:</p>
            <p class="col-3 text-left" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;"><?= $method['methods']['montoWithFormat'] ?></p>
            <?php if (!empty($method['methods']['extraCards'])) : ?>
                <?php foreach ($method['methods']['extraCards'] as $card) : ?>
                    <p class="col-9 text-right" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;"><?= strtoupper((string) $card['tipo']) . (!empty($card['tarjeta']) ? '-' . $card['tarjeta'] : '') ?>:</p>
                    <p class="col-3 text-left" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;"><?= $card['montoWithFormat'] ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php elseif (!$hasPay && (int) $tipoVenta === 2) : ?>
        <p class="col-12 text-center" style="font-size: 1.1rem; margin-top:10px; margin-bottom:10px;">**Cancelacion Contra Entrega**</p>
    <?php elseif ((int) $tipoVenta === 3) : ?>
        <p class="col-12 text-center" style="font-size: 1.1rem; margin-top:10px; margin-bottom:10px;">**Apartado**</p>
    <?php endif; ?>

    <?php if (!empty($hasSaldo)) : ?>
        <p class="col-9 text-right" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;">SALDO:</p>
        <p class="col-3 text-left" style="font-size: 1.1rem; margin-top:0; margin-bottom:0;"><?= number_format((float) $saldo, 2, '.', ',') ?></p>
        <p class="col-12 text-center" style="font-size: 1.1rem; margin-top:10px; margin-bottom:10px;">**Saldo pendiente: <?= number_format((float) $new_saldo, 2, '.', ',') ?> **</p>
        <p class="col-12 text-center" style="font-size: 1.1rem; margin-top:10px; margin-bottom:10px;">**Factura Ref:<?= $saldo_ref ?> **</p>
    <?php endif; ?>
</div>
<div class="row col mt-3">
    <p class="col-12 text-center colFac" style="font-size: 1.3rem;"><?= $info['mensaje_footer_fac'] ?? '' ?></p>
    <p class="col-12 text-center mt-2" style="font-size: 0.9rem;"><?= $info['mensaje_restricciones'] ?? '' ?></p>
</div>
<div class="row col mt-4 svg_codeFac" style="display: flex;flex-direction: row; justify-content: center; padding: 0 50px">
    <?php echo $generator->getBarcode($factura['fac'], $generator::TYPE_CODE_128, 2, 30); ?>
    <p><?= $factura['fac'] ?></p>
</div>
