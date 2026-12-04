<?php
/**
 * Procesa la cola automática de Hacienda sin Node ni Redis.
 * Uso: php tools/procesar_hacienda.php [cantidad]
 * Recomendado: un cron cada minuto, con cantidad 1 o 2.
 */
chdir(dirname(__DIR__));
require 'config/config.php';
require 'vendor/autoload.php';

$bases = $GLOBALS['DB_NAME'] ?? array();
if (empty($bases)) {
    fwrite(STDERR, "No hay bases configuradas.\n");
    exit(1);
}
$limite = isset($argv[1]) ? max(1, min(20, (int) $argv[1])) : 2;
$total = 0;
foreach ($bases as $alias => $db) {
    $_SESSION['db'] = $alias;
    $_SESSION['id'] = 0;
    try {
        $service = new \models\hacienda\HaciendaService();
        $procesados = $service->procesarCola($limite);
        foreach ($procesados as $item) {
            $total++;
            echo json_encode(array_merge(array('base' => $db), $item), JSON_UNESCAPED_UNICODE), "\n";
        }
    } catch (\Throwable $e) {
        fwrite(STDERR, "Error en {$db}: " . $e->getMessage() . "\n");
    }
}
echo "Procesados: {$total}\n";
