<?php

namespace controllers;

use config\cache;
use config\view;
use models\ubicacionesModel as ubicaciones;

class ubicacionesController extends view
{
    private function json($payload)
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=31536000');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function provincias()
    {
        $data = cache::remember('geo:provincias', cache::GEO_TTL, function () {
            return ubicaciones::provincias();
        });
        $this->json(array('ok' => true, 'data' => $data));
    }

    public function cantones()
    {
        $provincia = (int) ($_GET['provincia'] ?? 0);
        $key = 'geo:cantones:' . $provincia;
        $data = cache::remember($key, cache::GEO_TTL, function () use ($provincia) {
            return ubicaciones::cantones($provincia);
        });
        $this->json(array('ok' => true, 'data' => $data));
    }

    public function distritos()
    {
        $canton = (int) ($_GET['canton'] ?? 0);
        $key = 'geo:distritos:' . $canton;
        $data = cache::remember($key, cache::GEO_TTL, function () use ($canton) {
            return ubicaciones::distritos($canton);
        });
        $this->json(array('ok' => true, 'data' => $data));
    }

    public function arbol()
    {
        $data = cache::remember('geo:arbol', cache::GEO_TTL, function () {
            return ubicaciones::arbol();
        });
        $this->json(array('ok' => true, 'provincias' => $data['provincias'] ?? array(), 'actualizado' => $data['actualizado'] ?? null));
    }
}
