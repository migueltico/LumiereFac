<?php
// $expire=15*60*60;
// session_set_cookie_params($expire);
// server should keep session data for AT LEAST 30 hour
set_time_limit(1300);
ini_set('memory_limit', '3072M');
ini_set('session.gc_maxlifetime', 120000);
if ($_SERVER['SERVER_NAME'] == "soporte-lumiere.com") {
    set_include_path('/var/www/soporte');
} else {
    set_include_path('/var/www/lumiere');
}
// each client should remember their session id for EXACTLY 30 hour
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(array(
    'lifetime' => 120000,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
));




session_start();

//error_reporting(E_ALL);
date_default_timezone_set('America/Costa_Rica');
ini_set('display_errors', '0');
set_exception_handler(function (\Throwable $error) {
    error_log('[Lumiere] ' . $error->getMessage() . ' en ' . $error->getFile() . ':' . $error->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        $esJson = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
        if ($esJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => true, 'msg' => 'Ocurrió un error interno. Intentá nuevamente.'));
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<h1>Error interno</h1><p>No se pudo completar la solicitud.</p>';
        }
    }
    exit;
});
require 'config/config.php';
require_once 'vendor/autoload.php';
//require_once 'config/autoload.php';
//Config\Autoload::on();
$err = new config\Config;
$err->route();
$err->err();
