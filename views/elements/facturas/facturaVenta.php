<?php
$info = $data['data'];
$generator = new Picqer\Barcode\BarcodeGeneratorSVG();
$fechaMostrar = date("d/m/Y h:i A");
$subtotal = (float) ($subtotal_descuento ?? 0);
$iva = (float) ($iva ?? 0);
$envio = (float) ($monto_envio ?? 0);
$total = (float) ($total ?? 0);
$descuentoTotal = (float) ($descuento ?? 0);
$methodPay = isset($methodPay) && is_array($methodPay) ? $methodPay : array();
$hasPay = !empty($hasPay);
$hasSaldo = !empty($hasSaldo);
$saldo = (float) ($saldo ?? 0);
$new_saldo = $new_saldo ?? 0;
$saldo_ref = $saldo_ref ?? '';
$tipoVenta = (int) ($tipoVenta ?? 1);
$cantidadArticulos = (int) ($cantidadArticulos ?? 0);
?>
<div class="hoja">
    <?php include __DIR__ . '/_facturaCuerpo.php'; ?>
</div>

<style>
    .svg_codeFac svg { width: 100%; }
    .hoja {
        background-color: #fff;
        padding: 15px;
        width: 440px;
        font-size: 12px;
        font-family: ticketing_regular, cursive;
    }
</style>
