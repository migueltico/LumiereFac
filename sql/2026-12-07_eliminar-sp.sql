USE maindb;

-- Elimina los procedimientos almacenados que ya no se invocan.
--
-- La logica de negocio de estos SP se migro a codigo PHP en los modelos:
-- los de lectura y escritura simple pasaron a consultas directas con el
-- mismo contrato de retorno, y los tres de job (desactivar productos,
-- marcar pendientes inconclusos y archivar historial) se ejecutan ahora
-- desde tools/tareas_programadas.php con cron.
--
-- Antes de borrarlos se dejo constancia de cada definicion en el repositorio
-- (sql/sp-eliminados-2026-12-07.sql) para poder recuperarlos si hicieran falta.

DROP PROCEDURE IF EXISTS sp_getAllProduct;
DROP PROCEDURE IF EXISTS sp_getProductById;
DROP PROCEDURE IF EXISTS sp_searchCodeProduct;
DROP PROCEDURE IF EXISTS sp_searchProductById;
DROP PROCEDURE IF EXISTS sp_searchProductLike;
DROP PROCEDURE IF EXISTS sp_updateProduct;
DROP PROCEDURE IF EXISTS sp_updatePriceProduct;
DROP PROCEDURE IF EXISTS sp_updateMinStockProduct;
DROP PROCEDURE IF EXISTS sp_getFactorProduct;
DROP PROCEDURE IF EXISTS sp_getClienteById;
DROP PROCEDURE IF EXISTS sp_searchClient;
DROP PROCEDURE IF EXISTS sp_updateClienteById;
DROP PROCEDURE IF EXISTS sp_insertUser;
DROP PROCEDURE IF EXISTS InsertSucursal;
DROP PROCEDURE IF EXISTS sp_addCategorias;
DROP PROCEDURE IF EXISTS sp_addCategoriasPrecios;
DROP PROCEDURE IF EXISTS sp_addTallas;
DROP PROCEDURE IF EXISTS sp_addGastos;
DROP PROCEDURE IF EXISTS sp_addGeneralInfo;
DROP PROCEDURE IF EXISTS sp_EditCategoriasPrecios;
DROP PROCEDURE IF EXISTS sp_getCategoriaPrecios;
DROP PROCEDURE IF EXISTS sp_getCategorias;
DROP PROCEDURE IF EXISTS sp_getTallas;
DROP PROCEDURE IF EXISTS sp_updateCategoria;
DROP PROCEDURE IF EXISTS sp_updateTalla;
DROP PROCEDURE IF EXISTS getGeneralInfo;
DROP PROCEDURE IF EXISTS sp_reporteDiario;
DROP PROCEDURE IF EXISTS sp_reporteDiarioDetallado;
DROP PROCEDURE IF EXISTS sp_reporteFacturaDetallada_por_metodo_pago;
DROP PROCEDURE IF EXISTS sp_desactivar_productos_inactivos;
DROP PROCEDURE IF EXISTS sp_marcar_pendientes_inconclusos;
DROP PROCEDURE IF EXISTS sp_historial_archivar;
