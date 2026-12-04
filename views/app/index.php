<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lumiere</title>
    <link rel="icon" type="image/png" href="/img/favicon.ico" />
    <link rel="stylesheet" type="text/css" href="/css/main.min.css?v=<?= rand(1, 1000) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.3.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/js/app/app.css?v=<?= rand(1, 1000) ?>">
</head>

<body class="app-body">
    <div id="lumi-app">
        <div class="app-arranque">Cargando Lumiere…</div>
    </div>

    <script>
        window.__LUMI_SESION__ = <?= json_encode(array(
            'usuario' => $usuario,
            'nombre' => $nombre,
            'db' => $db,
            'rolname' => $rolname,
        ), JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script type="module" src="/js/app/spa.js?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/assets/js/app/spa.js') ?: rand(1, 1000) ?>"></script>
</body>

</html>
