<?php
$bloques = $bloques ?? array();
$busqueda = trim((string) ($busqueda ?? ''));
?>
<div class="cambios-saldos-resultado">
    <?php if ($busqueda === '') : ?>
        <div class="cambios-saldos-empty">
            <i class="bi bi-person-lines-fill"></i>
            <strong>Buscá un cliente para ver sus facturas</strong>
            <span>Podés buscar por nombre, cédula o número de factura. Te mostramos sus últimas facturas y cuáles tienen saldo a favor disponible.</span>
        </div>
    <?php elseif (empty($bloques)) : ?>
        <div class="cambios-saldos-empty">
            <i class="bi bi-search"></i>
            <strong>No encontramos ese cliente</strong>
            <span>Probá con el nombre completo, la cédula o el número de factura.</span>
        </div>
    <?php else : ?>
        <?php foreach ($bloques as $bloque) : ?>
            <?php
            $cliente = $bloque['cliente'] ?? array();
            $facturas = $bloque['facturas'] ?? array();
            $totalSaldo = 0.0;
            foreach ($facturas as $f) $totalSaldo += (float) ($f['saldo_favor'] ?? 0);
            ?>
            <div class="cambios-cliente-bloque">
                <div class="cambios-cliente-cabecera">
                    <span class="cambio-saldo-avatar"><?= htmlspecialchars(mb_substr((string) ($cliente['nombre'] ?? 'C'), 0, 1), ENT_QUOTES, 'UTF-8') ?></span>
                    <div class="cambios-cliente-datos">
                        <strong><?= htmlspecialchars((string) ($cliente['nombre'] ?? 'Cliente'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <small>
                            <?php if (!empty($cliente['cedula'])) : ?>Cédula <?= htmlspecialchars((string) $cliente['cedula'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                            <?php if (!empty($cliente['telefono'])) : ?> · <?= htmlspecialchars((string) $cliente['telefono'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        </small>
                    </div>
                    <span class="cambios-cliente-saldo <?= $totalSaldo > 0 ? 'tiene-saldo' : '' ?>">
                        <strong>₡<?= number_format($totalSaldo, 2, '.', ',') ?></strong>
                        <small>saldo a favor</small>
                    </span>
                </div>

                <div class="cambios-facturas-cliente">
                    <?php foreach ($facturas as $factura) : ?>
                        <?php
                        $saldo = (float) ($factura['saldo_favor'] ?? 0);
                        $tieneSaldo = $saldo > 0;
                        $tipo = (int) ($factura['tipo'] ?? 0);
                        $tipoTexto = $tipo === 1 ? 'Local' : ($tipo === 2 ? 'Envío' : ($tipo === 3 ? 'Apartado' : 'Factura'));
                        ?>
                        <?php if ($tieneSaldo) : ?>
                            <button type="button"
                                    class="cambio-saldo-item"
                                    data-fac="<?= (int) $factura['consecutivo'] ?>"
                                    data-saldo="<?= number_format($saldo, 2, '.', '') ?>"
                                    data-idcliente="<?= (int) ($cliente['idcliente'] ?? 0) ?>"
                                    data-cliente="<?= htmlspecialchars((string) ($cliente['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <span class="cambio-saldo-tipo"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cambio-saldo-info">
                                    <strong>Factura #<?= (int) $factura['consecutivo'] ?></strong>
                                    <small><?= htmlspecialchars((string) ($factura['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · saldo a favor disponible</small>
                                </span>
                                <span class="cambio-saldo-monto">
                                    <strong>₡<?= number_format($saldo, 2, '.', ',') ?></strong>
                                    <small class="text-success">Usar saldo</small>
                                </span>
                                <span class="cambio-saldo-action"><i class="bi bi-arrow-right-circle"></i></span>
                            </button>
                        <?php else : ?>
                            <div class="cambio-saldo-item cambio-saldo-item-sin">
                                <span class="cambio-saldo-tipo"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cambio-saldo-info">
                                    <strong>Factura #<?= (int) $factura['consecutivo'] ?></strong>
                                    <small><?= htmlspecialchars((string) ($factura['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
                                </span>
                                <span class="cambio-saldo-sin-saldo">Sin saldo a favor</span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($clientes ?? array()) > count($bloques ?? array())) : ?>
            <small class="cambios-saldos-mas">Hay más clientes con ese criterio. Afiná la búsqueda.</small>
        <?php endif; ?>
    <?php endif; ?>
</div>
