<?php

namespace http\routes;

use config\route;
//------------- +++ RUTAS GET +++ -----------------//
route::middleware(['loginMiddleware@updateSession'], function () {
    route::get('/change-password/:db/user/:user', 'loginController@changePasswordUser');
    route::get('/makeBackupDB', 'adminController@makeBackupDB');
    route::get('/', 'loginController@index', ['loginMiddleware@auth']);
    //+++++++++++ APP SPA (PHP solo API/shell) +++++++++++//
    route::get('/app', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/app/:seccion', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/app/:seccion/:id', 'appController@shell', ['loginMiddleware@auth']);
    route::get('/api/sesion', 'appController@sesion');
    route::get('/api/menu', 'appController@menu');
    route::get('/updateTotalFacturadoCajas', 'facturacionController@updateTotalFacturadoCajas');
    //+++++++++++ LOGIN +++++++++++//
    route::post('/validateauth', 'loginController@validar');
    route::post('/validateauth*', 'loginController@validar');
    route::get('/logout', 'loginController@logout');
    route::get('/funcion/:char/:format/:valor', 'facturacionController@test');
    route::post('/get/permisos', 'loginController@getPermisos');
    //+++++++++++ DASHBOARD +++++++++++//
    route::get('/dashboard/', 'dashboardController@index');
    route::post('/dashboard/general', 'dashboardController@general');
    //+++++++++++ SUCURSAL +++++++++++//
    route::post('/sucursal', 'sucursalController@index');
    route::post('/sucursal/addSucursal', 'sucursalController@addSucursal');
    route::post('/sucursal/updateSucursal', 'sucursalController@updateSucursal');
    route::post('/sucursal/getSucursalById', 'sucursalController@getSucursalById');
    route::post('/sucursal/refresh/sucursaltable', 'sucursalController@sucursaltable');
    route::post('/sucursal/deleteSucursal', 'sucursalController@deleteSucursal');
    //+++++++++++ ADMIN +++++++++++//
    route::group('admin', function () {
        route::post('/gastos', 'adminController@indexGastos');
        route::get('/gastos.json', 'adminController@gastosJson');
        route::get('/general.json', 'adminController@generalJson');
        route::post('/gastos/saveGastos', 'adminController@saveGastos');
        route::post('/general', 'adminController@general');

        route::post('/general/SaveGeneralInfo', 'adminController@SaveGeneralInfo');

        route::post('/categoriaprecios', 'adminController@indexCategoriaPrecios');
        route::get('/categorias-precios.json', 'adminController@categoriasPreciosJson');
        route::get('/categorias-tallas.json', 'adminController@categoriasTallasJson');
        route::post('/categoriastallas', 'adminController@indexCategoriasTallas');
        route::post('/categoriastallas/AddCategoria', 'adminController@AddCategoria');
        route::post('/categoriastallas/AddTalla', 'adminController@AddTalla');
        route::post('/descuentos', 'adminController@descuentos');
        route::get('/descuentos.json', 'adminController@descuentosJson');
        route::get('/ofertas.json', 'adminController@ofertasJson');
        route::post('/descuentos/lote', 'adminController@descuentosPorLote');
        route::post('/descuentos/addnewDescuento', 'adminController@addnewDescuento');
        route::post('/descuentos/EditarDescuento', 'adminController@EditarDescuento');
        route::post('/descuentos/aplicarDescuentoEnLote', 'adminController@aplicarDescuentoEnLote');
        route::post('/categoriastallas/table', 'adminController@tableCategoriaTallas');
        route::post('/categoriastallas/editCategoria', 'adminController@editCategorias');
        route::post('/categoriastallas/editTallas', 'adminController@editTallas');
        route::post('/categoriaprecios/table', 'adminController@tableCategoriaPrecios');
        route::post('/categoriaprecios/add', 'adminController@AddCategoriaPrecios');
        route::post('/categoriaprecios/edit', 'adminController@EditCategoriaPrecios');
        route::post('/categoriaprecios/delete', 'adminController@DeleteCategoriaPrecios');
        route::post('/ofertas', 'adminController@ofertas');
        route::post('/ofertas/getproduct', 'adminController@getproduct');
        route::post('/ofertas/getofertasbyid', 'adminController@getOfertasById');
        route::post('/ofertas/addoferta', 'adminController@addoferta');
        route::post('/ofertas/deleteoferta', 'adminController@deleteOferta');
        route::post('/ofertas/updateoferta', 'adminController@updateOferta');
    });
    //+++++++++++ INVENTARIO +++++++++++//
    route::group('inventario', function () {
        route::get('/productos.json', 'inventarioController@productosJson');
        route::get('/catalogos.json', 'inventarioController@catalogosJson');
        route::get('/tiendas.json', 'inventarioController@tiendasJson');
        route::post('/listarproductos', 'inventarioController@index');
        route::post('/addtableProduct/getproductTraslado', 'inventarioController@getproductTraslado');
        route::post('/getTrasladobyId', 'inventarioController@getTrasladobyId');
        route::post('/gettraslado', 'inventarioController@getTraslado');
        route::post('/insertTraslado', 'inventarioController@insertTraslado');
        route::post('/acceptTraslado', 'inventarioController@acceptTraslado');
        route::post('/devolucionTrasladoBtn', 'inventarioController@devolucionTrasladoBtn');
        route::post('/cancelarTraslado', 'inventarioController@cancelarTraslado');
        route::post('/addproduct', 'inventarioController@addproduct');
        route::post('/updateProduct', 'inventarioController@updateProduct');
        route::post('/getProductById', 'inventarioController@getProductById');
        route::post('/refresh/producttable', 'inventarioController@producttable');
        route::post('/refresh/RefreshBySucursalTableProduct', 'inventarioController@RefreshBySucursalTableProduct');
        route::post('/generar/codigobarras', 'inventarioController@generarCodigo');
        route::post('/search', 'inventarioController@searchProduct');
        route::post('/search/stock', 'inventarioController@searchProductstock');
        route::post('/addstock', 'inventarioController@addstock');
        route::post('/refreshProductstock', 'inventarioController@refreshProductstock');
        route::post('/saveProductPrice', 'inventarioController@saveProductPrice');
        route::post('/updateStock', 'inventarioController@updateStock');
        route::post('/updateMinStock', 'inventarioController@updateMinStock');
        route::post('/calcular/sugerido', 'inventarioController@calcular_sugerido');
        route::post('/impresion/etiquetas', 'inventarioController@indexEtiquetas');
        route::post('/update/product/estado', 'inventarioController@disableProduct');
    });
    //+++++++++++ FACTURACION +++++++++++//
    route::group('facturacion', function () {
        route::post('/facturar', 'facturacionController@index', ['cajasMiddleware@cajaAsignada']);
route::get('/pos/estado.json', 'facturacionController@posEstadoJson');
        route::post('/search/product', 'facturacionController@searchProduct');
        route::post('/search/product/ctrlq', 'facturacionController@searchProductCtrlQ');
        route::post('/facturaVenta', 'facturacionController@getFact');
        route::post('/reprint', 'facturacionController@reprint');
        route::post('/pendientes', 'facturacionController@pendientes');
route::get('/pendientes.json', 'facturacionController@pendientesJson');
route::get('/pendientes/productos.json', 'facturacionController@pendientesProductosJson');
route::get('/historial.json', 'facturacionController@historialJson');
        route::post('/pendientes/productos', 'facturacionController@pendientesProductos');
        route::post('/pendientes/changeStateFac', 'facturacionController@changeStateFac');
        route::post('/cajas', 'facturacionController@cajas');
route::get('/cajas.json', 'facturacionController@cajasJson');
route::get('/cajas/estado.json', 'facturacionController@cajaEstadoJson');
route::get('/reprint.json', 'facturacionController@reprintJson');
route::get('/factura.json', 'facturacionController@facturaJson');
        route::post('/cajas/abrirCaja', 'facturacionController@abrirCaja');
        route::post('/cajas/abrirCajaEstado', 'facturacionController@abrirCajaEstado');
        route::post('/cajas/obtenerEstadoCajaEstado', 'facturacionController@obtenerEstadoCajaEstado');
        route::post('/cajas/cerrarcajafinal', 'facturacionController@cerrarcajafinal');
        route::post('/apartados/getApartadosHasClient', 'facturacionController@getApartadosHasClient');
route::get('/apartados.json', 'facturacionController@apartadosJson');
        route::post('/apartados/getProductsFromApartado', 'facturacionController@getProductsFromApartado');
        route::post('/apartados/setAbono', 'facturacionController@setAbono');
        route::post('/historial/diario', 'facturacionController@historialDiario');
        route::post('/historial/historialdiariocontent', 'facturacionController@historialDiarioContent');
        route::post('/historial/apartados', 'facturacionController@apartadosSinCancelar');
        route::post('/consultar/factura', 'facturacionController@consultarFactura');
        route::post('/agregar/devolucion', 'facturacionController@devolucion');
        route::post('/consultar/saldo', 'facturacionController@saldoDevoluciones');
        route::post('/getlast/prints', 'facturacionController@lastFactRePrint');
        route::post('/reprintFact', 'facturacionController@reprintFact');
        route::post('/searchFacByNumber', 'facturacionController@searchFacByNumber');
        route::post('/searchFacByNumberGeneral', 'facturacionController@searchFacByNumberGeneral');
    });
    //+++++++++++ CLIENTES +++++++++++//
    route::group('clientes', function () {
        route::get('/lista.json', 'clientesController@listaJson');
        route::post('/deleteCliente', 'clientesController@deleteCliente');
        route::post('/lista', 'clientesController@index');
        route::post('/addcliente', 'clientesController@addNewClient');
        route::post('/getClienteById', 'clientesController@getClienteById');
        route::post('/updateClienteById', 'clientesController@updateClienteById');
        route::post('/refreshClients', 'clientesController@refreshClients');
        route::post('/search/searchclient', 'clientesController@searchClient');
    });
    //+++++++++++ USUARIOS +++++++++++//
    route::group('usuarios', function () {
        route::get('/lista.json', 'usuariosController@listaJson');
        route::get('/roles.json', 'usuariosController@rolesJson');
        route::post('/', 'usuariosController@index');
        route::post('/setUser', 'usuariosController@setUser');
        route::post('/getUserById', 'usuariosController@getUserById');
        route::post('/editUser', 'usuariosController@editUser');
        route::post('/editUserPerfil', 'usuariosController@editUserPerfil');
        route::post('/updatePass', 'usuariosController@updatePass');
        route::post('/confirmPassNow', 'usuariosController@confirmPassNow');
        route::post('/disableUser', 'usuariosController@disableUser');
    });
    //+++++++++++ SERVER +++++++++++//
    route::get('/getPassword/:db/:identificador', 'usuariosController@getNewPassword');
    route::post('/setPassword', 'usuariosController@setNewPassword');
    route::post('/verIdentificador', 'usuariosController@verIdentificador');
    //+++++++++++ ROLES +++++++++++//
    route::group('roles', function () {
        route::get('/catalogos.json', 'rolesController@catalogosJson');
        route::post('/', 'rolesController@index');
        route::post('/getRoles', 'rolesController@getRoles');
        route::post('/newRol', 'rolesController@newRol');
        route::post('/saveRoles', 'rolesController@saveRoles');
        route::post('/getRolesPermisos', 'rolesController@getRolesPermisos');
    });
    //+++++++++++ REPORTES +++++++++++//
    route::group('reportes', function () {
        route::post('/', 'reportesController@index');
        route::get('/etiquetas', 'reportesController@etiquetasTallaEstilo');
        route::post('/etiquetasPDF', 'reportesController@etiquetasTallaEstilo');
        route::post('/etiquetas', 'reportesController@etiquetasTallaEstiloPost');
        route::post('/rxfacDia', 'reportesController@rxfacDia');
        route::post('/rxCajas', 'reportesController@rxCajas');
        route::post('/rxfacDiaDetalle', 'reportesController@rxfacDiaDetalle');
        route::get('/rxfacDiaDetalleExcel', 'reportesController@rxfacDiaDetalleExcel');
        route::post('/rxfacDiaDetalleMetodoPago', 'reportesController@rxfacDiaDetalleMetodoPago');
        route::post('/rxfacDiaPDF', 'reportesController@rxfacDiaPDF');
        route::post('/rxfacDiaDetallePDF', 'reportesController@rxfacDiaDetallePDF');
        route::post('/rxfacDiaDetalleMetodoPagoPDF', 'reportesController@rxfacDiaDetalleMetodoPagoPDF');
        route::post('/rxFacturasXCliente', 'reportesController@rxFacturasXCliente');
        route::post('/rxFacturasXClientePDF', 'reportesController@rxFacturasXClientePDF');
    });
    //+++++++++++ ESTADISTICAS +++++++++++//
    route::group('estadisticas', function () {
        route::post('/getMoreSalesPerMonth', 'estadisticasController@getMoreSalesPerMonth');
        route::post('/getLastWeekSales', 'estadisticasController@getLastWeekSales');
    });

    //+++++++++++ Historial +++++++++++//
    route::group('historial', function () {
        route::get('/logs.json', 'logsController@logsJson');
        route::post('/logs', 'logsController@index');
        route::post('/getLogs', 'logsController@getLogs');
        route::post('/getLogsRows', 'logsController@getLogsRows');
    });
    //+++++++++++ SUBIDA DE ARCHIVOS +++++++++++//
    route::post('/upload/files', 'uploadsController@uploads');
    route::post('/remove/img', 'uploadsController@removeImgAdd');
});
//+++++++++++ FACTURACION +++++++++++//
//route::get('/', 'indexController@dashboard', ["loginMiddleware@validate_login"]);


