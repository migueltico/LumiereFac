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
use config\cache;

class estadisticasController extends view

{
    public function getMoreSalesPerMonth()
    {
        // Los datos del dashboard pueden tener hasta 8 h de antigüedad.
        // Evita repetir agregaciones sobre detalle_factura/facturas en cada carga.
        $json = cache::remember(
            'dashboard:more-sales:' . ($_SESSION['db'] ?? 'default'),
            cache::DASHBOARD_TTL,
            function () {
                $result = estadisticas::getMoreSalesPerMonth();
                $rows = is_array($result['data'] ?? null) ? $result['data'] : [];
                $columnsName = [];
                $Cantidad = [];
                foreach ($rows as $value) {
                    $columnsName[] = strtoupper(($value['descripcion'] ?? '') . ' - COD:' . ($value['codigo'] ?? ''));
                    $Cantidad[] = $value['cantidad_Total'] ?? 0;
                }
                return ['columns' => $columnsName, 'cantidad' => $Cantidad];
            }
        );
        header('Content-Type: application/json');
        echo json_encode($json);
    }

    public function getLastWeekSales()
    {
        $json = cache::remember(
            'dashboard:last-week:' . date('o-W') . ':' . ($_SESSION['db'] ?? 'default'),
            cache::DASHBOARD_TTL,
            function () {
                $result = estadisticas::getLastWeekSales();
                $dias = ["Lunes", "Martes", "Miercoles", "Jueves", "Viernes", "Sabado", "Domingo"];
                $rows = is_array($result['data'] ?? null) ? $result['data'] : [];
                $Cantidad = [];
                foreach ($rows as $value) {
                    $Cantidad[] = $value['cantidad'] ?? 0;
                }
                return ['columns' => $dias, 'cantidad' => $Cantidad];
            }
        );
        header('Content-Type: application/json');
        echo json_encode($json);
    }
}
