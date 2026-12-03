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
        .cajas-corte {
            background: linear-gradient(135deg, #0f2f4f 0%, #1b4f72 100%);
            color: #fff;
            border-radius: .65rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 6px 18px rgba(15, 47, 79, .18);
        }
        .cajas-corte-etiqueta {
            font-size: .72rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            opacity: .75;
            margin-bottom: .15rem;
        }
        .cajas-corte-titulo {
            font-size: 1.55rem;
            line-height: 1.15;
            font-weight: 700;
        }
        .cajas-corte-detalle {
            margin-top: .25rem;
            font-size: .86rem;
            opacity: .85;
        }
        .cajas-corte-resultado {
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: .45rem;
            padding: .45rem .7rem;
            font-size: .82rem;
            white-space: nowrap;
        }
        .cajas-filtro-panel {
            background: #f8fafc;
            border: 1px solid #e3e9ef;
            border-radius: .55rem;
            padding: .85rem;
        }
        .cajas-filtro-form {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            align-items: flex-end;
            margin-bottom: 0;
        }
        .cajas-filtro-form label {
            margin: 0;
            font-size: .78rem;
            color: #5f6b7a;
        }
        .cajas-filtro-form input[type="date"],
        .cajas-filtro-form input[type="month"] {
            display: block;
            margin-top: .2rem;
            min-width: 142px;
        }
        .cajas-filtro-resumen {
            margin-left: auto;
            font-size: .8rem;
            color: #6c757d;
            padding-bottom: .45rem;
        }
        .cajas-buscador {
            position: relative;
            flex: 1 1 260px;
            min-width: 220px;
        }
        .cajas-buscador input {
            padding-left: 2rem;
        }
        .cajas-buscador i {
            position: absolute;
            left: .7rem;
            top: 50%;
            transform: translateY(-50%);
            color: #91a0b2;
            font-size: .85rem;
        }
        .cajas-historial td {
            vertical-align: middle;
        }
        .cajas-comentario {
            max-width: 320px;
            white-space: normal;
        }
        .cajas-atajos {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .35rem;
        }
        .cajas-usuario-filtro {
            position: relative;
            min-width: 210px;
        }
        .cajas-usuario-filtro > label {
            display: block;
            font-size: .78rem;
            color: #5f6b7a;
            margin-bottom: .2rem;
        }
        .cajas-usuario-toggle {
            width: 100%;
            text-align: left;
            background: #fff;
            border: 1px solid #ced4da;
            border-radius: .25rem;
            padding: .35rem .5rem;
            font-size: .85rem;
        }
        .cajas-usuario-toggle::after {
            content: "▾";
            float: right;
            color: #7b8a9a;
        }
        .cajas-usuario-panel {
            position: absolute;
            z-index: 20;
            top: calc(100% + 4px);
            right: 0;
            width: 290px;
            background: #fff;
            border: 1px solid #d5dee7;
            border-radius: .45rem;
            box-shadow: 0 10px 24px rgba(18, 43, 68, .18);
            padding: .5rem;
        }
        .cajas-usuario-lista {
            max-height: 230px;
            overflow-y: auto;
            margin-top: .4rem;
            border-top: 1px solid #edf1f5;
        }
        .cajas-usuario-opcion {
            display: block;
            width: 100%;
            text-align: left;
            padding: .45rem .55rem;
            border: none;
            border-radius: .3rem;
            background: transparent;
            font-size: .84rem;
            color: #2c3e50;
        }
        .cajas-usuario-opcion:hover,
        .cajas-usuario-opcion.activo {
            background: #eaf3fb;
            color: #0b5e94;
        }
        .cajas-usuario-vacio {
            padding: .6rem;
            color: #8a97a6;
            font-size: .82rem;
            text-align: center;
        }
        .cajas-historial thead th {
            background: #eef3f8;
            border-bottom: 2px solid #d5e0ea !important;
            white-space: nowrap;
            cursor: pointer;
            user-select: none;
        }
        .cajas-historial thead th:hover {
            background: #e2ebf4;
        }
        .cajas-historial thead th::after {
            content: "";
            display: inline-block;
            width: 1em;
        }
        .cajas-historial thead th.sorted-asc::after {
            content: " ↑";
        }
        .cajas-historial thead th.sorted-desc::after {
            content: " ↓";
        }
        .cajas-historial tbody tr:nth-child(even) {
            background: #fcfdfe;
        }
        @media (max-width: 767.98px) {
            .cajas-filtro-resumen {
                margin-left: 0;
                width: 100%;
                padding-bottom: 0;
            }
            .cajas-corte-titulo {
                font-size: 1.25rem;
            }
        }
    </style>

    <div class="col-lg-12 col-md-12 col-sm-12">
        <div class="card mb-2">
            <div class="card-header">
                <h4 class="mb-0">Historial de cajas</h4>
            </div>

            <div class="card-body">
                <?php
                $corte = $cajasCorte ?? array(
                    'titulo' => 'Período seleccionado',
                    'detalle' => 'Elegí un rango de fechas para ver el historial'
                );
                ?>
                <?php if (!empty($cajasError)) : ?>
                    <div class="alert alert-warning py-2"><?= htmlspecialchars($cajasError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <div class="cajas-corte">
                    <div>
                        <div class="cajas-corte-etiqueta">Corte de cajas</div>
                        <div class="cajas-corte-titulo" id="cajasCorteTitulo">
                            <?= htmlspecialchars($corte['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="cajas-corte-detalle" id="cajasCorteDetalle">
                            <?= htmlspecialchars($corte['detalle'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                    <div class="cajas-corte-resultado">
                        <strong id="cajasCorteResultado"><?= count($cajaslast) ?></strong> caja(s) cerrada(s)
                    </div>
                </div>

                <div class="cajas-filtro-panel">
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
                        <label>
                            Mes completo
                            <input type="month" class="form-control form-control-sm" id="cajasMes"
                                   value="<?= htmlspecialchars(substr($cajasRangoInicio ?? date('Y-m-d'), 0, 7), ENT_QUOTES, 'UTF-8') ?>">
                        </label>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="cajasVerMes">
                            <i class="bi bi-calendar3"></i> Ver mes
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm" id="cajasFiltroBtn">
                            <i class="bi bi-search"></i> Aplicar rango
                        </button>
                        <div class="cajas-usuario-filtro">
                            <label for="cajasUsuarioToggle">Usuario</label>
                            <button type="button" class="cajas-usuario-toggle" id="cajasUsuarioToggle"
                                    aria-haspopup="listbox" aria-expanded="false">
                                <span id="cajasUsuarioLabel"><?= htmlspecialchars($cajasUsuarioNombre ?? 'Todos los usuarios', ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <input type="hidden" name="usuario" id="cajasUsuario" value="<?= (int) ($cajasUsuarioId ?? 0) ?>">
                            <div class="cajas-usuario-panel d-none" id="cajasUsuarioPanel">
                                <input type="search" class="form-control form-control-sm" id="cajasUsuarioBuscar"
                                       placeholder="Buscar usuario habilitado…" autocomplete="off">
                                <div class="cajas-usuario-lista" id="cajasUsuarioLista" role="listbox">
                                    <button type="button" class="cajas-usuario-opcion <?= (int) ($cajasUsuarioId ?? 0) === 0 ? 'activo' : '' ?>"
                                            data-id="0" data-nombre="Todos los usuarios">Todos los usuarios</button>
                                    <?php foreach (($cajasUsuarios ?? array()) as $usuario) : ?>
                                        <button type="button" class="cajas-usuario-opcion <?= (int) ($cajasUsuarioId ?? 0) === (int) $usuario['idusuario'] ? 'activo' : '' ?>"
                                                data-id="<?= (int) $usuario['idusuario'] ?>"
                                                data-nombre="<?= htmlspecialchars((string) $usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars((string) $usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="cajas-buscador">
                            <i class="bi bi-search"></i>
                            <input type="search" class="form-control form-control-sm" id="cajasBuscar"
                                   placeholder="Buscar caja, usuario o comentario…" autocomplete="off">
                        </div>
                        <span id="cajasFiltroResumen" class="cajas-filtro-resumen">
                            <?= count($cajaslast) ?> caja(s) · <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoInicio ?? 'now'))) ?> al <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoFin ?? 'now'))) ?>
                        </span>
                    </form>
                    <div class="cajas-atajos mt-2">
                        <span class="text-muted small">Períodos rápidos:</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="mes-actual" id="cajasPresetActual">Este mes</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="mes-anterior" id="cajasPresetAnterior">Mes anterior</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cajasPreset" data-range="ultimos-30" id="cajasPreset30">Últimos 30 días</button>
                        <button type="button" class="btn btn-link btn-sm" id="cajasFiltroLimpiar">Restablecer</button>
                    </div>
                </div>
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