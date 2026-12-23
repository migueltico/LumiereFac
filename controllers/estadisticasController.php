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
    private function puedeDashboard()
    {
        return \config\Permissions::can('dashboard_modulo');
    }

    private function denegarDashboard()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => false, 'error' => true, 'msg' => 'No tenés permiso para ver el dashboard ni las estadísticas.'));
    }

    private function claveMasVendidos()
    {
        return 'dashboard:more-sales:' . ($_SESSION['db'] ?? 'default');
    }

    private function claveSemana()
    {
        return 'dashboard:last-week:' . date('o-W') . ':' . ($_SESSION['db'] ?? 'default');
    }

    private function claveResumen()
    {
        return 'dashboard:resumen:' . ($_SESSION['db'] ?? 'default');
    }

    public function getMoreSalesPerMonth()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        // Los datos del dashboard pueden tener hasta 8 h de antigüedad.
        // Evita repetir agregaciones sobre detalle_factura/facturas en cada carga.
        $json = cache::remember(
            $this->claveMasVendidos(),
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
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $json = cache::remember(
            $this->claveSemana(),
            cache::DASHBOARD_TTL,
            function () {
                $result = estadisticas::getLastWeekSales();
                $dias = ["Lunes", "Martes", "Miercoles", "Jueves", "Viernes", "Sabado", "Domingo"];
                $rows = is_array($result['data'] ?? null) ? $result['data'] : [];
                // El gráfico siempre debe tener los 7 días, incluso si un día
                // no tuvo facturas. DAYOFWEEK-1 devuelve lunes=1...domingo=0.
                $porDia = array();
                foreach ($rows as $value) {
                    $porDia[(int) ($value['dia'] ?? 0)] = (int) ($value['cantidad'] ?? 0);
                }
                $Cantidad = array();
                for ($i = 0; $i < 7; $i++) {
                    $indice = ($i + 1) % 7; // lunes(1)..sábado(6), domingo(0)
                    $Cantidad[] = $porDia[$indice] ?? 0;
                }
                return ['columns' => $dias, 'cantidad' => $Cantidad];
            }
        );
        header('Content-Type: application/json');
        echo json_encode($json);
    }

    public function resumen()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $datos = cache::remember(
            $this->claveResumen(),
            cache::DASHBOARD_RESUMEN_TTL,
            function () {
                return estadisticas::getResumenDashboard();
            }
        );
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'ok' => true,
            'data' => $datos,
            'cache' => cache::meta($this->claveResumen(), cache::DASHBOARD_RESUMEN_TTL),
        ), JSON_UNESCAPED_UNICODE);
    }

    /**
     * Estado del caché para mostrarlo en el dashboard sin exponer el contenido.
     */
    public function cacheStatus()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        $ttl = cache::DASHBOARD_TTL;
        header('Content-Type: application/json');
        echo json_encode(array(
            'ttl' => $ttl,
            'masVendidos' => cache::meta($this->claveMasVendidos(), $ttl),
            'semana' => cache::meta($this->claveSemana(), $ttl),
            'resumen' => cache::meta($this->claveResumen(), cache::DASHBOARD_RESUMEN_TTL),
        ));
    }

    /**
     * Invalida las dos entradas del dashboard para forzar una recarga.
     */
    public function refreshCache()
    {
        if (!$this->puedeDashboard()) { $this->denegarDashboard(); return; }
        cache::forget($this->claveMasVendidos());
        cache::forget($this->claveSemana());
        cache::forget($this->claveResumen());
        header('Content-Type: application/json');
        echo json_encode(array('ok' => true, 'msg' => 'Caché del dashboard invalidado'));
    }
}
