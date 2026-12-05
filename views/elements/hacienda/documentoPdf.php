<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #222; font-size: 12px; }
        h2 { margin: 0 0 4px; font-size: 20px; }
        .muted { color: #666; }
        .box { border: 1px solid #ddd; padding: 10px; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #ddd; padding: 6px 4px; text-align: left; }
        th { background: #f3f3f3; }
        .right { text-align: right; }
        .total { font-size: 16px; font-weight: bold; }
        .footer { margin-top: 18px; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <h2><?= htmlspecialchars($emisor['razon_social'] ?? $emisor['nombre_local'] ?? 'Emisor', ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="muted"><?= htmlspecialchars($emisor['cedula_juridica'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($emisor['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
    <div class="muted"><?= htmlspecialchars($emisor['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($emisor['correo_info'] ?? $emisor['correo_venta'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

    <div class="box">
        <strong><?= $doc['tipo'] === 'TE' ? 'Tiquete electrónico' : 'Factura electrónica' ?> #<?= htmlspecialchars((string) $factura['consecutivo'], ENT_QUOTES, 'UTF-8') ?></strong><br>
        Clave: <?= htmlspecialchars($doc['clave'], ENT_QUOTES, 'UTF-8') ?><br>
        Fecha: <?= htmlspecialchars(date('d/m/Y h:i A', strtotime($factura['fecha'])), ENT_QUOTES, 'UTF-8') ?><br>
        Cliente: <?= htmlspecialchars($factura['cliente_nombre'] ?? $factura['cliente'] ?? 'Cliente', ENT_QUOTES, 'UTF-8') ?><br>
        Estado Hacienda: <?= htmlspecialchars($doc['estado'], ENT_QUOTES, 'UTF-8') ?>
    </div>

    <table>
        <thead><tr><th>Cant.</th><th>Descripción</th><th class="right">Precio sin IVA</th><th class="right">Total con IVA</th></tr></thead>
        <tbody>
        <?php foreach ($detalles as $linea) : ?>
            <tr>
                <td><?= (int) $linea['cantidad'] ?></td>
                <td><?= htmlspecialchars($linea['descripcion'] ?: $linea['descripcion_short'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="right">₡<?= number_format((float) $linea['precio'], 2, '.', ',') ?></td>
                <td class="right">₡<?= number_format((float) $linea['total'], 2, '.', ',') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php
    $totalPdf = (float) $factura['total'];
    $ivaPdf = (float) ($factura['impuesto'] ?? 0);
    $envioPdf = (float) ($factura['monto_envio'] ?? 0);
    $subtotalPdf = $totalPdf - $ivaPdf - $envioPdf;
    ?>
    <p class="right">Subtotal sin IVA: ₡<?= number_format($subtotalPdf, 2, '.', ',') ?></p>
    <p class="right">IVA: ₡<?= number_format($ivaPdf, 2, '.', ',') ?></p>
    <?php if ($envioPdf > 0) : ?>
        <p class="right">Envío: ₡<?= number_format($envioPdf, 2, '.', ',') ?></p>
    <?php endif; ?>
    <p class="right total">Total: ₡<?= number_format($totalPdf, 2, '.', ',') ?></p>
    <div class="footer">
        Documento electrónico del ambiente de <?= ($doc['ambiente'] ?? 'staging') === 'production' ? 'producción' : 'pruebas' ?>. Consulte el estado en Hacienda con la clave indicada.
    </div>
</body>
</html>
