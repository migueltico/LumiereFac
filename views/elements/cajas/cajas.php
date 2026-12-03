<div class="row">
    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-2">
            <div class="card-header">
                <h4>Cajas</h4>
                <?php if (array_key_exists("caja_crear_caja", $_SESSION['permisos'])) :  ?>
                    <a href="#" id="btnNewBox" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#cajas_addcaja" data-toggle="tooltip" data-placement="bottom" title="Nueva Caja Diaria">Abrir Nueva Caja</a>
                <?php endif;  ?>
            </div>

            <div class="card-body">
                <div class="row">
                    <?php foreach ($cajas as $caja) :  ?>
                        <?php if ($caja['estado'] != 4) :  ?>
                            <div class="col-lg-3 col-md-6 col-sm-12">
                                <div class="card text-white bg-<?= ($caja['estado'] == 0 ? "danger" : ($caja['estado'] == 1 ? "success" : "warning")) ?> mb-3 <?= ($caja['idvendedor'] == $_SESSION['id'] ? "shadow  mb-5 bg-body rounded" : '') ?> " style="max-width: 100%;min-height:150px; position:relative;">
                                    <div class="card-header <?= ($caja['idvendedor'] == $_SESSION['id'] && $caja['estado'] != 3 ? "own_caja" : '') ?>">
                                        <h5>Cajero asignado: <?= $caja['nombre_vendedor'] ?> | <?= $caja['fecha_init'] ?></h5>
                                    </div>
                                    <?php
                                    $estado = ['Pendiente', 'Abierta', 'Cerrada']
                                    ?>
                                    <div class="card-body">
                                        <h5 class="card-title">Caja ID: <strong> <?= $caja['idcaja'] ?></strong></h5>
                                        <h5 class="card-title">Caja Base: <strong> ₡<?= $caja['caja_base'] ?></strong></h5>
                                        <h5 class="card-title">Estado: <strong> <?= $estado[$caja['estado']] ?></strong></h5>
                                        <?php if ($caja['estado'] == 0 && $caja['idvendedor'] == $_SESSION['id']) :  ?>
                                            <button class="btn btnAbrirCajaEstado" data-caja="<?= $caja['idcaja'] ?>" style="border:1px solid white;color:white;">Abrir Caja</button>
                                        <?php elseif ($caja['estado'] == 1  && ($caja['idvendedor'] == $_SESSION['id'] || array_key_exists("caja_cerrar_caja", $_SESSION['permisos']))) :  ?>
                                            <button class="btn btnCerrarCajaEstado" data-toggle="modal" data-target="#cajas_cerrarCaja" data-monto="<?= $caja['caja_base'] ?>" data-caja="<?= $caja['idcaja'] ?>" style="border:1px solid white;color:white;">Cerrar Caja</button>
                                        <?php elseif ($caja['estado'] == 2  && $caja['idvendedor'] == $_SESSION['id']) :  ?>
                                            <button class="btn btnVerCajaEstado" data-caja="<?= $caja['idcaja'] ?>" style="border:1px solid white;color:white;">Ver Estado</button>
                                        <?php endif;  ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif;  ?>
                    <?php endforeach;  ?>
                </div>
            </div>
        </div>
    </div>
    <style>
        .cajas-filtro-form {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            align-items: flex-end;
            margin-bottom: 1rem;
        }
        .cajas-filtro-form label {
            margin: 0;
            font-size: .82rem;
            color: #5f6b7a;
        }
        .cajas-filtro-form input[type="date"] {
            display: block;
            margin-top: .2rem;
            min-width: 145px;
        }
        .cajas-filtro-resumen {
            margin-left: auto;
            font-size: .82rem;
            color: #6c757d;
            padding-bottom: .45rem;
        }
        .cajas-historial td {
            vertical-align: middle;
        }
        .cajas-comentario {
            max-width: 320px;
            white-space: normal;
        }
        @media (max-width: 767.98px) {
            .cajas-filtro-resumen {
                margin-left: 0;
            }
        }
    </style>

    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-2">
            <div class="card-header">
                <h4 class="mb-0">Historial de cajas</h4>
            </div>

            <div class="card-body">
                <?php if (!empty($cajasError)) : ?>
                    <div class="alert alert-warning py-2"><?= htmlspecialchars($cajasError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form id="cajasFiltroForm" class="cajas-filtro-form">
                    <label>
                        Desde
                        <input type="date" class="form-control form-control-sm" name="start" id="cajasFiltroStart"
                               value="<?= htmlspecialchars($cajasRangoInicio ?? date('Y-m-d', strtotime('-1 month')), ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <label>
                        Hasta
                        <input type="date" class="form-control form-control-sm" name="end" id="cajasFiltroEnd"
                               value="<?= htmlspecialchars($cajasRangoFin ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm" id="cajasFiltroBtn">
                        <i class="bi bi-search"></i> Filtrar
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="mes-actual">Mes actual</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="mes-anterior">Mes anterior</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="ultimos-30">Últimos 30 días</button>
                    <button type="button" class="btn btn-link btn-sm" id="cajasFiltroLimpiar">Limpiar</button>
                    <span id="cajasFiltroResumen" class="cajas-filtro-resumen">
                        <?= count($cajaslast) ?> caja(s) · <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoInicio ?? 'now'))) ?> al <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoFin ?? 'now'))) ?>
                    </span>
                </form>
                <div id="cajasFiltroError" class="alert alert-danger py-2 d-none" role="alert"></div>
                <div id="cajasHistorial">
                    <?php include __DIR__ . '/cajasHistorial.php'; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include_once(self::modal('modalAddCaja')) ?>
<?php include_once(self::modal('modalCerrarCaja')) ?>