<?php
$entregas = $entregas ?? array();
$busqueda = $busqueda ?? '';
$total = (int) ($total ?? count($entregas));
$pagina = (int) ($pagina ?? 1);
$paginas = (int) ($paginas ?? 1);
$porPagina = (int) ($porPagina ?? 8);
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
$desde = $total > 0 ? (($pagina - 1) * $porPagina) + 1 : 0;
$hasta = min($total, $pagina * $porPagina);
?>
<div class="entrega-panel-resumen">
    <span><strong><?= $total ?></strong> envío(s) pendiente(s)</span>
    <?php if ($total > 0) : ?><span>Mostrando <?= $desde ?>–<?= $hasta ?>. Los más recientes primero.</span><?php endif; ?>
</div>
<?php if (empty($entregas)) : ?>
    <div class="entrega-panel-vacio">
        <i class="bi bi-check2-circle"></i>
        <strong>No hay envíos pendientes</strong>
        <span>Los envíos ya registrados o cancelados no aparecen aquí.</span>
    </div>
<?php else : ?>
    <div class="entrega-panel-lista">
        <?php foreach ($entregas as $entrega) :
            $saldo = max(0, (float) ($entrega['saldo'] ?? 0));
            $pagada = $saldo <= 0.005;
            ?>
            <div class="entrega-panel-item">
                <div class="entrega-panel-info">
                    <div class="entrega-panel-top">
                        <strong>#<?= (int) $entrega['consecutivo'] ?></strong>
                        <span class="entrega-panel-fecha"><?= htmlspecialchars((string) ($entrega['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="entrega-panel-cliente"><?= htmlspecialchars((string) ($entrega['nombre'] ?? 'Cliente'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="entrega-panel-meta">
                        <span>Total: <strong>₡<?= $fmt($entrega['total'] ?? 0) ?></strong></span>
                        <span>Saldo: <strong class="<?= $pagada ? 'entrega-saldo-ok' : 'entrega-saldo-pendiente' ?>">₡<?= $fmt($saldo) ?></strong></span>
                    </div>
                </div>
                <div class="entrega-panel-acciones">
                    <span class="entrega-panel-estado <?= $pagada ? 'entrega-panel-listo' : 'entrega-panel-cobrar' ?>">
                        <?= $pagada ? 'Pagada' : 'Por cobrar' ?>
                    </span>
                    <?php if ($saldo > 0.005 && !empty($_SESSION['permisos']['Apartados_modulo'])) : ?>
                        <button type="button" class="btn btn-primary btn-sm cobrarEnvioPendiente"
                                data-fac="<?= (int) $entrega['consecutivo'] ?>"
                                data-total="<?= (float) $entrega['total'] ?>"
                                data-abonado="<?= (float) ($entrega['pagado'] ?? 0) ?>"
                                data-saldo="<?= $saldo ?>">
                            <i class="bi bi-cash-coin"></i> Cobrar saldo
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm abonarEnvioPendiente"
                                data-fac="<?= (int) $entrega['consecutivo'] ?>"
                                data-total="<?= (float) $entrega['total'] ?>"
                                data-abonado="<?= (float) ($entrega['pagado'] ?? 0) ?>"
                                data-saldo="<?= $saldo ?>">
                            <i class="bi bi-piggy-bank"></i> Abonar
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-success btn-sm marcarEnvioRealizado" data-fac="<?= (int) $entrega['consecutivo'] ?>">
                        <i class="bi bi-truck"></i> Marcar enviado
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($paginas > 1) : ?>
        <div class="entrega-panel-paginacion">
            <button type="button" class="btn btn-outline-secondary btn-sm entregaPanelPagina" data-page="<?= max(1, $pagina - 1) ?>" <?= $pagina <= 1 ? 'disabled' : '' ?>>
                <i class="bi bi-chevron-left"></i> Anterior
            </button>
            <span>Página <?= $pagina ?> de <?= $paginas ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm entregaPanelPagina" data-page="<?= min($paginas, $pagina + 1) ?>" <?= $pagina >= $paginas ? 'disabled' : '' ?>>
                Siguiente <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    <?php endif; ?>
<?php endif; ?>
