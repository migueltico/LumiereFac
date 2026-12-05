<?php
$saldos = $saldos ?? array();
$paginacion = $paginacion ?? array('total' => 0, 'pagina' => 1, 'porPagina' => 20);
$total = (int) ($paginacion['total'] ?? 0);
$montoListado = 0.0;
foreach ($saldos as $saldo) {
    $montoListado += (float) ($saldo['Saldo'] ?? 0);
}
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
$fecha = function ($valor) {
    $timestamp = strtotime((string) $valor);
    return $timestamp ? date('d/m/Y', $timestamp) : '—';
};
?>
<div class="saldos-favor-resumen">
    <span><strong><?= number_format($total, 0, '.', ',') ?></strong> saldo(s) encontrado(s)</span>
    <span>Total listado: <strong>₡<?= $fmt($montoListado) ?></strong></span>
</div>

<?php if (empty($saldos)) : ?>
    <div class="saldos-favor-vacio">
        <i class="bi bi-cash-stack"></i>
        <strong>No hay saldos a favor con esos filtros</strong>
        <span>Probá con otro cliente, número de factura o cambiá el estado a “Todos”.</span>
    </div>
<?php else : ?>
    <div class="table-responsive saldos-favor-tabla-wrap">
        <table class="table table-hover saldos-favor-tabla">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Cédula</th>
                    <th>Factura origen</th>
                    <th>Saldo disponible</th>
                    <th>Devolución</th>
                    <th>Vence</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($saldos as $saldo) :
                    $dias = (int) ($saldo['dias_restantes'] ?? 0);
                    $vencido = $dias < 0;
                    $venceHoy = $dias === 0;
                    if ($vencido) {
                        $estadoTexto = 'Vencido';
                        $estadoClase = 'saldos-favor-badge-vencido';
                        $venceTexto = 'Venció el ' . $fecha($saldo['fechaMaxReclamo'] ?? '');
                    } elseif ($venceHoy) {
                        $estadoTexto = 'Vence hoy';
                        $estadoClase = 'saldos-favor-badge-hoy';
                        $venceTexto = 'Hoy';
                    } else {
                        $estadoTexto = 'Vigente';
                        $estadoClase = 'saldos-favor-badge-vigente';
                        $venceTexto = $fecha($saldo['fechaMaxReclamo'] ?? '') . ' · ' . $dias . ' día(s)';
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) ($saldo['nombre'] ?? 'Cliente sin nombre'), ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($saldo['telefono']) || !empty($saldo['email'])) : ?>
                                <small class="saldos-favor-contacto">
                                    <?= htmlspecialchars(trim((string) (($saldo['telefono'] ?? '') . ' ' . ($saldo['email'] ?? ''))), ENT_QUOTES, 'UTF-8') ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string) (($saldo['cedula'] ?? '') !== '' ? $saldo['cedula'] : '—'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="saldos-favor-fac">#<?= (int) ($saldo['fac'] ?? 0) ?></span></td>
                        <td><strong class="saldos-favor-monto">₡<?= $fmt($saldo['Saldo'] ?? 0) ?></strong></td>
                        <td><?= $fecha($saldo['fechaDevolucion'] ?? '') ?></td>
                        <td><?= htmlspecialchars($venceTexto, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="saldos-favor-badge <?= $estadoClase ?>"><?= $estadoTexto ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../shared/paginacion.php'; ?>
