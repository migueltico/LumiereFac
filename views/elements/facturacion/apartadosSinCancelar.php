<div class="card sec-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h4 class="sec-title"><i class="bi bi-bookmark-check"></i> Apartados</h4>
        <span class="sec-count" id="apartadosTotal"><?= (int) ($paginacion['total'] ?? 0) ?> apartados<?= !empty($apartadosTodosUsuarios) ? ' · todos los usuarios' : '' ?></span>
    </div>
    <div class="card-body">
        <div class="sec-toolbar">
            <form id="apartadosFiltros" class="sec-filtros">
                <label class="filtro-campo filtro-busqueda">
                    <span>Buscar</span>
                    <input type="search" class="form-control form-control-sm" name="busqueda" id="apartadosBuscar"
                           placeholder="Número de factura o cliente…" value="<?= htmlspecialchars($apartadosBusqueda ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label class="filtro-campo">
                    <span>Estado</span>
                    <select class="form-control form-control-sm" name="estadoApartado" id="apartadosEstado">
                        <option value="abiertos" <?= ($apartadosEstado ?? 'abiertos') === 'abiertos' ? 'selected' : '' ?>>Con saldo pendiente</option>
                        <option value="vencidos" <?= ($apartadosEstado ?? '') === 'vencidos' ? 'selected' : '' ?>>Vencidos</option>
                        <option value="pagados" <?= ($apartadosEstado ?? '') === 'pagados' ? 'selected' : '' ?>>Pagados</option>
                        <option value="todos" <?= ($apartadosEstado ?? '') === 'todos' ? 'selected' : '' ?>>Todos</option>
                    </select>
                </label>
                <label class="filtro-campo">
                    <span>Mostrar</span>
                    <select class="form-control form-control-sm" name="porPagina" id="apartadosPorPagina">
                        <?php foreach (array(20, 50, 100) as $n) : ?>
                            <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="sec-acciones">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                    <button type="button" class="btn btn-link btn-sm" id="apartadosLimpiar">Limpiar</button>
                </div>
            </form>
            <div class="sec-resumen" id="apartadosResumen"><?= (int) ($paginacion['total'] ?? 0) ?> apartado(s)<?= !empty($apartadosTodosUsuarios) ? ' · alcance de administrador (todos los usuarios)' : '' ?></div>
        </div>
        <div id="apartadosTablaWrap">
            <?php include __DIR__ . '/apartadosRows.php'; ?>
        </div>
    </div>
</div>

<?php include_once(self::modal('modalDetalleFactura')) ?>

