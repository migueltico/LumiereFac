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
                <div class="row caja-card-grid">
                    <?php
                    $estadosCaja = array('Pendiente', 'Abierta', 'Cerrada');
                    $clasesCaja = array('pendiente', 'abierta', 'cerrada');
                    $esAdminCajas = strpos(strtoupper((string) ($_SESSION['rolname'] ?? '')), 'ADMIN') !== false;
                    ?>
                    <?php foreach ($cajas as $caja) :  ?>
                        <?php if ($caja['estado'] != 4) :  ?>
                            <?php
                            $nombreVendedor = trim((string) $caja['nombre_vendedor']);
                            $partesNombre = preg_split('/\s+/', $nombreVendedor) ?: array($nombreVendedor);
                            $iniciales = mb_strtoupper(mb_substr($partesNombre[0] ?? '', 0, 1) . mb_substr($partesNombre[1] ?? '', 0, 1));
                            $esPropia = (int) $caja['idvendedor'] === (int) $_SESSION['id'];
                            $puedeCancelarCaja = $esPropia
                                || (int) $caja['idusuario_openbox'] === (int) $_SESSION['id']
                                || $esAdminCajas;
                            $fechaCaja = !empty($caja['fecha_apertura'])
                                ? date('d/m/Y', strtotime($caja['fecha_apertura']))
                                : (!empty($caja['fecha_init']) ? date('d/m/Y', strtotime($caja['fecha_init'])) : '');
                            ?>
                            <div class="col-lg-3 col-md-6 col-sm-12">
                                <div class="caja-card caja-card--<?= $clasesCaja[(int) $caja['estado']] ?? 'abierta' ?> <?= $esPropia ? 'caja-card--propia' : '' ?>">
                                    <div class="caja-card-top">
                                        <span class="caja-estado">
                                            <span class="caja-estado-dot"></span>
                                            <?= $estadosCaja[(int) $caja['estado']] ?? 'Caja' ?>
                                        </span>
                                        <span class="caja-id">#<?= (int) $caja['idcaja'] ?></span>
                                    </div>
                                    <div class="caja-card-persona">
                                        <div class="caja-avatar"><?= htmlspecialchars($iniciales !== '' ? $iniciales : 'C', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div>
                                            <div class="caja-persona-nombre"><?= htmlspecialchars($nombreVendedor, ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="caja-persona-fecha"><?= htmlspecialchars($fechaCaja, ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                    </div>
                                    <div class="caja-card-base">
                                        <span>Base inicial</span>
                                        <strong>₡<?= number_format((float) $caja['caja_base'], 2, '.', ',') ?></strong>
                                    </div>
                                    <div class="caja-card-footer <?= $caja['estado'] == 0 ? 'caja-acciones' : '' ?>">
                                        <?php if ($caja['estado'] == 0) :  ?>
                                            <?php if ($caja['idvendedor'] == $_SESSION['id']) :  ?>
                                                <button class="btn btn-sm caja-btn-accion btnAbrirCajaEstado" data-caja="<?= (int) $caja['idcaja'] ?>">Abrir caja <i class="bi bi-arrow-right"></i></button>
                                            <?php endif;  ?>
                                            <?php if ($puedeCancelarCaja) :  ?>
                                                <button class="btn btn-sm caja-btn-accion caja-btn-cancelar btnCancelarCajaPendiente" data-caja="<?= (int) $caja['idcaja'] ?>">Cancelar <i class="bi bi-x-lg"></i></button>
                                            <?php endif;  ?>
                                        <?php elseif ($caja['estado'] == 1  && ($caja['idvendedor'] == $_SESSION['id'] || array_key_exists("caja_cerrar_caja", $_SESSION['permisos']))) :  ?>
                                            <button class="btn btn-sm caja-btn-accion btnCerrarCajaEstado" data-toggle="modal" data-target="#cajas_cerrarCaja" data-monto="<?= htmlspecialchars((string) $caja['caja_base'], ENT_QUOTES, 'UTF-8') ?>" data-caja="<?= (int) $caja['idcaja'] ?>">Cerrar caja <i class="bi bi-box-arrow-right"></i></button>
                                        <?php elseif ($caja['estado'] == 2  && $caja['idvendedor'] == $_SESSION['id']) :  ?>
                                            <button class="btn btn-sm caja-btn-accion btnVerCajaEstado" data-caja="<?= (int) $caja['idcaja'] ?>">Ver estado <i class="bi bi-eye"></i></button>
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
        .caja-card-grid {
            margin-bottom: -.75rem;
        }
        .caja-card {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: .7rem;
            min-height: 188px;
            height: calc(100% - .9rem);
            margin-bottom: .9rem;
            padding: 1rem;
            overflow: hidden;
            background: #fff;
            border: 1px solid #e2eaf2;
            border-radius: .8rem;
            box-shadow: 0 6px 18px rgba(24, 48, 72, .07);
            transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        }
        .caja-card::before {
            content: "";
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: #2b9fe3;
        }
        .caja-card:hover {
            transform: translateY(-2px);
            border-color: #c9dceb;
            box-shadow: 0 11px 26px rgba(24, 48, 72, .12);
        }
        .caja-card--propia {
            border-color: #b9dcf3;
            box-shadow: 0 8px 22px rgba(23, 111, 169, .14);
        }
        .caja-card--pendiente::before {
            background: #e0a12d;
        }
        .caja-card--cerrada::before {
            background: #8195a7;
        }
        .caja-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
        }
        .caja-estado {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .2rem .55rem;
            border-radius: 2rem;
            background: #eaf6fd;
            color: #0f6e9e;
            border: 1px solid #cfe9f8;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .caja-estado-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #19a3d8;
        }
        .caja-card--pendiente .caja-estado {
            background: #fff7e8;
            color: #97620a;
            border-color: #f5dfb6;
        }
        .caja-card--pendiente .caja-estado-dot {
            background: #db9b1c;
        }
        .caja-card--cerrada .caja-estado {
            background: #f2f5f8;
            color: #5c7083;
            border-color: #dfe7ee;
        }
        .caja-card--cerrada .caja-estado-dot {
            background: #8195a7;
        }
        .caja-id {
            color: #8a9aab;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .04em;
        }
        .caja-card-persona {
            display: flex;
            align-items: center;
            gap: .65rem;
        }
        .caja-avatar {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e8f4fc;
            color: #126b9d;
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .02em;
        }
        .caja-persona-nombre {
            color: #263f54;
            font-size: .9rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .caja-persona-fecha {
            color: #8a9aab;
            font-size: .72rem;
            margin-top: .15rem;
        }
        .caja-card-base {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: .5rem;
            padding: .55rem .65rem;
            border-radius: .5rem;
            background: #f7fafc;
            border: 1px solid #edf2f7;
        }
        .caja-card-base span {
            color: #728497;
            font-size: .71rem;
            font-weight: 600;
        }
        .caja-card-base strong {
            color: #1d3d55;
            font-size: .9rem;
            font-weight: 800;
        }
        .caja-card-footer {
            margin-top: auto;
        }
        .caja-acciones {
            display: flex;
            gap: .4rem;
        }
        .caja-acciones .caja-btn-accion {
            flex: 1 1 0;
            min-width: 0;
        }
        .caja-btn-cancelar {
            background: #fff;
            border-color: #efcaca;
            color: #a94a4a;
        }
        .caja-btn-cancelar:hover {
            background: #fbf1f1;
            border-color: #dfa9a9;
            color: #923838;
        }
        .caja-btn-accion {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            height: 34px;
            border: 1px solid #d4e3ef;
            border-radius: .45rem;
            background: #f8fbfd;
            color: #28617f;
            font-size: .78rem;
            font-weight: 700;
            transition: all .15s ease;
        }
        .caja-btn-accion:hover {
            border-color: #8fc7e8;
            background: #eaf7ff;
            color: #0b6595;
        }
        .caja-card--pendiente .caja-btn-accion {
            background: #fff9ef;
            border-color: #f1ddb9;
            color: #8a5d0b;
        }
        .cajas-corte {
            background: #123b56;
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
        .cajas-filtros-secundarios {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            align-items: flex-end;
            margin-top: .75rem;
            padding-top: .75rem;
            border-top: 1px solid #e7edf3;
        }
        .cajas-filtros-secundarios .cajas-buscador {
            flex: 1 1 230px;
        }
        .cajas-filtros-secundarios .cajas-filtro-resumen {
            margin-left: auto;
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
            /* Se abre hacia la derecha del control para no meterse bajo el sidebar. */
            z-index: 10000;
            top: calc(100% + 6px);
            left: 0;
            right: auto;
            width: 320px;
            max-width: calc(100vw - 250px);
            background: #fff;
            border: 1px solid #d5dee7;
            border-radius: .55rem;
            box-shadow: 0 14px 34px rgba(18, 43, 68, .22);
            padding: .65rem;
        }
        .cajas-usuario-panel.abre-arriba {
            top: auto;
            bottom: calc(100% + 6px);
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
        .cajas-filtro-panel {
            padding: 1rem;
            background: #f8fbfd;
            border-color: #e1eaf2;
            border-radius: .65rem;
        }
        .cajas-filtros-secundarios {
            gap: .8rem;
        }
        .cajas-filtros-secundarios .cajas-usuario-filtro > label {
            display: block;
            margin-bottom: .28rem;
            color: #718395;
            font-size: .67rem;
            font-weight: 700;
            letter-spacing: .065em;
            text-transform: uppercase;
        }
        .cajas-usuario-toggle {
            height: 38px;
            padding: .4rem .7rem;
            border-color: #d6e2ec;
            border-radius: .45rem;
            color: #2f485e;
            box-shadow: inset 0 1px 2px rgba(26, 54, 79, .035);
            background: #fff;
        }
        .cajas-usuario-toggle:hover {
            border-color: #2b93d8;
            background: #f8fcff;
        }
        .cajas-usuario-panel {
            background: #fff;
            border-color: #d6e2ec;
        }
        .cajas-usuario-panel input[type="search"] {
            height: 36px;
            border-color: #d6e2ec;
            border-radius: .4rem;
            font-size: .82rem;
        }
        .cajas-usuario-opcion {
            padding: .48rem .6rem;
            margin-bottom: .1rem;
            font-size: .82rem;
        }
        .cajas-buscador input {
            height: 38px;
            border-color: #d6e2ec;
            border-radius: .45rem;
            color: #2f485e;
            font-size: .84rem;
            box-shadow: inset 0 1px 2px rgba(26, 54, 79, .035);
            padding-left: 2.25rem;
        }
        .cajas-buscador input:focus {
            border-color: #2b93d8;
            box-shadow: 0 0 0 3px rgba(43, 147, 216, .14);
        }
        .cajas-buscador i {
            left: .8rem;
            font-size: .86rem;
        }
        .cajas-por-pagina {
            font-size: .67rem;
            font-weight: 700;
            letter-spacing: .065em;
            text-transform: uppercase;
            color: #718395;
        }
        .cajas-por-pagina select {
            height: 38px;
            min-width: 130px;
            margin-top: .28rem;
            border-color: #d6e2ec;
            border-radius: .45rem;
            color: #2f485e;
            font-size: .84rem;
        }
        .cajas-filtro-resumen {
            margin-top: .28rem;
            padding: .42rem .7rem;
            border: 1px solid #d9ebf7;
            border-radius: 2rem;
            background: #eff8fe;
            color: #42637d;
            font-size: .74rem;
            font-weight: 600;
        }
        @media (max-width: 767.98px) {
            .cajas-filtro-resumen {
                margin-left: 0;
                width: 100%;
                padding-bottom: .42rem;
            }
            .cajas-corte-titulo {
                font-size: 1.25rem;
            }
            .cajas-usuario-panel {
                max-width: calc(100vw - 40px);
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
                        <strong id="cajasCorteResultado"><?= (int) ($paginacion['total'] ?? count($cajaslast)) ?></strong> caja(s) cerrada(s)
                    </div>
                </div>

                <div class="cajas-filtro-panel">
                    <div id="cajasFiltroFecha"
                         data-start="<?= htmlspecialchars($cajasRangoInicio ?? (new DateTime('now', new DateTimeZone('America/Costa_Rica')))->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                         data-end="<?= htmlspecialchars($cajasRangoFin ?? (new DateTime('now', new DateTimeZone('America/Costa_Rica')))->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"></div>

                    <div class="cajas-filtros-secundarios">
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
                        <label class="cajas-por-pagina">
                            <span>Mostrar</span>
                            <select class="form-control form-control-sm" id="cajasPorPagina">
                                <?php foreach (array(20, 50, 100) as $n) : ?>
                                    <option value="<?= $n ?>" <?= (int) ($porPagina ?? 20) === $n ? 'selected' : '' ?>><?= $n ?> por página</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <span id="cajasFiltroResumen" class="cajas-filtro-resumen">
                            <?= (int) ($paginacion['total'] ?? count($cajaslast)) ?> caja(s) · <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoInicio ?? 'now'))) ?> al <?= htmlspecialchars(date('d/m/Y', strtotime($cajasRangoFin ?? 'now'))) ?>
                        </span>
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
<?php include_once(self::modal('modalDetalleCaja')) ?>





