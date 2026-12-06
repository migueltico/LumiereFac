<?php
$puedeGuiaFacturacion = isset($_SESSION['permisos']) && is_array($_SESSION['permisos']) && array_key_exists('fac_modulo', $_SESSION['permisos']);
?>
<section class="topbar bg-primary">
    <button class="btn btn-primary d-block " id="btn_menu_toggle" style="font-size: 1.8rem;"><?= $icons['list'] ?></button>
    <div class="topbar-actions">
        <?php if ($puedeGuiaFacturacion) : ?>
        <button type="button" class="topbar-action" id="btnGuiaFacturacion" title="Repetir la guía de facturación">
            <?= $icons['compass'] ?? '<i class="bi bi-compass"></i>' ?><span>Guía</span>
        </button>
        <?php endif; ?>
        <a href="/wiki" class="topbar-action" title="Abrir la wiki del sistema">
            <?= $icons['book'] ?? '<i class="bi bi-book"></i>' ?><span>Wiki</span>
        </a>
        <span class="topbar-version" title="Versión actual del sistema"><?= \config\version::label() ?></span>
    </div>
</section>
