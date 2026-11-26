<?php

namespace http\routes;

use config\route;

/**
 * Rutas de la aplicación.
 *
 * El frontend es 100% SPA (Lumi). PHP queda como API y sesión:
 * JSON, comprobantes/recibos imprimibles y reportes (HTML/PDF/Excel).
 */
route::middleware(['loginMiddleware@updateSession'], function () {
    //+++++++++++ SESIÓN Y SHELL SPA +++++++++++//
    route::get('/change-password/:db/user/:user', 'loginController@changePasswordUser');
    route::get('/', 'loginController@index', ['loginMiddleware@auth']);
    route::post('/validateauth', 'loginController@validar');
    route::post('/validateauth*', 'loginController@validar');
    route::get('/logout', 'loginController@logout');
    route::get('/app', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/app/:seccion', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/app/:seccion/:id', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/api/sesion', 'appController@sesion');
    route::get('/api/menu', 'appController@menu');
    route::post('/get/permisos', 'loginController@getPermisos');

    // La aplicación anterior va al SPA.
    route::get('/dashboard', 'dashboardController@index');
    route::get('/dashboard/', 'dashboardController@index');

    //+++++++++++ ADMIN (JSON + guardados) +++++++++++//
    route::group('admin', function () {
        route::get('/gastos.json', 'adminController@gastosJson');
        route::post('/gastos/saveGastos', 'adminController@saveGastos');
        route::get('/general.json', 'adminController@generalJson');
        route::post('/general/SaveGeneralInfo', 'adminController@SaveGeneralInfo');

        route::get('/categorias-precios.json', 'adminController@categoriasPreciosJson');
        route::post('/categoriaprecios/add', 'adminController@AddCategoriaPrecios');
        route::post('/categoriaprecios/edit', 'adminController@EditCategoriaPrecios');
        route::post('/categoriaprecios/delete', 'adminController@DeleteCategoriaPrecios');

        route::get('/categorias-tallas.json', 'adminController@categoriasTallasJson');
        route::post('/categoriastallas/AddCategoria', 'adminController@AddCategoria');
        route::post('/categoriastallas/AddTalla', 'adminController@AddTalla');
        route::post('/categoriastallas/editCategoria', 'adminController@editCategorias');
        route::post('/categoriastallas/editTallas', 'adminController@editTallas');

        route::get('/descuentos.json', 'adminController@descuentosJson');
        route::post('/descuentos/addnewDescuento', 'adminController@addnewDescuento');
        route::post('/descuentos/EditarDescuento', 'adminController@EditarDescuento');
        route::post('/descuentos/aplicarDescuentoEnLote', 'adminController@aplicarDescuentoEnLote');

        route::get('/ofertas.json', 'adminController@ofertasJson');
        route::post('/ofertas/addoferta', 'adminController@addoferta');
        route::post('/ofertas/deleteoferta', 'adminController@deleteOferta');
        route::post('/ofertas/updateoferta', 'adminController@updateOferta');
    });

    //+++++++++++ INVENTARIO (JSON + stock/precios) +++++++++++//
    route::group('inventario', function () {
        route::get('/productos.json', 'inventarioController@productosJson');
        route::get('/catalogos.json', 'inventarioController@catalogosJson');
        route::post('/addproduct', 'inventarioController@addproduct');
        route::post('/updateProduct', 'inventarioController@updateProduct');
        route::post('/getProductById', 'inventarioController@getProductById');
        route::post('/update/product/estado', 'inventarioController@disableProduct');
        route::post('/saveProductPrice', 'inventarioController@saveProductPrice');
        route::post('/updateStock', 'inventarioController@updateStock');
        route::post('/updateMinStock', 'inventarioController@updateMinStock');
        route::post('/calcular/sugerido', 'inventarioController@calcular_sugerido');
    });

    //+++++++++++ FACTURACIÓN +++++++++++//
    route::group('facturacion', function () {
        route::get('/pos/estado.json', 'facturacionController@posEstadoJson');
        route::post('/facturaVenta', 'facturacionController@getFact');
        route::get('/pendientes.json', 'facturacionController@pendientesJson');
        route::get('/pendientes/productos.json', 'facturacionController@pendientesProductosJson');
        route::get('/historial.json', 'facturacionController@historialJson');
        route::get('/cajas.json', 'facturacionController@cajasJson');
        route::get('/cajas/estado.json', 'facturacionController@cajaEstadoJson');
        route::post('/cajas/abrirCaja', 'facturacionController@abrirCaja');
        route::post('/cajas/abrirCajaEstado', 'facturacionController@abrirCajaEstado');
        route::post('/cajas/cerrarcajafinal', 'facturacionController@cerrarcajafinal');
        route::get('/reprint.json', 'facturacionController@reprintJson');
        route::post('/searchFacByNumberGeneral', 'facturacionController@searchFacByNumberGeneral');
        route::get('/apartados.json', 'facturacionController@apartadosJson');
        route::post('/apartados/setAbono', 'facturacionController@setAbono');
    });

    //+++++++++++ CLIENTES +++++++++++//
    route::group('clientes', function () {
        route::get('/lista.json', 'clientesController@listaJson');
        route::post('/addNewClient', 'clientesController@addNewClient');
        route::post('/addcliente', 'clientesController@addNewClient');
        route::post('/getClienteById', 'clientesController@getClienteById');
        route::post('/updateClienteById', 'clientesController@updateClienteById');
        route::post('/deleteCliente', 'clientesController@deleteCliente');
    });

    //+++++++++++ USUARIOS +++++++++++//
    route::group('usuarios', function () {
        route::get('/lista.json', 'usuariosController@listaJson');
        route::get('/roles.json', 'usuariosController@rolesJson');
        route::post('/setUser', 'usuariosController@setUser');
        route::post('/getUserById', 'usuariosController@getUserById');
        route::post('/editUser', 'usuariosController@editUser');
        route::post('/disableUser', 'usuariosController@disableUser');
        route::post('/updatePass', 'usuariosController@updatePass');
        route::post('/confirmPassNow', 'usuariosController@confirmPassNow');
    });
    route::post('/verIdentificador', 'usuariosController@verIdentificador');
    route::post('/setPassword', 'usuariosController@setNewPassword');

    //+++++++++++ ROLES +++++++++++//
    route::group('roles', function () {
        route::get('/catalogos.json', 'rolesController@catalogosJson');
        route::post('/getRolesPermisos', 'rolesController@getRolesPermisos');
        route::post('/newRol', 'rolesController@newRol');
        route::post('/saveRoles', 'rolesController@saveRoles');
    });

    //+++++++++++ REPORTES (HTML imprimible / PDF / Excel) +++++++++++//
    route::group('reportes', function () {
        route::post('/etiquetasPDF', 'reportesController@etiquetasTallaEstilo');
        route::post('/rxfacDia', 'reportesController@rxfacDia');
        route::post('/rxfacDiaDetalle', 'reportesController@rxfacDiaDetalle');
        route::post('/rxfacDiaDetalleMetodoPago', 'reportesController@rxfacDiaDetalleMetodoPago');
        route::post('/rxfacDiaPDF', 'reportesController@rxfacDiaPDF');
        route::post('/rxfacDiaDetallePDF', 'reportesController@rxfacDiaDetallePDF');
        route::post('/rxfacDiaDetalleMetodoPagoPDF', 'reportesController@rxfacDiaDetalleMetodoPagoPDF');
        route::get('/rxfacDiaDetalleExcel', 'reportesController@rxfacDiaDetalleExcel');
        route::post('/rxFacturasXCliente', 'reportesController@rxFacturasXCliente');
        route::post('/rxFacturasXClientePDF', 'reportesController@rxFacturasXClientePDF');
    });

    //+++++++++++ ESTADÍSTICAS (dashboard) +++++++++++//
    route::group('estadisticas', function () {
        route::post('/getMoreSalesPerMonth', 'estadisticasController@getMoreSalesPerMonth');
        route::post('/getLastWeekSales', 'estadisticasController@getLastWeekSales');
    });

    //+++++++++++ HISTORIAL / LOGS +++++++++++//
    route::group('historial', function () {
        route::get('/logs.json', 'logsController@logsJson');
    });

    //+++++++++++ SUBIDA DE ARCHIVOS (API) +++++++++++//
    route::post('/upload/files', 'uploadsController@uploads');
    route::post('/remove/img', 'uploadsController@removeImgAdd');
});
