<?php

namespace models;

use config\conexion;

class logsModel
{
    private static function fuenteLogs($incluirArchivo)
    {
        if (!$incluirArchivo) {
            return "log l";
        }
        return "(
            SELECT idlog, accion, modulo, nivel, detalle, idusuario, creado_el, 0 AS archivado FROM log
            UNION ALL
            SELECT idlog, accion, modulo, nivel, detalle, idusuario, creado_el, 1 AS archivado FROM log_archivo
        ) l";
    }

    private static function construirFiltros($startDate, $endDate, $modulo, $accion, $usuario, $buscar, $ocultarRutina = false, $nivel = '')
    {
        $where = array("l.creado_el BETWEEN :inicio AND :fin");
        $parametros = array(
            ':inicio' => $startDate . ' 00:00:00',
            ':fin' => $endDate . ' 23:59:59',
        );

        if ($modulo !== '') {
            $where[] = "l.modulo = :modulo";
            $parametros[':modulo'] = $modulo;
        }
        if ($accion !== '') {
            $where[] = "l.accion = :accion";
            $parametros[':accion'] = $accion;
        }
        if ($usuario > 0) {
            $where[] = "l.idusuario = :usuario";
            $parametros[':usuario'] = $usuario;
        }
        if (in_array($nivel, array('info', 'validacion', 'error', 'critico'), true)) {
            $where[] = "l.nivel = :nivel";
            $parametros[':nivel'] = $nivel;
        }
        if ($buscar !== '') {
            $where[] = "(l.detalle LIKE :buscar OR l.modulo LIKE :buscar2 OR l.accion LIKE :buscar3)";
            $parametros[':buscar'] = '%' . $buscar . '%';
            $parametros[':buscar2'] = '%' . $buscar . '%';
            $parametros[':buscar3'] = '%' . $buscar . '%';
        }
        $rutinaExplicita = ($modulo === 'Login' || $accion === 'Login' || ($modulo === 'Inventario' && $accion === 'Actualizar'));
        if ($ocultarRutina && !$rutinaExplicita) {
            $where[] = "NOT ((l.modulo = 'Inventario' AND l.accion = 'Actualizar') OR (l.modulo = 'Login' AND l.accion = 'Login'))";
        }

        return array(implode(' AND ', $where), $parametros);
    }

    public static function getLogs($startDate = '', $endDate = '', $modulo = '', $accion = '', $usuario = 0, $buscar = '', $page = 1, $perPage = 20, $ocultarRutina = false, $incluirArchivo = false, $nivel = '')
    {
        if ($startDate === '') $startDate = date('Y-m-d', strtotime('-7 days'));
        if ($endDate === '') $endDate = date('Y-m-d');
        $page = max(1, (int) $page);
        $perPage = max(1, min(200, (int) $perPage));
        $offset = ($page - 1) * $perPage;

        list($where, $parametros) = self::construirFiltros($startDate, $endDate, $modulo, $accion, (int) $usuario, $buscar, $ocultarRutina, $nivel);
        $fuente = self::fuenteLogs($incluirArchivo);
        $campoArchivo = $incluirArchivo ? 'l.archivado' : '0 AS archivado';

        $con = new conexion();
        $count = $con->SQR_ONEROW_PARAMS("SELECT COUNT(*) AS total FROM $fuente WHERE $where", $parametros);
        $total = (int) ($count['data']['total'] ?? 0);

        // La lista no trae el JSON completo: se consulta solo al abrir el detalle.
        $consulta = "SELECT l.idlog, l.accion, l.modulo, l.nivel, l.detalle, l.idusuario, l.creado_el, $campoArchivo,
                           COALESCE(NULLIF(u.nombre, ''), u.usuario, 'Sistema') AS nombre
                    FROM $fuente
                    LEFT JOIN usuario u ON u.idusuario = l.idusuario
                    WHERE $where
                    ORDER BY l.creado_el DESC, l.idlog DESC
                    LIMIT $perPage OFFSET $offset";
        $datos = $con->SQND_PARAMS($consulta, $parametros);

        return array(
            'data' => $datos['data'] ?? array(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        );
    }

    public static function getEstadisticas($startDate, $endDate, $modulo = '', $accion = '', $usuario = 0, $buscar = '', $ocultarRutina = false, $incluirArchivo = false, $nivel = '')
    {
        list($where, $parametros) = self::construirFiltros($startDate, $endDate, $modulo, $accion, (int) $usuario, $buscar, $ocultarRutina, $nivel);
        $fuente = self::fuenteLogs($incluirArchivo);
        $con = new conexion();
        $res = $con->SQR_ONEROW_PARAMS(
            "SELECT COUNT(*) AS eventos,
                    COUNT(DISTINCT l.idusuario) AS usuarios,
                    COUNT(DISTINCT l.modulo) AS modulos,
                    SUM(CASE WHEN l.accion = 'Error' THEN 1 ELSE 0 END) AS errores,
                    SUM(CASE WHEN l.nivel = 'critico' THEN 1 ELSE 0 END) AS criticos,
                    SUM(CASE WHEN l.nivel = 'validacion' THEN 1 ELSE 0 END) AS validaciones
             FROM $fuente
             WHERE $where",
            $parametros
        );
        $fila = $res['data'] ?? array();
        return array(
            'eventos' => (int) ($fila['eventos'] ?? 0),
            'usuarios' => (int) ($fila['usuarios'] ?? 0),
            'modulos' => (int) ($fila['modulos'] ?? 0),
            'errores' => (int) ($fila['errores'] ?? 0),
            'criticos' => (int) ($fila['criticos'] ?? 0),
            'validaciones' => (int) ($fila['validaciones'] ?? 0),
        );
    }

    public static function getAcciones()
    {
        $con = new conexion();
        return $con->SQND(
            "SELECT COALESCE(NULLIF(accion, ''), '(sin acción)') AS accion, COUNT(*) AS total
             FROM (
                 SELECT accion FROM log
                 UNION ALL
                 SELECT accion FROM log_archivo
             ) historial GROUP BY accion ORDER BY total DESC, accion ASC"
        )['data'] ?? array();
    }

    public static function getModulos()
    {
        $con = new conexion();
        return $con->SQND(
            "SELECT COALESCE(NULLIF(modulo, ''), '(sin módulo)') AS modulo, COUNT(*) AS total
             FROM (
                 SELECT modulo FROM log
                 UNION ALL
                 SELECT modulo FROM log_archivo
             ) historial GROUP BY modulo ORDER BY total DESC, modulo ASC"
        )['data'] ?? array();
    }

    public static function getUsuariosFiltro()
    {
        $con = new conexion();
        return $con->SQND(
            "SELECT u.idusuario, COALESCE(NULLIF(u.nombre, ''), u.usuario) AS nombre, u.usuario
             FROM usuario u
             WHERE EXISTS (SELECT 1 FROM log l WHERE l.idusuario = u.idusuario UNION ALL SELECT 1 FROM log_archivo a WHERE a.idusuario = u.idusuario)
             ORDER BY nombre ASC"
        )['data'] ?? array();
    }

    public static function getDetalle($idlog)
    {
        $con = new conexion();
        $detalle = $con->SQR_ONEROW_PARAMS(
            "SELECT l.*, COALESCE(NULLIF(u.nombre, ''), u.usuario, 'Sistema') AS nombre, 0 AS archivado
             FROM log l
             LEFT JOIN usuario u ON u.idusuario = l.idusuario
             WHERE l.idlog = :id",
            array(':id' => (int) $idlog)
        );
        if (!empty($detalle['data'])) return $detalle;
        return $con->SQR_ONEROW_PARAMS(
            "SELECT a.*, COALESCE(NULLIF(u.nombre, ''), u.usuario, 'Sistema') AS nombre, 1 AS archivado
             FROM log_archivo a
             LEFT JOIN usuario u ON u.idusuario = a.idusuario
             WHERE a.idlog = :id",
            array(':id' => (int) $idlog)
        );
    }

    public static function getStorageStats()
    {
        $con = new conexion();
        $datos = $con->SQR_ONEROW(
            "SELECT COUNT(*) AS total, MIN(creado_el) AS minimo, MAX(creado_el) AS maximo FROM log"
        );
        $tamano = $con->SQR_ONEROW(
            "SELECT ROUND((COALESCE(data_length, 0) + COALESCE(index_length, 0)) / 1024 / 1024, 2) AS mb
             FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'log'"
        );
        $archivo = $con->SQR_ONEROW("SELECT COUNT(*) AS total FROM log_archivo");
        $archivoTamano = $con->SQR_ONEROW(
            "SELECT ROUND((COALESCE(data_length, 0) + COALESCE(index_length, 0)) / 1024 / 1024, 2) AS mb
             FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'log_archivo'"
        );
        return array(
            'total' => (int) ($datos['data']['total'] ?? 0),
            'minimo' => $datos['data']['minimo'] ?? null,
            'maximo' => $datos['data']['maximo'] ?? null,
            'mb' => (float) ($tamano['data']['mb'] ?? 0),
            'archivados' => (int) ($archivo['data']['total'] ?? 0),
            'archivoMb' => (float) ($archivoTamano['data']['mb'] ?? 0),
            'retencionDias' => 365,
        );
    }
}
