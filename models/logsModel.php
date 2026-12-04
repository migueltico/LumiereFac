<?php

namespace models;

use config\helper as h;
use config\conexion;

class logsModel
{
    /**
     * Obtiene los registros de logs según los filtros especificados.
     *
     * @param string $startDate Fecha de inicio para filtrar los registros (opcional).
     * @param string $endDate Fecha de fin para filtrar los registros (opcional).
     * @param string $modulo Módulo para filtrar los registros (opcional).
     * @param string $accion Acción para filtrar los registros (opcional).
     * @param string $usuario Usuario para filtrar los registros (opcional).
     * @param int $page Número de página para paginar los resultados (opcional, valor predeterminado: 1).
     * @param int $perPage Cantidad de registros por página (opcional, valor predeterminado: 500).
     * @return array Arreglo con los registros de logs que cumplen con los filtros especificados.
     */
    public static function getLogs($startDate = '', $endDate = '', $modulo = '', $accion = '', $usuario = '', $page = 1, $perPage = 20)
    {
        $less7Days = date('Y-m-d', strtotime('-7 days'));
        $startDate = $startDate == '' ? $less7Days : (string) $startDate;
        $endDate = $endDate == '' ? date('Y-m-d') : (string) $endDate;
        $page = max(1, (int) $page);
        $perPage = max(1, min(500, (int) $perPage));
        $limit = $perPage;
        $offset = ($page - 1) * $perPage;

        $whereClauses = array();
        $parametros = array();

        $whereClauses[] = "l.creado_el BETWEEN :inicio AND :fin";
        $parametros[':inicio'] = $startDate . ' 00:00:00';
        $parametros[':fin'] = $endDate . ' 23:59:59';

        if ($modulo !== '') {
            $whereClauses[] = "l.modulo LIKE :modulo";
            $parametros[':modulo'] = '%' . $modulo . '%';
        }
        if ($accion !== '') {
            $whereClauses[] = "l.accion LIKE :accion";
            $parametros[':accion'] = '%' . $accion . '%';
        }
        if ($usuario !== '') {
            $whereClauses[] = "l.idusuario LIKE :usuario";
            $parametros[':usuario'] = '%' . $usuario . '%';
        }

        $consulta = "SELECT l.*, u.nombre
            FROM log l
            INNER JOIN usuario u ON l.idusuario = u.idusuario
            WHERE " . implode(' AND ', $whereClauses) . "
            ORDER BY l.creado_el DESC
            LIMIT $limit OFFSET $offset";

        return (new conexion())->SQND_PARAMS($consulta, $parametros);
    }
    public static function getActionsAndModulesFilters()
    {
        $con = new conexion();
        $consulta = "SELECT DISTINCT l.accion
            FROM log l
            ORDER BY l.accion ASC";
        $result1 = $con->MRQ($consulta);

        $consulta = "SELECT DISTINCT l.modulo
            FROM log l
            ORDER BY l.modulo ASC";
        $result2 = $con->MRQ($consulta);



        return [
            "acciones" => $result1,
            "modulos" => $result2
        ];
    }
    
    
}

