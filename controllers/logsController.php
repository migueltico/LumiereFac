<?php

namespace controllers;
// manda a llamar al controlador de vistas
use config\view;
// manda a llamar al controlador de conexiones a bases de datos
use models\usuariosModel as users;
use Dompdf\Dompdf;
use Dompdf\Options;
//Funciones de ayuda
use config\helper as help;
// la clase debe llamarse igual que el controlador respetando mayusculas
use models\logsModel as logs;

class logsController extends view

{
    public function index()
    {
        try {
  
            $filtros  = logs::getActionsAndModulesFilters();
            $data['acciones'] = $filtros['acciones'];
            $data['modulos'] = $filtros['modulos'];
            echo view::renderElement('logs/logs', $data);
        } catch (\Throwable $th) {
            echo $th->getMessage();
        }
    }

    /**
     * Logs paginados + filtros para la SPA.
     */
    public function logsJson()
    {
        $filtros = logs::getActionsAndModulesFilters();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = (int) ($_GET['perPage'] ?? 20);
        $perPage = min(1000, max(10, $perPage));

        $result = logs::getLogs(
            $_GET['startDate'] ?? '',
            $_GET['endDate'] ?? '',
            $_GET['modulo'] ?? '',
            $_GET['accion'] ?? '',
            $_GET['usuario'] ?? '',
            $page,
            $perPage
        );

        $items = (is_array($result) && isset($result['data']) && is_array($result['data'])) ? $result['data'] : array();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'items' => $items,
            'page' => $page,
            'perPage' => $perPage,
            'hasMore' => count($items) === $perPage,
            'filtros' => array(
                'acciones' => $filtros['acciones'] ?? array(),
                'modulos' => $filtros['modulos'] ?? array(),
            ),
        ), JSON_UNESCAPED_UNICODE);
    }

    public function getLogs()
    {
        $startDate = $_POST['startDate'];
        $endDate = $_POST['endDate'];
        $modulo = $_POST['modulo'];
        $accion = $_POST['accion'];
        $usuario = $_POST['usuario'];
        $page = $_POST['currentPage'];
        $perPage = $_POST['perPage'];


        $logs = logs::getLogs($startDate, $endDate, $modulo, $accion, $usuario, $page, $perPage);
        $data['logs'] = $logs['data'];


        echo view::renderElement('logs/logsTable', $data);
    }

    public function getLogsRows()
    {
        $startDate = $_POST['startDate'];
        $endDate = $_POST['endDate'];
        $modulo = $_POST['modulo'];
        $accion = $_POST['accion'];
        $usuario = $_POST['usuario'];
        $page = $_POST['currentPage'];
        $perPage = $_POST['perPage'];
        
        //get continuetion of logs example: if currentPage = 2 and perPage = 10, the logs will be from 11 to 20

        $countFrom = ($page - 1) * $perPage;

        $data['countFrom'] = $countFrom;

        $data['logs'] = logs::getLogs($startDate, $endDate, $modulo, $accion, $usuario, $page, $perPage)['data'];
        echo view::renderElement('logs/logsRow', $data);
    }
}
