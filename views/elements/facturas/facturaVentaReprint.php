<?php
$info = $Sucursal;
$generator = new Picqer\Barcode\BarcodeGeneratorSVG();
$fechaMostrar = !empty($fecha) ? date('d/m/Y h:i A', strtotime($fecha)) : '';
$subtotal = (float) ($subtotal_descuento ?? 0);
$iva = (float) ($iva ?? 0);
$envio = (float) ($monto_envio ?? 0);
$total = (float) ($total ?? 0);
$descuentoTotal = (float) ($descuento ?? 0);
$methodPay = isset($methodPay) && is_array($methodPay) ? $methodPay : array();
$hasPay = 1;
$hasSaldo = 0;
$tipoVenta = (int) ($tipoVenta ?? 1);
$cantidadArticulos = (int) ($cantidadArticulos ?? 0);
$saldo = 0;
$new_saldo = 0;
$saldo_ref = '';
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
        position: relative;
    }
    <?php if ((int) $cantidadArticulos > 2) : ?>
    .hoja::before {
        bottom: 20%;
        left: 0;
        position: absolute;
        content: 'COPY';
        font-size: 10rem;
        transform: rotate(45deg);
        color: rgba(140, 140, 140, 0.4);
    }
    <?php endif; ?>
    .hoja::after {
        top: 20%;
        left: 0;
        position: absolute;
        content: 'COPY';
        font-size: 10rem;
        transform: rotate(45deg);
        color: rgba(140, 140, 140, 0.4);
    }
</style>
