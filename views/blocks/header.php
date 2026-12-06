<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
	<meta name="csrf-token" content="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
	<meta name="app-version" content="<?= \config\version::CURRENT ?>">
	<link rel="stylesheet" type="text/css" href="/css/main.min.css?v=<?= rand(1, 1000) ?>">
	<link rel="stylesheet" type="text/css" href="/css/ui-system-shell.css?v=<?= rand(1, 1000) ?>">
	<link rel="stylesheet" type="text/css" href="/css/ui-system.css?v=<?= rand(1, 1000) ?>" id="ui-system-css">
	<link rel="stylesheet" type="text/css" href="/css/facturar-guia.css?v=<?= rand(1, 1000) ?>">
	<link rel="stylesheet" type="text/css" href="/css/facturar-bienvenida.css?v=<?= rand(1, 1000) ?>">
	<link rel="stylesheet" type="text/css" href="/css/wiki.css?v=<?= rand(1, 1000) ?>">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.3.0/font/bootstrap-icons.css">
	<link rel="icon" type="image/png" href="/img/favicon.ico" />
	<title>Dashboard <?= $_SERVER['SERVER_NAME'] == "soporte-lumiere.com" || $_SERVER['SERVER_NAME'] == "local-lumiere.com" ?"- Soporte" :""?></title>
</head>
