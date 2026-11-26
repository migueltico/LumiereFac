<div class="card mb-5 shadow">
  <div class="card-header d-flex flex-wrap align-items-center" style="gap: 12px">
    <h4 class="mb-0">Productos</h4>

    <?php if (array_key_exists("inv_crear", $_SESSION['permisos'])) : ?>
      <a href="#" class="btn btn-primary btn-sm" id="newProduct" data-toggle="modal"
        data-target="#addProduct" data-toggle="tooltip" data-placement="bottom"
        title="Agregar Nuevo producto"><?= $icons['plus-circle'] ?> Nuevo</a>
    <?php endif; ?>

    <a href="#" class="btn btn-success btn-sm" id="newTraslado" data-toggle="modal"
      data-target="#traslado_modal" data-toggle="tooltip" data-placement="bottom"
      title="Crear nuevo traslado"><?= $icons['shop'] ?> Traslado</a>
  </div>

  <div class="card-body">
    <div data-lumi="productos-tabla"
      data-lumi-module="/js/app/componentes/productos-tabla.js"
      data-props='{"puedeEliminar": <?= array_key_exists("inv_eliminar", $_SESSION["permisos"]) ? "true" : "false" ?>}'></div>
  </div>

  <?php include_once(self::element('inventario/allModals')) ?>

</div>

<script src="/js/lumi/boot.js"></script>

