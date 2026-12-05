<?php
require_once __DIR__ . '/notasHelpers.php';
$filas = $filas ?? ($data ?? array());
$total = (int) ($total ?? count($filas));
$pagina = (int) ($page ?? 1);
$porPagina = (int) ($perPage ?? 25);
$resumen = $resumen ?? array('creditos' => 0, 'debitos' => 0, 'cantidad' => 0);
?>
<div id="notasResultado" data-total="<?= $total ?>" data-page="<?= $pagina ?>" data-per-page="<?= $porPagina ?>"
     data-resumen="<?= notasEsc(json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
    <div class="table-responsive">
        <table class="table notas-tabla mb-0">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Tipo</th>
                    <th>Factura</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th class="text-right">Total</th>
                    <th>Estado</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody id="notasTablaBody">
                <?php if (empty($filas)) : ?>
                    <tr><td colspan="8"><div class="notas-vacio"><i class="bi bi-journal-x"></i><strong>No hay notas en este período</strong><span>Probá ampliando las fechas o cambiando los filtros.</span></div></td></tr>
                <?php else : ?>
                    <?php foreach ($filas as $nota) : ?>
                        <tr data-idnota="<?= (int) $nota['idnota'] ?>" class="<?= (int) $nota['estado'] === 2 ? 'nota-anulada' : '' ?>">
                            <td><strong><?= notasEsc(notasNumero($nota['serie'], $nota['consecutivo'])) ?></strong></td>
                            <td><span class="nota-tipo <?= notasTipoClase($nota['tipo']) ?>"><?= notasTipoTexto($nota['tipo']) ?></span></td>
                            <td>#<?= notasEsc($nota['idfactura_ref']) ?></td>
                            <td><?= notasEsc($nota['cliente']) ?></td>
                            <td class="text-nowrap"><?= notasEsc($nota['fecha_format']) ?></td>
                            <td class="text-right"><strong>₡<?= number_format((float) $nota['total'], 2, '.', ',') ?></strong></td>
                            <td>
                                <span class="nota-estado <?= (int) $nota['estado'] === 2 ? 'nota-estado-anulada' : 'nota-estado-emitida' ?>"><?= notasEstadoTexto($nota['estado']) ?></span>
                                <?php if (!empty($nota['fe_estado'])) : ?>
                                    <span class="badge <?= notasFeClase($nota['fe_estado']) ?> ml-1">FE: <?= notasEsc(notasFeTexto($nota['fe_estado'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-sm btn-link nota-detalle-btn" data-id="<?= (int) $nota['idnota'] ?>">Detalle</button>
                                <a class="btn btn-sm btn-link" href="/notas/imprimir?id=<?= (int) $nota['idnota'] ?>" target="_blank" rel="noopener">PDF</a>
                                <?php if ((int) $nota['estado'] === 1) : ?>
                                    <button type="button" class="btn btn-sm btn-link text-danger nota-anular-btn" data-id="<?= (int) $nota['idnota'] ?>">Anular</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="notas-pie">
        <span>Mostrando <strong id="notaMostrados"><?= count($filas) ?></strong> de <strong id="notaTotal"><?= number_format($total, 0, '.', ',') ?></strong></span>
        <button type="button" class="btn btn-sm btn-outline-primary <?= count($filas) < $total ? '' : 'd-none' ?>" id="btnCargarMasNotas"><i class="bi bi-arrow-down-circle"></i> Cargar más</button>
    </div>
</div>
