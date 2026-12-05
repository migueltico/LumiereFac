<?php
$stats = $stats ?? array('saldos' => 0, 'clientes' => 0, 'total' => 0, 'vigentes' => 0, 'monto_vigente' => 0, 'vencidos' => 0);
$filtrosSaldos = $filtrosSaldos ?? array('busqueda' => '', 'estado' => 'todos', 'porPagina' => 20);
$paginacion = $paginacion ?? array('total' => 0, 'pagina' => 1, 'porPagina' => 20);
$estadoActual = (string) ($filtrosSaldos['estado'] ?? 'todos');
$porPaginaActual = (int) ($filtrosSaldos['porPagina'] ?? 20);
$fmt = function ($valor) {
    return number_format((float) $valor, 2, '.', ',');
};
?>
<div class="saldos-favor-hub">
    <div class="saldos-favor-head">
        <div>
            <span class="saldos-favor-eyebrow"><i class="bi bi-cash-coin"></i> Facturación</span>
            <h3>Saldos a favor</h3>
            <p>Consultá los clientes con saldo pendiente de devoluciones y su fecha límite para usarlo.</p>
        </div>
        <span class="saldos-favor-note"><i class="bi bi-info-circle"></i> El saldo se aplica al seleccionar la factura de origen al facturar.</span>
    </div>

    <div class="saldos-favor-stats">
        <div class="saldos-favor-stat">
            <span>Clientes con saldo</span>
            <strong><?= number_format((int) $stats['clientes'], 0, '.', ',') ?></strong>
            <small><?= number_format((int) $stats['saldos'], 0, '.', ',') ?> saldo(s) registrado(s)</small>
        </div>
        <div class="saldos-favor-stat saldos-favor-stat-ok">
            <span>Saldos vigentes</span>
            <strong><?= number_format((int) $stats['vigentes'], 0, '.', ',') ?></strong>
            <small>Se pueden usar hoy</small>
        </div>
        <div class="saldos-favor-stat saldos-favor-stat-money">
            <span>Monto vigente</span>
            <strong>₡<?= $fmt($stats['monto_vigente']) ?></strong>
            <small>Disponible para aplicar</small>
        </div>
        <div class="saldos-favor-stat saldos-favor-stat-warn">
            <span>Saldos vencidos</span>
            <strong><?= number_format((int) $stats['vencidos'], 0, '.', ',') ?></strong>
            <small>Ya no se pueden reclamar</small>
        </div>
    </div>

    <form id="saldosFavorForm" class="saldos-favor-filtros" autocomplete="off">
        <label class="saldos-favor-campo saldos-favor-buscar">
            <span>Buscar cliente</span>
            <div class="saldos-favor-search-wrap">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control form-control-sm" id="saldosFavorBusqueda" name="busqueda"
                       placeholder="Nombre, cédula, teléfono o número de factura…"
                       value="<?= htmlspecialchars((string) ($filtrosSaldos['busqueda'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </label>
        <label class="saldos-favor-campo">
            <span>Estado</span>
            <select class="form-control form-control-sm" id="saldosFavorEstado" name="estado">
                <option value="vigentes" <?= $estadoActual === 'vigentes' ? 'selected' : '' ?>>Solo vigentes</option>
                <option value="vencidos" <?= $estadoActual === 'vencidos' ? 'selected' : '' ?>>Solo vencidos</option>
                <option value="todos" <?= $estadoActual === 'todos' ? 'selected' : '' ?>>Todos</option>
            </select>
        </label>
        <label class="saldos-favor-campo saldos-favor-porpagina">
            <span>Mostrar</span>
            <select class="form-control form-control-sm" id="saldosFavorPorPagina" name="porPagina">
                <?php foreach (array(20, 50, 100) as $n) : ?>
                    <option value="<?= $n ?>" <?= $porPaginaActual === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="saldos-favor-acciones">
            <button type="submit" class="btn btn-primary btn-sm" id="saldosFavorBuscarBtn"><i class="bi bi-search"></i> Buscar</button>
            <button type="button" class="btn btn-link btn-sm" id="saldosFavorLimpiar">Limpiar</button>
        </div>
    </form>

    <div id="saldosFavorResultado" data-total="<?= (int) ($paginacion['total'] ?? 0) ?>">
        <?php include __DIR__ . '/saldosFavorResultado.php'; ?>
    </div>
</div>
