<?php
/**
 * Paginación reutilizable.
 * Espera $paginacion = ['total'=>int,'pagina'=>int,'porPagina'=>int].
 * Los botones usan data-page; cada sección decide cómo recargar.
 */
$p = $paginacion ?? array();
$total = max(0, (int) ($p['total'] ?? 0));
$pagina = max(1, (int) ($p['pagina'] ?? 1));
$porPagina = max(1, (int) ($p['porPagina'] ?? 20));
$totalPaginas = max(1, (int) ceil($total / $porPagina));
$pagina = min($pagina, $totalPaginas);
$desde = $total > 0 ? (($pagina - 1) * $porPagina) + 1 : 0;
$hasta = min($total, $pagina * $porPagina);

if ($total <= 0) {
    return;
}

$inicio = max(1, $pagina - 2);
$fin = min($totalPaginas, $pagina + 2);
?>
<div class="tabla-paginacion">
    <div class="tabla-paginacion-info">
        Mostrando <strong><?= $desde ?>–<?= $hasta ?></strong> de <strong><?= $total ?></strong>
    </div>
    <?php if ($totalPaginas > 1) : ?>
        <nav aria-label="Paginación de resultados">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                    <button type="button" class="page-link pagina-btn" data-page="<?= $pagina - 1 ?>" aria-label="Anterior">&laquo;</button>
                </li>
                <?php if ($inicio > 2) : ?>
                    <li class="page-item"><button type="button" class="page-link pagina-btn" data-page="1">1</button></li>
                    <?php if ($inicio > 3) : ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    <?php endif; ?>
                <?php endif; ?>
                <?php for ($n = $inicio; $n <= $fin; $n++) : ?>
                    <li class="page-item <?= $n === $pagina ? 'active' : '' ?>">
                        <button type="button" class="page-link pagina-btn" data-page="<?= $n ?>" <?= $n === $pagina ? 'aria-current="page"' : '' ?>><?= $n ?></button>
                    </li>
                <?php endfor; ?>
                <?php if ($fin < $totalPaginas - 1) : ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                    <li class="page-item"><button type="button" class="page-link pagina-btn" data-page="<?= $totalPaginas ?>"><?= $totalPaginas ?></button></li>
                <?php endif; ?>
                <li class="page-item <?= $pagina >= $totalPaginas ? 'disabled' : '' ?>">
                    <button type="button" class="page-link pagina-btn" data-page="<?= $pagina + 1 ?>" aria-label="Siguiente">&raquo;</button>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
