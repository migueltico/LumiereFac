<div class="roles-hub">
    <div class="roles-hero">
        <div>
            <span class="roles-eyebrow"><i class="bi bi-shield-lock"></i> Administración</span>
            <h3>Permisos por rol</h3>
            <p>Elegí un rol y marcá exactamente qué puede ver y hacer en cada módulo.</p>
        </div>
        <div class="roles-hero-actions">
            <button type="button" id="btnNewRol" class="btn btn-outline-secondary" data-toggle="modal" data-target="#rols_addrol">
                <i class="bi bi-plus-lg"></i> Nuevo rol
            </button>
            <button type="button" id="btnSaveRols" class="btn btn-primary">
                <i class="bi bi-check2-circle"></i> Guardar cambios
            </button>
        </div>
    </div>

    <div class="roles-toolbar">
        <div class="roles-toolbar-main">
            <div class="roles-role-picker">
                <label for="cbSelectRol">Rol</label>
                <select class="custom-select" id="cbSelectRol">
                    <option selected disabled>Seleccione un rol</option>
                    <?php foreach ($roles as $rol) : ?>
                        <option value="<?= (int) $rol['idrol'] ?>" data-descripcion="<?= htmlspecialchars((string) ($rol['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $rol['rol'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="roles-role-meta">
                <strong id="rolNombreActual">Seleccioná un rol</strong>
                <span id="rolDescripcionActual">Los permisos se cargan al elegirlo.</span>
            </div>
            <div class="roles-counter">
                <strong id="permisosContador">0</strong>
                <span>permisos activos</span>
            </div>
        </div>
        <div class="roles-tools">
            <div class="roles-search">
                <i class="bi bi-search"></i>
                <input type="search" id="permisoBuscar" placeholder="Buscar un permiso..." autocomplete="off">
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="permisosSeleccionarTodo">
                <i class="bi bi-check-all"></i> Seleccionar todo
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="permisosLimpiar">
                <i class="bi bi-eraser"></i> Limpiar
            </button>
        </div>
    </div>

    <div class="roles-workspace">
        <aside class="roles-nav-wrap">
            <nav class="roles-nav" id="rolesNav" aria-label="Categorías de permisos"></nav>
        </aside>
        <div class="roles-content-wrap">
            <div id="tablerols" class="roles-permisos">
                <?php $id = 0; include __DIR__ . '/rolesTable.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once(self::modal('modalAddRol')) ?>
