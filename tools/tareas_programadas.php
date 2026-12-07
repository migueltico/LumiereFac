<?php
/**
 * Tareas programadas que antes vivian como EVENT de MySQL.
 *
 * Los EVENT del planificador de MySQL nunca se ejecutaron (LAST_EXECUTED IS NULL)
 * y ademas no se recuperan si el servidor estuvo caido. Estos scripts corre con
 * cron, son idempotentes y se pueden volver a lanzar sin efectos duplicados.
 *
 * Uso:
 *   php tools/tareas_programadas.php inactivar_productos
 *   php tools/tareas_programadas.php marcar_inconclusos
 *   php tools/tareas_programadas.php archivar_historial
 *   php tools/tareas_programadas.php todas
 *
 * Cuerpos tomados de los SP originales (sp_desactivar_productos_inactivos,
 * sp_marcar_pendientes_inconclusos y sp_historial_archivar) traducidos a codigo.
 */
chdir(dirname(__DIR__));
require 'config/config.php';
require 'vendor/autoload.php';

if (!isset($GLOBALS['DB_NAME']) || empty($GLOBALS['DB_NAME'])) {
    fwrite(STDERR, "No hay bases configuradas.\n");
    exit(1);
}

/**
 * Ejecuta una tarea sobre una base y devuelve un resumen legible.
 *
 * @param string $db    Base de datos.
 * @param string $alias Alias de la base.
 * @param callable $tarea Funcion que recibe la conexion.
 */
function ejecutarTarea($db, $alias, callable $tarea)
{
    try {
        $con = new \config\conexion();
        $resultado = $tarea($con);
        echo json_encode(array_merge(array('base' => $alias, 'ok' => true), $resultado), JSON_UNESCAPED_UNICODE), "\n";
        return 0;
    } catch (\Throwable $e) {
        fwrite(STDERR, "Error en {$alias}: " . $e->getMessage() . "\n");
        return 1;
    }
}

/**
 * Lee un valor entero de la tabla de configuracion.
 * Si no existe o es invalido devuelve el valor por defecto.
 *
 * @param \config\conexion $con   Conexion.
 * @param string            $clave Clave buscada.
 * @param int               $def  Valor por defecto.
 * @return int
 */
function leerConfigEntero($con, $clave, $def)
{
    $res = $con->SQR_ONEROW_PARAMS(
        "SELECT valor FROM configuraciones WHERE clave = :clave LIMIT 1",
        array(':clave' => $clave)
    );
    $valor = isset($res['data']['valor']) ? (int) $res['data']['valor'] : 0;
    return ($valor < 1) ? $def : $valor;
}

/**
 * Inactiva productos que llevan meses en stock cero.
 * Equivale a sp_desactivar_productos_inactivos.
 *
 * @param \config\conexion $con Conexion.
 * @return array
 */
function inactivarProductos($con)
{
    $meses = leerConfigEntero($con, 'productos_inactivar_meses', 6);

    // LIMIT no admite placeholders en MySQL 8.4: se castea a entero.
    $filas = $con->SPCALLNR(
        "UPDATE producto
         SET estado = 0
         WHERE stock <= 0
           AND estado = 1
           AND fecha_stock_cero IS NOT NULL
           AND fecha_stock_cero < DATE_SUB(CURDATE(), INTERVAL " . (int) $meses . " MONTH)
         LIMIT 1000",
        array()
    );
    $afectados = (int) $con->SPCALLR(
        "SELECT ROW_COUNT() AS total",
        array()
    )['data']['total'];

    if ($afectados > 0) {
        $con->SQ(
            "INSERT INTO log (accion, modulo, nivel, detalle, datos, idusuario)
             VALUES (:accion, :modulo, 'info', :detalle, :datos, :idusuario)",
            array(
                ':accion' => 'Actualizar',
                ':modulo' => 'Inventario',
                ':detalle' => 'Se inactivaron ' . $afectados . ' producto(s) con stock cero por mas de ' . $meses . ' mes(es)',
                ':datos' => json_encode(array('afectados' => $afectados, 'meses' => $meses)),
                ':idusuario' => 0,
            )
        );
    }
    return array('tarea' => 'inactivar_productos', 'afectados' => $afectados, 'meses' => $meses);
}

/**
 * Marca como inconclusas las facturas pendientes de mas de N meses.
 * Equivale a sp_marcar_pendientes_inconclusos.
 *
 * @param \config\conexion $con Conexion.
 * @return array
 */
