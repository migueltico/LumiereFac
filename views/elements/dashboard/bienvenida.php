<?php
$nombreCompleto = trim((string) ($_SESSION['nombre'] ?? ''));
if ($nombreCompleto === '') {
    $nombreCompleto = trim((string) ($_SESSION['usuario'] ?? ''));
}
if ($nombreCompleto === '') {
    $nombreCompleto = 'Usuario';
}
?>
<div class="dash-bienvenida">
    <div class="dash-bienvenida-card">
        <div class="dash-bienvenida-icono"><i class="bi bi-person-check"></i></div>
        <h2>Bienvenida, <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="dash-bienvenida-texto">Tu usuario no tiene permiso para ver el dashboard ni las estadísticas.</p>
        <p class="dash-bienvenida-nota">Si necesitás acceso, pedile a un administrador que te active el permiso <strong>Dashboard y estadísticas</strong> en <strong>Permisos</strong>.</p>
    </div>
</div>
