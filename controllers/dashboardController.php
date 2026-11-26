<?php

namespace controllers;

use config\view;

class dashboardController extends view
{
    /**
     * La aplicación anterior fue retirada: todo el front vive en /app.
     */
    public function index($var)
    {
        header('Location: /app');
        http_response_code(302);
        exit;
    }
}
