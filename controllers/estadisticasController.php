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
use models\estadisticasModel as estadisticas;

class estadisticasController extends view

{
    public function getMoreSalesPerMonth()
    {
        $result = estadisticas::getMoreSalesPerMonth();
        $json = array('columns' => array(), 'cantidad' => array());

        if (!is_array($result) || !isset($result['data']) || !is_array($result['data'])) {
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('columns' => array(), 'cantidad' => array(), 'error' => 'No se pudieron cargar las estadísticas'));
            return;
        }

        if (isset($result['error']) && $result['error'] !== '00000') {
            $json['error'] = 'No se pudieron cargar las estadísticas';
        }

        foreach ($result['data'] as $value) {
            $json['columns'][] = strtoupper(($value['descripcion'] ?? '') . ' - COD:' . ($value['codigo'] ?? ''));
            $json['cantidad'][] = (int) ($value['cantidad_Total'] ?? 0);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($json, JSON_UNESCAPED_UNICODE);
    }
    public function getLastWeekSales()
    {
        $result = estadisticas::getLastWeekSales();
        $dias = ["Lunes", "Martes", "Miercoles", "Jueves", "Viernes", "Sabado", "Domingo"];
        $json = array('columns' => $dias, 'cantidad' => array());

        if (!is_array($result) || !isset($result['data']) || !is_array($result['data'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('columns' => $dias, 'cantidad' => array(), 'error' => 'No se pudieron cargar las estadísticas'));
            return;
        }

        if (isset($result['error']) && $result['error'] !== '00000') {
            $json['error'] = 'No se pudieron cargar las estadísticas';
        }

        foreach ($result['data'] as $value) {
            $json['cantidad'][] = (int) ($value['cantidad'] ?? 0);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($json, JSON_UNESCAPED_UNICODE);
    }
}