function marcarInconclusos($con)
{
    $meses = leerConfigEntero($con, 'pendientes_inconclusos_meses', 3);

    $con->SPCALLNR(
        "UPDATE facturas
         SET inconcluso = 1, inconcluso_el = NOW()
         WHERE estado = 0
           AND tipo IN (2, 3)
           AND inconcluso = 0
           AND fecha < DATE_SUB(NOW(), INTERVAL " . (int) $meses . " MONTH)
         LIMIT 1000",
        array()
    );
    $afectados = (int) $con->SPCALLR(
        "SELECT ROW_COUNT() AS total",
        array()
    )['data']['total'];

    if ($afectados > 0) {
        $con->SQ(
            "INSERT INTO log (accion, modulo, nivel, detalle, datos, idusuario)
             VALUES (:accion, :modulo, 'info', :detalle, :datos, :idusuario)",
            array(
                ':accion' => 'Actualizar',
                ':modulo' => 'Facturacion',
                ':detalle' => 'Se marcaron ' . $afectados . ' pendiente(s) como inconcluso(s)',
                ':datos' => json_encode(array('afectados' => $afectados, 'meses' => $meses)),
                ':idusuario' => 0,
            )
        );
    }
    return array('tarea' => 'marcar_inconclusos', 'afectados' => $afectados, 'meses' => $meses);
}

/**
 * Archiva el historial de log con mas de N dias y reconstruye el resumen.
 * Equivale a sp_historial_archivar.
 *
 * @param \config\conexion $con Conexion.
 * @return array
 */
function archivarHistorial($con)
{
    $dias = 365;
    $lote = 5000;
    $corte = date('Y-m-d H:i:s', strtotime("-" . $dias . " days"));
    $movidas = 0;

    // El SP original movia las filas en lotes y borraba las ya copiadas.
    // Aqui se copia el lote, se borra y se repite hasta agotar.
    // Se copia un lote, se borra de la tabla viva lo ya copiado y se repite
    // hasta que no queden filas por archivar.
    while (true) {
        $con->SQ(
            "INSERT IGNORE INTO log_archivo
                 (idlog, accion, modulo, nivel, detalle, datos, idusuario, creado_el)
             SELECT idlog, accion, modulo, nivel, detalle, datos, idusuario, creado_el
             FROM log
             WHERE creado_el < :corte
             ORDER BY idlog ASC
             LIMIT " . (int) $lote,
            array(':corte' => $corte)
        );

        // Cuantas filas quedan por archivar: si no hay ninguna, se termino.
        $pendientes = (int) $con->SPCALLR(
            "SELECT COUNT(*) AS total FROM log WHERE creado_el < :corte",
            array(':corte' => $corte)
        )['data']['total'];

        if ($pendientes <= 0) {
            break;
        }

        $con->SQ(
            "DELETE l FROM log l
             INNER JOIN log_archivo a ON a.idlog = l.idlog
             WHERE l.creado_el < :corte",
            array(':corte' => $corte)
        );
        $movidas += $pendientes;

        // Tope de seguridad: si algo se sale de control, no se borra todo.
        if ($movidas > 500000) {
            break;
        }
    }

    // El resumen se reconstruye combinando ambas tablas para poder repetir
    // la tarea sin duplicar conteos.
    $con->SQND(
        "REPLACE INTO log_resumen_diario (dia, accion, modulo, total, usuarios)
         SELECT DATE(creado_el) AS dia,
                COALESCE(accion, '') AS accion,
                COALESCE(modulo, '') AS modulo,
                COUNT(*) AS total,
                COUNT(DISTINCT idusuario) AS usuarios
         FROM (
             SELECT creado_el, accion, modulo, idusuario FROM log
             WHERE creado_el < '" . $corte . "'
             UNION ALL
             SELECT creado_el, accion, modulo, idusuario FROM log_archivo
             WHERE creado_el < '" . $corte . "'
         ) historial
         GROUP BY DATE(creado_el), COALESCE(accion, ''), COALESCE(modulo, '')"
    );

    return array('tarea' => 'archivar_historial', 'movidas' => $movidas, 'dias' => $dias);
}

$tareas = array(
    'inactivar_productos' => 'inactivarProductos',
    'marcar_inconclusos' => 'marcarInconclusos',
    'archivar_historial' => 'archivarHistorial',
);

$pedido = isset($argv[1]) ? (string) $argv[1] : 'todas';
if ($pedido === 'todas') {
    $seleccionadas = array_keys($tareas);
} elseif (isset($tareas[$pedido])) {
    $seleccionadas = array($pedido);
} else {
    fwrite(STDERR, "Tarea desconocida: {$pedido}\n");
    fwrite(STDERR, "Disponibles: " . implode(', ', array_keys($tareas)) . ", todas\n");
    exit(1);
}

$codigo = 0;
foreach ($GLOBALS['DB_NAME'] as $alias => $db) {
    $_SESSION['db'] = $alias;
    $_SESSION['id'] = 0;
    foreach ($seleccionadas as $nombre) {
        $codigo = max($codigo, ejecutarTarea($db, $alias, $tareas[$nombre]));
    }
}
exit($codigo);
