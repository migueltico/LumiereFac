<?php
$esAdminMenu = \config\Permissions::isAdmin();
$puedeMenu = function ($permiso) use ($esAdminMenu) {
    return $esAdminMenu || !empty($_SESSION['permisos'][$permiso]);
};
$puedeAlgunoMenu = function (array $permisos) use ($esAdminMenu) {
    if ($esAdminMenu) return true;
    foreach ($permisos as $permiso) {
        if (!empty($_SESSION['permisos'][$permiso])) return true;
    }
    return false;
};
?>
<div class="menuContainer" id="menuContainerId">
    <?php if (isset($_SESSION["db"])) :   ?>
        <?php if ($_SESSION["db"] == 'TestDB' || $_SESSION["db"] == 'TestDB2') :   ?>
            <div style="font-weight:bold;width: 100%;padding-top:10px;padding-bottom:10px;background:yellow;color:black;text-align:center;">
                <p class="mb-0">Entorno de Pruebas</p>
                <span><?= $_SERVER['SERVER_NAME'] ?></span>
            </div>
        <?php endif;  ?>
    <?php endif;  ?>
    <div style="font-weight:bold;width: 100%;padding-top:10px;padding-bottom:10px;margin-top:10px;text-align:center;">
        <p class="mb-0"><?= $_SESSION["db"] ?></p>
    </div>
    <div>
        <div class="perfil mt-3 mb-1">
            <img src="public/assets/img/perfil_no_found.jpg" alt="Perfil">
            <div class="dropdown">
                <button style="color:white" class="btn dropdown-toggle mt-1" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <?= isset($_SESSION["nombre"]) ? $_SESSION["nombre"] : 'Usuario' ?>
                </button>
                <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                    <a class="dropdown-item" id="change_user_pass" href="#" data-toggle="modal" data-target="#perfil_editPerfil" data-iduser='<?= $_SESSION["id"] ?>'>Editar perfil</a>
                    <hr>
                    <i class="dropdown-item"'>usuario: <?= $_SESSION["usuario"] ?></i>
                </div>
            </div>
        </div>
    </div>
    <ul class="main_menu" id="main_menu">
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['dashboard'] ?></span><span>Dashboard</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">

                <li data-functionName="0" data-linkto="/dashboard/general" class="dataLink"><span class="spanStyleMenu"></span><span>General</span><span></span></li>
                <li data-functionName="0" data-linkto="/dashboard/productos" class="dataLink"><span class="spanStyleMenu"></span><span>Productos</span><span></span></li>
                <li data-functionName="0" data-linkto="/dashboard/vendedores" class="dataLink"><span class="spanStyleMenu"></span><span>Vendedores</span><span></span></li>
                <li data-functionName="0" data-linkto="/dashboard/mensuales" class="dataLink"><span class="spanStyleMenu"></span><span>Mensuales</span><span></span></li>
            </ul>
        </li>
        <?php if ($esAdminMenu || $puedeAlgunoMenu(array('general_modulo','gastos_modulo','catpre_modulo','cattalla_modulo','descuento_modulo','descuento_lote_modulo','ofertas_modulo'))) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['gear'] ?></span><span>Admin</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('general_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/general" class="dataLink"><span class="spanStyleMenu"></span><span>General</span><span></span></li>
                <?php endif; ?>
                <?php if ($esAdminMenu) :  ?>
                    <li data-functionName="0" data-linkto="/admin/configuracion" class="dataLink"><span class="spanStyleMenu"></span><span>Configuración del sistema</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('gastos_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/gastos" class="dataLink"><span class="spanStyleMenu"></span><span>Gastos</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('catpre_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/categoriaprecios" class="dataLink"><span class="spanStyleMenu"></span><span>Categorias de precios</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('cattalla_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/categoriastallas" class="dataLink"><span class="spanStyleMenu"></span><span>Categorias y Tallas</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('descuento_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/descuentos" class="dataLink"><span class="spanStyleMenu"></span><span>Descuentos</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('descuento_lote_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/descuentos/lote" class="dataLink"><span class="spanStyleMenu"></span><span>Descuentos por Lote</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('ofertas_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/admin/ofertas" class="dataLink"><span class="spanStyleMenu"></span><span>Ofertas</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if ($puedeAlgunoMenu(array('fac_modulo','caja_modulo','fac_pend_modulo','historial_diario_modulo','Apartados_modulo','reprint_modulo','reportes_modulo','notas_modulo'))) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['calc'] ?></span><span>Facturacion</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('fac_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/facturar" class="dataLink"><span class="spanStyleMenu"></span><span>Facturar</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('fac_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/saldos-favor" class="dataLink"><span class="spanStyleMenu"></span><span>Saldos a favor</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('caja_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/cajas" class="dataLink"><span class="spanStyleMenu"></span><span>Cajas</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('fac_pend_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/pendientes" class="dataLink"><span class="spanStyleMenu"></span><span>Entregas y pendientes</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('historial_diario_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/historial/diario" class="dataLink"><span class="spanStyleMenu"></span><span>Historial de Facturas</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('Apartados_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/historial/apartados" class="dataLink"><span class="spanStyleMenu"></span><span>Apartados</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('reprint_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/facturacion/reprint" class="dataLink"><span class="spanStyleMenu"></span><span>Reimpresion de facturas</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('reportes_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/reportes" class="dataLink"><span class="spanStyleMenu"></span><span>Reportes</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeAlgunoMenu(array('notas_modulo','fac_modulo','reportes_modulo'))) :  ?>
                    <li data-functionName="0" data-linkto="/notas" class="dataLink"><span class="spanStyleMenu"></span><span>Notas</span><span></span></li>
                <?php endif; ?>

            </ul>
        </li>
        <?php endif; ?>
        <?php if ($puedeAlgunoMenu(array('inv_modulo','stock_modulo','compras_modulo','impr_modulo'))) : ?>
        <li>
            <a class="btnSlideDown" href="/inventario"><span><?= $icons['box'] ?></span><span>Inventario</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('inv_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/inventario/listarproductos" class="dataLink"><span class="spanStyleMenu"></span><span>Lista de Productos</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('stock_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/inventario/addstock" class="dataLink"><span class="spanStyleMenu"></span><span>Stock y Precios</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('inv_modulo') || $puedeMenu('compras_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/inventario/compras" class="dataLink"><span class="spanStyleMenu"></span><span>Compras</span><span></span></li>
                <?php endif; ?>
                <?php if ($puedeMenu('impr_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/inventario/impresion/etiquetas" class="dataLink"><span class="spanStyleMenu"></span><span>Impresion de etiquetas</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if ($puedeMenu('clientes_modulo')) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['clients'] ?></span><span>Clientes</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('clientes_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/clientes/lista" class="dataLink"><span class="spanStyleMenu"></span><span>Lista de Clientes</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if ($puedeMenu('usuarios_modulo')) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['users'] ?></span><span>Usuarios</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('usuarios_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/usuarios" class="dataLink"><span class="spanStyleMenu"></span><span>Lista de Usuarios</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if ($esAdminMenu || $puedeMenu('rol_modulo')) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['lock'] ?></span><span>Permisos</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('rol_modulo') || $_SESSION['idrol'] == 1) :  ?>
                    <li data-functionName="0" data-linkto="/roles" class="dataLink"><span class="spanStyleMenu"></span><span>Permisos por rol</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if ($puedeMenu('historial_modulo')) : ?>
        <li>
            <a class="btnSlideDown" href="/dashboard"><span><?= $icons['history'] ?></span><span>Historial</span><span class="menu_down"><?= $icons['arrow_down'] ?></span></a>
            <ul class="listitems">
                <?php if ($puedeMenu('historial_modulo')) :  ?>
                    <li data-functionName="0" data-linkto="/historial/logs" class="dataLink"><span class="spanStyleMenu"></span><span>Historial</span><span></span></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <li>
            <a href="/wiki"><span><i class="bi bi-book"></i></span><span>Wiki y guía</span><span class="menu_down"></span></a>
        </li>
        <li class="uniq_menu">
            <a href="/logout"><span><?= $icons['exit'] ?></span><span>Cerrar Sesion</span><span class="menu_down"></span></a>
        </li>

    </ul>

    <div class="sidebar-version" title="Versión actual del sistema">
        <span class="sidebar-version-dot"></span>
        <span><?= \config\version::fullLabel() ?></span>
    </div>

</div>
