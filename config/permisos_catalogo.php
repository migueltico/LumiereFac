<?php
// Catálogo de permisos generado desde views/elements/roles/rolesTable.php
return array(
    array('titulo' => "Admin", 'grupos' => array(
        array('titulo' => "General 2", 'permisos' => array(
            array('clave' => "general_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "general_guardar", 'texto' => "Guardar cambios", 'color' => "primary"),
        )),
        array('titulo' => "Gastos", 'permisos' => array(
            array('clave' => "gastos_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "gastos_guardar", 'texto' => "Guardar cambios", 'color' => "primary"),
        )),
        array('titulo' => "Categorias de precios", 'permisos' => array(
            array('clave' => "catpre_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "catpre_crear", 'texto' => "Crear categoria", 'color' => "primary"),
            array('clave' => "catpre_editar", 'texto' => "Editar categoria", 'color' => "primary"),
            array('clave' => "catpre_eliminar", 'texto' => "Desactivar categoria", 'color' => "primary"),
        )),
        array('titulo' => "Categorias y Tallas", 'permisos' => array(
            array('clave' => "cattalla_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "cattalla_crear", 'texto' => "Crear categoria o talla", 'color' => "primary"),
            array('clave' => "cattalla_editar", 'texto' => "Editar categoria o talla", 'color' => "primary"),
            array('clave' => "cattalla_eliminar", 'texto' => "Desactivar categoria o talla", 'color' => "primary"),
        )),
        array('titulo' => "Descuentos", 'permisos' => array(
            array('clave' => "descuento_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "descuento_crear", 'texto' => "Crear Descuento", 'color' => "success"),
            array('clave' => "descuento_editar", 'texto' => "Editar Descuento", 'color' => "success"),
            array('clave' => "descuento_eliminar", 'texto' => "Desactivar Descuento", 'color' => "success"),
        )),
        array('titulo' => "Descuentos por lote", 'permisos' => array(
            array('clave' => "descuento_lote_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
        array('titulo' => "Ofertas", 'permisos' => array(
            array('clave' => "ofertas_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
    )),
    array('titulo' => "Facturacion", 'grupos' => array(
        array('titulo' => "Facturar", 'permisos' => array(
            array('clave' => "fac_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "fac_cliente", 'texto' => "Crear Cliente", 'color' => "primary"),
            array('clave' => "fac_descuento", 'texto' => "Descuento", 'color' => "success"),
        )),
        array('titulo' => "Cajas", 'permisos' => array(
            array('clave' => "caja_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "caja_crear_caja", 'texto' => "Crear caja", 'color' => "success"),
            array('clave' => "caja_ver_caja", 'texto' => "Ver cajas", 'color' => "success"),
            array('clave' => "caja_cerrar_caja", 'texto' => "Cerrar cajas( otros usuarios )", 'color' => "success"),
            array('clave' => "caja_ver_total_facturado", 'texto' => "Ver columna total facturado", 'color' => "success"),
        )),
        array('titulo' => "Facturas Pendientes", 'permisos' => array(
            array('clave' => "fac_pend_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "fac_pend_cancelar", 'texto' => "Cancelar factura", 'color' => "primary"),
        )),
        array('titulo' => "Historial de facturas", 'permisos' => array(
            array('clave' => "historial_diario_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
        array('titulo' => "Apartados", 'permisos' => array(
            array('clave' => "Apartados_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "Apartados_cancelar", 'texto' => "Abonar", 'color' => "primary"),
        )),
        array('titulo' => "Reimpresion de Facturas", 'permisos' => array(
            array('clave' => "reprint_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
        array('titulo' => "Reportes", 'permisos' => array(
            array('clave' => "reportes_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
    )),
    array('titulo' => "Inventario", 'grupos' => array(
        array('titulo' => "Lista de Productos", 'permisos' => array(
            array('clave' => "inv_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "inv_crear", 'texto' => "Crear producto", 'color' => "success"),
            array('clave' => "inv_editar", 'texto' => "Editar producto", 'color' => "success"),
            array('clave' => "inv_eliminar", 'texto' => "Desactivar producto", 'color' => "success"),
        )),
        array('titulo' => "Stock y Precios", 'permisos' => array(
            array('clave' => "stock_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "stock_ver_precios", 'texto' => "Ver precio U, precio C, precio S.", 'color' => "success"),
            array('clave' => "stock_cambiar_precios", 'texto' => "Mostrar Opciones de cambiar precios", 'color' => "success"),
            array('clave' => "modificar_precio", 'texto' => "Permitir cambiar precios siempre", 'color' => "success"),
            array('clave' => "stock_agregar", 'texto' => "Agregar stock y minimo", 'color' => "success"),
        )),
        array('titulo' => "Impresion de etiquetas", 'permisos' => array(
            array('clave' => "impr_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
    )),
    array('titulo' => "Clientes", 'grupos' => array(
        array('titulo' => "Lista de Clientes", 'permisos' => array(
            array('clave' => "clientes_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "clientes_crear", 'texto' => "Crear cliente", 'color' => "primary"),
            array('clave' => "clientes_editar", 'texto' => "Editar cliente", 'color' => "primary"),
            array('clave' => "clientes_eliminar", 'texto' => "Desactivar cliente", 'color' => "primary"),
        )),
    )),
    array('titulo' => "Usuarios", 'grupos' => array(
        array('titulo' => "Lista de Usuarios", 'permisos' => array(
            array('clave' => "usuarios_modulo", 'texto' => "Ver modulo", 'color' => "success"),
            array('clave' => "usuarios_crear", 'texto' => "Crear usuario", 'color' => "success"),
            array('clave' => "usuarios_editar", 'texto' => "Editar usuario", 'color' => "success"),
            array('clave' => "usuarios_editar_rol", 'texto' => "Editar Rol de usuario", 'color' => "success"),
            array('clave' => "usuarios_eliminar", 'texto' => "Desactivar usuario", 'color' => "primary"),
        )),
    )),
    array('titulo' => "Permisos", 'grupos' => array(
        array('titulo' => "Permisos por rol", 'permisos' => array(
            array('clave' => "rol_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
    )),
    array('titulo' => "Historial", 'grupos' => array(
        array('titulo' => "Historial de cambios", 'permisos' => array(
            array('clave' => "historial_modulo", 'texto' => "Ver modulo", 'color' => "success"),
        )),
    )),
);

