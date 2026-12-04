<?php
require_once __DIR__ . '/notasHelpers.php';
$nota = $nota ?? array();
$lineas = $nota['lineas'] ?? array();
$info = $_SESSION['info'] ?? array();
$nombreLocal = $info['nombre_local'] ?? 'Lumiere';
$razon = $info['razon_social'] ?? '';
$cedula = $info['cedula_juridica'] ?? '';
$telefono = $info['telefono'] ?? '';
$direccion = $info['direccion'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= notasEsc(notasNumero($nota['serie'] ?? '', $nota['consecutivo'] ?? 0)) ?> | <?= notasEsc($nombreLocal) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px; color: #173f5f; font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; }
        .nota-print { max-width: 780px; margin: 0 auto; }
        .nota-print-head { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 16px; border-bottom: 3px solid #1f83c4; }
        .nota-print-head h1 { margin: 0 0 4px; font-size: 22px; color: #12567e; }
        .nota-print-head small { display: block; color: #5f778a; line-height: 1.6; }
        .nota-print-numero { text-align: right; white-space: nowrap; }
        .nota-print-numero strong { display: block; font-size: 20px; color: #173f5f; }
        .nota-print-numero span { color: #5f778a; }
        .nota-print-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; padding: 16px 0; border-bottom: 1px solid #dce7ef; }
        .nota-print-grid span { display: block; color: #7d92a4; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
        .nota-print-grid strong { display: block; margin-top: 2px; color: #23445e; font-size: 12px; }
        .nota-print-tipo { display: inline-block; margin-top: 6px; padding: 3px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .nota-tipo-credito { background: #eaf8f2; color: #14765a; }
        .nota-tipo-debito { background: #fff4e5; color: #9a5f0b; }
        .nota-print table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .nota-print th { padding: 7px 6px; border-bottom: 2px solid #cfdce7; color: #6e8193; font-size: 10px; text-align: left; text-transform: uppercase; letter-spacing: .03em; }
        .nota-print td { padding: 7px 6px; border-bottom: 1px solid #e6eef4; font-size: 11px; }
        .nota-print .text-right { text-align: right; }
        .nota-print-totales { width: 280px; margin: 14px 0 0 auto; }
        .nota-print-totales div { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0; }
        .nota-print-totales .total { margin-top: 4px; padding-top: 8px; border-top: 2px solid #cfdce7; color: #173f5f; font-size: 15px; font-weight: 700; }
        .nota-print-pie { display: flex; justify-content: space-between; gap: 32px; margin-top: 46px; color: #6e8193; font-size: 10px; }
        .nota-print-firma { width: 44%; padding-top: 26px; border-top: 1px solid #9fb4c4; text-align: center; }
        .nota-print-aviso { margin-top: 22px; padding: 8px 10px; border-radius: 5px; background: #f5f9fc; color: #6e8193; font-size: 10px; }
        @media print { body { padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="nota-print">
    <div class="nota-print-head">
        <div>
            <h1><?= notasEsc($nombreLocal) ?></h1>
            <small><?= notasEsc($razon) ?><?= $cedula ? ' · Cédula ' . notasEsc($cedula) : '' ?><br><?= notasEsc($direccion) ?><?= $telefono ? ' · ' . notasEsc($telefono) : '' ?></small>
        </div>
        <div class="nota-print-numero">
            <strong><?= notasEsc(notasNumero($nota['serie'] ?? '', $nota['consecutivo'] ?? 0)) ?></strong>
            <span><?= notasEsc($nota['fecha_format'] ?? '') ?></span>
            <span class="nota-print-tipo <?= notasTipoClase($nota['tipo'] ?? '') ?>">Nota de <?= notasTipoTexto($nota['tipo'] ?? '') ?></span>
        </div>
    </div>

    <div class="nota-print-grid">
        <div><span>Cliente</span><strong><?= notasEsc($nota['cliente'] ?? '') ?></strong></div>
        <div><span>Teléfono</span><strong><?= notasEsc($nota['telefono'] ?? '—') ?></strong></div>
        <div><span>Factura de referencia</span><strong>#<?= notasEsc($nota['idfactura_ref'] ?? '') ?></strong></div>
        <div><span>Emitida por</span><strong><?= notasEsc($nota['usuario'] ?? '—') ?></strong></div>
        <div><span>Motivo</span><strong><?= notasEsc($nota['motivo'] ?? '') ?></strong></div>
        <div><span>Estado</span><strong><?= notasEstadoTexto($nota['estado'] ?? 1) ?></strong></div>
    </div>

    <?php if (!empty($nota['detalle'])) : ?>
        <div style="margin-top:14px"><span style="color:#7d92a4;font-size:10px;text-transform:uppercase">Descripción</span><div style="margin-top:3px"><?= notasEsc($nota['detalle']) ?></div></div>
    <?php endif; ?>

    <table>
        <thead><tr><th>Concepto</th><th class="text-right">Cantidad</th><th class="text-right">Precio</th><th class="text-right">Total</th></tr></thead>
        <tbody>
        <?php if (empty($lineas)) : ?>
            <tr><td colspan="4"><?= notasEsc($nota['motivo'] ?? 'Ajuste') ?></td></tr>
        <?php else : ?>
            <?php foreach ($lineas as $linea) : ?>
                <tr>
                    <td><?= notasEsc($linea['concepto'] ?? 'Ajuste') ?></td>
                    <td class="text-right"><?= number_format((float) ($linea['cantidad'] ?? 0), 2, '.', ',') ?></td>
                    <td class="text-right">₡<?= number_format((float) ($linea['precio_unitario'] ?? 0), 2, '.', ',') ?></td>
                    <td class="text-right">₡<?= number_format((float) ($linea['total'] ?? 0), 2, '.', ',') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="nota-print-totales">
        <div><span>Subtotal</span><span>₡<?= number_format((float) ($nota['subtotal'] ?? 0), 2, '.', ',') ?></span></div>
        <div><span>IVA</span><span>₡<?= number_format((float) ($nota['impuesto'] ?? 0), 2, '.', ',') ?></span></div>
        <div class="total"><span>Total</span><span>₡<?= number_format((float) ($nota['total'] ?? 0), 2, '.', ',') ?></span></div>
    </div>

    <div class="nota-print-aviso">Documento de ajuste asociado a la factura #<?= notasEsc($nota['idfactura_ref'] ?? '') ?>. No modifica caja ni saldo automáticamente.</div>
    <div class="nota-print-pie">
        <div class="nota-print-firma">Firma del cliente</div>
        <div class="nota-print-firma">Firma autorizada</div>
    </div>
</div>
<script>window.addEventListener("load", function () { setTimeout(function () { window.print(); }, 250); });</script>
</body>
</html>