// route::group('admin', function () {


//     route::get('/', 'indexController@index');
//     route::get('/contact1', 'indexController@index');
//     route::get('/blog/buscar', 'indexController@index');
//     route::get('/tienda/producto1/:id', 'indexController@index');
//     route::middleware(['loginMiddleware@token', 'login@prueba'], function () {
//         route::post('/blog/buscar/id', 'indexController@index', ["login@prueba"]);
//         route::get('/home2', 'indexController@index');
//         route::get('/contact2', 'indexController@index');
//         route::get('/blog/buscar2', 'indexController@index');
//         route::get('/tienda/producto2/:id', 'indexController@index', ['login@prueba', 'login@token']);
//     });
// });
// route::middleware(['loginMiddleware@validate_login', 'loginMiddleware@token'], function () {
//     route::get('/', 'indexController@index', ['loginMiddleware@prueba', 'loginMiddleware@prueba']);
//     route::get('/contact', 'indexController@index');
//     route::get('/blog/buscar', 'indexController@index');
//     route::get('/tienda/producto3/:id', 'indexController@index');
//     route::get('/home/:id', 'indexController@b', ['loginMiddleware@prueba']);
//     route::get('/home', 'indexController@b', ['loginMiddleware@prueba']);
//     route::post('/home/:id', 'indexController@b', ['loginMiddleware@prueba']);
// });
// route::get('/tienda/producto/:idproduct/categoria/:cat_id/user/:userid', 'indexController@index');
// route::get('/tienda/producto5/:idproduct/categoria/:cat_id/user/:userid', 'indexController@index');
// route::get('/tienda/producto/:idproduct/categoria/:cat_id/user/prueba', 'indexController@index');
// route::get('/contact/custom', 'indexController@index');
// route::get('/blog/buscar/id', 'indexController@index');
// route::get('/tienda/producto4/:idproduct/categoria/:cat_id', 'indexController@index', ["loginMiddleware@prueba"]);
// route::post('/tienda/producto', 'indexController@index', ["loginMiddleware@prueba"]);

// route::post('/tienda/producto', 'indexController@index', ["loginMiddleware@prueba"]);


