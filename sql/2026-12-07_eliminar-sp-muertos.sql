USE maindb;

-- Procedimientos que nunca se invocaron desde PHP ni desde ningun EVENT.
-- Se eliminan porque son codigo muerto: no hay ninguna llamada en el codigo
-- y sus tablas ya se actualizan con SQL directo en los modelos.
--
-- Aa_test            : sonda de depuracion rota (error 1241)
-- eliminar_factura   : nunca invocado (la app borra facturas con SQL directo)
-- sp_addNewClient    : la app inserta clientes con SQL directo
-- sp_decrementConsecutiveFac / sp_incrementConsecutiveFac : la app ajusta
--                       consecutivos con SELECT ... FOR UPDATE en PHP
-- sp_getProducts     : la app lista productos con SQL directo
-- sp_insertFactDetails : la app inserta el detalle con SQL directo
-- sp_saveLog         : la app inserta en log con SQL directo
-- sp_searchCodeProductCtrlQ / sp_searchCodeProductWithState : busquedas
--                       Breve: el codigo ya usa SQL directo
-- sp_SearchProduct_Inventario : conteo que ya se hace en PHP
-- sp_updateStockProduct : la app ajusta stock de forma atomica
--                       (stock = stock + :stock)

DROP PROCEDURE IF EXISTS Aa_test;
DROP PROCEDURE IF EXISTS eliminar_factura;
DROP PROCEDURE IF EXISTS sp_addNewClient;
DROP PROCEDURE IF EXISTS sp_decrementConsecutiveFac;
DROP PROCEDURE IF EXISTS sp_getProducts;
DROP PROCEDURE IF EXISTS sp_incrementConsecutiveFac;
DROP PROCEDURE IF EXISTS sp_insertFactDetails;
DROP PROCEDURE IF EXISTS sp_saveLog;
DROP PROCEDURE IF EXISTS sp_searchCodeProductCtrlQ;
DROP PROCEDURE IF EXISTS sp_searchCodeProductWithState;
DROP PROCEDURE IF EXISTS sp_SearchProduct_Inventario;
DROP PROCEDURE IF EXISTS sp_updateStockProduct;
