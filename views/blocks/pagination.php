<?php
/*
 * Paginación compartida.
 * Muestra una ventana de páginas (primera/última + alrededor de la actual)
 * con elipsis, selector de filas por página y salto directo a una página.
 *
 * El contexto se puede cambiar antes de incluir el bloque:
 *   $paginationContext = 'clientes';
 */
if ($paginationInfo['error'] == 0) :
    $paginationContext = isset($paginationContext) ? $paginationContext : 'inventario';
    $totalPaginas = max(1, (int) $paginationInfo['paginacion']['paginas']);
    $paginaActual = min(max((int) $paginationInfo['nowPage'], 1), $totalPaginas);
    $porPagina    = isset($paginationInfo['paginacion']['limit']) ? (int) $paginationInfo['paginacion']['limit'] : 20;
    $ventana = 2; // páginas a cada lado de la actual
    $borde   = 1; // páginas fijas en los extremos
    $opcionesPorPagina = array(20, 50, 100, 500);

    if ($totalPaginas > 1) :
        $visibles = [];
        for ($p = 1; $p <= min($borde, $totalPaginas); $p++) {
            $visibles[$p] = true;
        }
        for ($p = max(1, $totalPaginas - $borde + 1); $p <= $totalPaginas; $p++) {
            $visibles[$p] = true;
        }
        for ($p = max(1, $paginaActual - $ventana); $p <= min($totalPaginas, $paginaActual + $ventana); $p++) {
            $visibles[$p] = true;
        }
        if ($totalPaginas <= 7) {
            for ($p = 1; $p <= $totalPaginas; $p++) {
                $visibles[$p] = true;
            }
        }
        $paginas = array_keys($visibles);
        sort($paginas);
?>
<nav aria-label="Paginación de resultados">
  <ul class="pagination modern-pagination pagination_<?= $paginationContext ?>">
    <li class="page-item page-perpage">
      <span class="pagination-perpage">
        <span class="pagination-perpage-label">Filas</span>
        <select class="paginationPerPage" aria-label="Filas por página">
          <?php foreach ($opcionesPorPagina as $opcion) : ?>
            <option value="<?= $opcion ?>" <?= $opcion == $porPagina ? 'selected' : '' ?>><?= $opcion ?></option>
          <?php endforeach; ?>
        </select>
      </span>
    </li>
    <li class="page-item paginationItem page-first <?= $paginaActual <= 1 ? 'disabled' : '' ?>"
        data-page="1" <?= $paginaActual <= 1 ? 'aria-disabled="true"' : '' ?>>
      <a class="page-link" href="#" aria-label="Primera página">&laquo;</a>
    </li>
    <li class="page-item paginationItem page-prev <?= $paginaActual <= 1 ? 'disabled' : '' ?>"
        data-page="<?= max(1, $paginaActual - 1) ?>" <?= $paginaActual <= 1 ? 'aria-disabled="true"' : '' ?>>
      <a class="page-link" href="#" aria-label="Página anterior">&lsaquo;</a>
    </li>
    <?php $anterior = 0; ?>
    <?php foreach ($paginas as $p) : ?>
      <?php if ($anterior && $p - $anterior > 1) : ?>
        <li class="page-item disabled ellipsis"><span class="page-link">&hellip;</span></li>
      <?php endif; ?>
      <li class="page-item paginationItem paginationBtn <?= $p == $paginaActual ? 'active' : '' ?>"
          data-page="<?= $p ?>" <?= $p == $paginaActual ? 'aria-current="page"' : '' ?>>
        <a class="page-link" href="#"><?= $p ?></a>
      </li>
      <?php $anterior = $p; ?>
    <?php endforeach; ?>
    <li class="page-item paginationItem page-next <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>"
        data-page="<?= min($totalPaginas, $paginaActual + 1) ?>" <?= $paginaActual >= $totalPaginas ? 'aria-disabled="true"' : '' ?>>
      <a class="page-link" href="#" aria-label="Página siguiente">&rsaquo;</a>
    </li>
    <li class="page-item paginationItem page-last <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>"
        data-page="<?= $totalPaginas ?>" <?= $paginaActual >= $totalPaginas ? 'aria-disabled="true"' : '' ?>>
      <a class="page-link" href="#" aria-label="Última página">&raquo;</a>
    </li>
    <li class="page-item page-jump">
      <span class="pagination-jump">
        <span class="pagination-jump-label">Ir a</span>
        <input type="number" class="paginationJumpInput" data-total="<?= $totalPaginas ?>"
               min="1" max="<?= $totalPaginas ?>" step="1" inputmode="numeric" placeholder="&mdash;"
               aria-label="Escribir el número de página">
        <button type="button" class="paginationJumpBtn" aria-label="Ir a la página escrita">Ir</button>
      </span>
    </li>
  </ul>
</nav>
<?php
    endif;
endif;
?>
