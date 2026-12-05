<?php
/**
 * Aplica las migraciones nuevas a cada base configurada en DB_NAME.
 *
 * Uso local/producción:
 *   php tools/migrar_novedades.php              # simulación
 *   php tools/migrar_novedades.php --apply      # aplica
 *   php tools/migrar_novedades.php --apply --only=notas,compras,indices
 *
 * La limpieza de tablas legacy es deliberadamente manual:
 *   mysql ... < sql/2026-12-04_limpieza-segura.sql
 *
 * No usa el router ni sesiones. Debe ejecutarse desde la raíz del proyecto.
 */

$raiz = dirname(__DIR__);
chdir($raiz);
$_SERVER['DOCUMENT_ROOT'] = $raiz;
require $raiz . '/config/config.php';

$argumentos = $argv ?? array();
$apply = in_array('--apply', $argumentos, true);
$only = null;
foreach ($argumentos as $arg) {
    if (strpos($arg, '--only=') === 0) {
        $only = array_filter(array_map('trim', explode(',', substr($arg, 7))));
    }
}

$migraciones = array(
    'notas' => 'sql/2026-12-04_notas-credito-debito.sql',
    'proveedores' => 'sql/2026-12-04_proveedores.sql',
    'compras' => 'sql/2026-12-04_compras-inventario.sql',
    'indices' => 'sql/2026-12-04_indices-rendimiento-v2.sql',
    'tiendas' => 'sql/2026-12-04_multitienda-base.sql',
    'hacienda' => 'sql/2026-12-04_hacienda-facturacion.sql',
    'hacienda_cola' => 'sql/2026-12-04_hacienda-cola.sql',
    'hacienda_config' => 'sql/2026-12-04_hacienda-config-cabys.sql',
    'cabys_catalogo' => 'sql/2026-12-04_cabys-catalogo-manual.sql',
    'hacienda_email' => 'sql/2026-12-04_hacienda-email.sql',
    'hacienda_email_auto' => 'sql/2026-12-04_hacienda-email-auto.sql',
    'hacienda_barrio' => 'sql/2026-12-04_hacienda-config-barrio.sql',
    'hacienda_envio' => 'sql/2026-12-05_hacienda-envio.sql',
    'facturas_procesadas' => 'sql/2026-12-05_facturas-procesadas.sql',
    'notas_iva' => 'sql/2026-12-05_notas-iva.sql',
    'xml_defaults' => 'sql/2026-12-05_xml-defaults.sql',
    'procesadas_historial' => 'sql/2026-12-05_procesadas-historial.sql',
    'cr_ubicaciones' => 'sql/2026-12-05_cr_ubicaciones.sql',
);

if ($only) {
    $migraciones = array_intersect_key($migraciones, array_flip($only));
}

$bases = $GLOBALS['DB_NAME'] ?? array();
if (!is_array($bases) || empty($bases)) {
    fwrite(STDERR, "No hay bases configuradas en DB_NAME.\n");
    exit(1);
}

printf("Modo: %s\n", $apply ? 'APLICAR' : 'SIMULACIÓN (usar --apply para ejecutar)');
printf("Host: %s\n", DB_HOST);
foreach ($bases as $alias => $base) {
    printf("Base [%s] => %s\n", $alias, $base);
    if (!$apply) continue;

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . $base . ';charset=utf8mb4',
            DB_USER,
            $DB_PASS,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
            )
        );
        foreach ($migraciones as $nombre => $archivo) {
            $ruta = $raiz . '/' . $archivo;
            if (!is_file($ruta)) {
                throw new RuntimeException('No existe la migración: ' . $archivo);
            }
            echo "  - $nombre... ";
            $pdo->exec(file_get_contents($ruta));
            echo "OK\n";
        }
        $tablas = $pdo->query("SHOW TABLES LIKE 'notas_credito_debito'")->fetchAll();
        if (!$tablas) {
            throw new RuntimeException('La tabla de notas no quedó creada.');
        }
        echo "  listo\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "  ERROR en $base: " . $e->getMessage() . "\n");
        exit(2);
    }
}

echo $apply ? "Migraciones aplicadas.\n" : "Simulación terminada. No se modificó ninguna base.\n";
