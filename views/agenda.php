<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Agenda.php";
require_once "../models/Empleado.php";
require_once "../models/Servicio.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para ver la agenda");
    exit;
}

function formatearFechaLarga($fecha) {
    $dias = [
        1 => "Lunes",
        2 => "Martes",
        3 => "Miércoles",
        4 => "Jueves",
        5 => "Viernes",
        6 => "Sábado",
        7 => "Domingo"
    ];

    $meses = [
        1 => "enero",
        2 => "febrero",
        3 => "marzo",
        4 => "abril",
        5 => "mayo",
        6 => "junio",
        7 => "julio",
        8 => "agosto",
        9 => "septiembre",
        10 => "octubre",
        11 => "noviembre",
        12 => "diciembre"
    ];

    $timestamp = strtotime($fecha);
    $dia = $dias[(int)date("N", $timestamp)];
    $numero = date("j", $timestamp);
    $mes = $meses[(int)date("n", $timestamp)];
    $anio = date("Y", $timestamp);

    return $dia . ", " . $numero . " de " . $mes . " de " . $anio;
}

$fecha = $_GET["fecha"] ?? date("Y-m-d");

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $fecha = date("Y-m-d");
}

$fechaAnterior = date("Y-m-d", strtotime($fecha . " -1 day"));
$fechaSiguiente = date("Y-m-d", strtotime($fecha . " +1 day"));
$ahoraTimestamp = time();

$agendaModel = new Agenda($conexion);
$empleadoModel = new Empleado($conexion);
$servicioModel = new Servicio($conexion);

$agendaDia = $agendaModel->obtenerAgendaPorDia($fecha);
$resumenDia = $agendaModel->obtenerResumenDia($fecha);
$empleados = $empleadoModel->obtenerActivos();
$servicios = $servicioModel->obtenerTodos();

$totalCitasDia = count($resumenDia);

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda diaria - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">

    <style>
        body {
            background-color: #f5f6f8;
            overflow-x: hidden;
        }

        .agenda-page {
            padding-top: 2rem;
            padding-bottom: 2.5rem;
        }

        .agenda-title {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 700;
            margin-bottom: .5rem;
        }

        .agenda-subtitle {
            color: #6c757d;
            margin-bottom: 0;
            font-size: clamp(.95rem, 2vw, 1.05rem);
        }

        .agenda-card {
            border: 0;
            border-radius: 1.5rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        }

        .agenda-card .card-body {
            padding: 1.5rem;
        }

        .navbar-brand img {
            height: 50px;
            width: auto;
            display: block;
        }

        .navbar-actions {
            align-items: center;
        }

        .agenda-header-wrap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .agenda-date-controls {
            display: flex;
            gap: .75rem;
            align-items: center;
            flex-wrap: nowrap;
        }

        .selector-fecha {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 520px;
            min-width: 520px;
            height: 54px;
            padding: 0 20px;
            border: 1px solid #ced4da;
            border-radius: 12px;
            background: #fff;
            overflow: hidden;
            cursor: pointer;
        }

        .selector-fecha-texto {
            font-size: 1.1rem;
            font-weight: 500;
            color: #212529;
            pointer-events: none;
            text-align: center;
            width: 100%;
            z-index: 1;
        }

        .selector-fecha-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0.01;
            cursor: pointer;
            z-index: 2;
            border: none;
            background: transparent;
        }

        .btn-dia-nav {
            width: 58px;
            height: 54px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .sugerencias-box {
            position: relative;
        }

        .sugerencias-lista {
            position: absolute;
            width: 100%;
            z-index: 2000;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.08);
            margin-top: 0.25rem;
            max-height: 220px;
            overflow-y: auto;
            display: none;
        }

        .sugerencia-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
        }

        .sugerencia-item:last-child {
            border-bottom: none;
        }

        .sugerencia-item:hover {
            background: #f8f9fa;
        }

        .resumen-card h3 {
            margin-bottom: 0;
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            font-weight: 700;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .acciones-cita {
            display: flex;
            gap: .5rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .huecos-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .modal-content {
            border-radius: 1.25rem;
            border: 0;
        }

        .fila-cita-pasada {
            background-color: #f1f3f5;
        }

        .fila-cita-pasada td {
            color: #6c757d;
        }

        .badge-finalizada {
            background-color: #6c757d;
            color: #fff;
        }

        @media (max-width: 991.98px) {
            .navbar-brand img {
                height: 44px;
            }

            .navbar-collapse {
                margin-top: 1rem;
            }

            .navbar-actions {
                width: 100%;
                display: flex;
                flex-direction: column;
                gap: .75rem;
            }

            .navbar-actions .btn {
                width: 100%;
            }

            .selector-fecha {
                width: 420px;
                min-width: 420px;
            }
        }

        @media (max-width: 767.98px) {
            .agenda-page {
                padding-top: 1.5rem;
            }

            .agenda-card .card-body {
                padding: 1.25rem;
            }

            .agenda-header-wrap {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }

            .agenda-date-controls {
                flex-direction: column;
                align-items: stretch;
                width: 100%;
            }

            .selector-fecha {
                width: 100%;
                min-width: 100%;
                height: 48px;
                padding: 0 14px;
            }

            .selector-fecha-texto {
                font-size: 1rem;
            }

            .btn-dia-nav {
                width: 100%;
                height: 48px;
                font-size: 1rem;
            }

            .acciones-cita {
                justify-content: flex-start;
            }

            .huecos-wrap .btn {
                flex: 1 1 calc(50% - .5rem);
            }

            .modal-dialog {
                margin: .75rem;
            }

            .modal-footer {
                flex-direction: column;
            }

            .modal-footer .btn,
            .modal-footer a {
                width: 100%;
            }
        }

        @media (max-width: 575.98px) {
            .huecos-wrap .btn {
                flex: 1 1 100%;
            }

            .table-responsive {
                border-radius: 1rem;
            }
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php" style="padding: 0; margin: 0;">
          <img src="../assets/img/logo.png" alt="Logo Peluquería App">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAgenda" aria-controls="navbarAgenda" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarAgenda">
            <div class="ms-auto d-flex gap-2 navbar-actions">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <button type="button" class="btn btn-light btn-sm" id="btnNuevaCitaGeneral">Nueva cita</button>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container agenda-page">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="agenda-card mb-4">
        <div class="card-body">
            <div class="agenda-header-wrap">
                <div>
                    <h1 class="agenda-title">Agenda diaria</h1>
                    <p class="agenda-subtitle">Visualiza citas y huecos disponibles por profesional</p>
                </div>

                <div class="agenda-date-controls">
                    <a href="?fecha=<?php echo $fechaAnterior; ?>" class="btn btn-outline-dark btn-dia-nav" aria-label="Día anterior">←</a>

                    <form method="GET" class="m-0">
                        <div class="selector-fecha" id="selectorFechaVisual">
                            <span class="selector-fecha-texto">
                                <?php echo htmlspecialchars(formatearFechaLarga($fecha)); ?>
                            </span>

                            <input
                                type="date"
                                name="fecha"
                                id="fechaAgendaVisible"
                                class="selector-fecha-input"
                                value="<?php echo htmlspecialchars($fecha); ?>"
                                onchange="this.form.submit();"
                                aria-label="Seleccionar fecha"
                            >
                        </div>
                    </form>

                    <a href="?fecha=<?php echo $fechaSiguiente; ?>" class="btn btn-outline-dark btn-dia-nav" aria-label="Día siguiente">→</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card agenda-card resumen-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Total citas del día</small>
                    <h3><?php echo $totalCitasDia; ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-5">
        <?php foreach ($agendaDia as $index => $empleado): ?>
            <?php $collapseId = "agendaEmpleado" . $empleado["id_empleado"]; ?>

            <div class="card agenda-card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div>
                            <h4 class="mb-2"><?php echo htmlspecialchars($empleado["empleado_nombre"]); ?></h4>
                            <p class="text-muted mb-2">
                                <strong>Horario:</strong> <?php echo htmlspecialchars($empleado["horario_texto"]); ?>
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge text-bg-light"><?php echo $empleado["total_citas"]; ?> cita(s)</span>
                                <span class="badge text-bg-light">Disponibilidad: <?php echo (int)$empleado["disponibilidad_porcentaje"]; ?>%</span>
                            </div>
                        </div>

                        <button
                            class="btn btn-outline-dark btn-sm"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#<?php echo $collapseId; ?>"
                            aria-expanded="<?php echo $index === 0 ? "true" : "false"; ?>"
                            aria-controls="<?php echo $collapseId; ?>"
                        >
                            Ver agenda
                        </button>
                    </div>

                    <div class="collapse <?php echo $index === 0 ? "show" : ""; ?> mt-4" id="<?php echo $collapseId; ?>">
                        <div class="row g-4">
                            <div class="col-12 col-lg-7">
                                <h5 class="mb-3">Citas del día</h5>

                                <?php if (empty($empleado["citas"])): ?>
                                    <div class="alert alert-info mb-0">No tiene citas registradas para este día.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Hora</th>
                                                    <th>Cliente</th>
                                                    <th>Servicio</th>
                                                    <th>Estado</th>
                                                    <th class="text-end">Acción</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($empleado["citas"] as $cita): ?>
                                                    <?php
                                                        $horaCita = substr($cita["hora"], 0, 5);
                                                        $timestampCita = strtotime($cita["fecha"] . " " . $horaCita);
                                                        $esPasada = $timestampCita < $ahoraTimestamp;
                                                    ?>
                                                    <tr class="<?php echo $esPasada ? 'fila-cita-pasada' : ''; ?>">
                                                        <td><?php echo htmlspecialchars($horaCita); ?></td>
                                                        <td><?php echo htmlspecialchars($cita["cliente_nombre"]); ?></td>
                                                        <td><?php echo htmlspecialchars($cita["servicio_nombre"]); ?></td>
                                                        <td>
                                                            <?php if ($esPasada): ?>
                                                                <span class="badge badge-finalizada">Finalizada</span>
                                                            <?php elseif ($cita["estado"] === "pendiente"): ?>
                                                                <span class="badge bg-warning text-dark">Pendiente</span>
                                                            <?php elseif ($cita["estado"] === "confirmada"): ?>
                                                                <span class="badge bg-success">Confirmada</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Cancelada</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-end">
                                                            <div class="acciones-cita">
                                                                <?php if (!$esPasada): ?>
                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-primary btn-editar-cita"
                                                                        data-id-cita="<?php echo $cita["id_cita"]; ?>"
                                                                        data-id-cliente="<?php echo $cita["id_cliente"]; ?>"
                                                                        data-nombre-cliente="<?php echo htmlspecialchars($cita["cliente_nombre"], ENT_QUOTES); ?>"
                                                                        data-telefono-cliente="<?php echo htmlspecialchars($cita["cliente_telefono"] ?? "", ENT_QUOTES); ?>"
                                                                        data-email-cliente="<?php echo htmlspecialchars($cita["cliente_email"] ?? "", ENT_QUOTES); ?>"
                                                                        data-id-empleado="<?php echo $cita["id_empleado"]; ?>"
                                                                        data-id-servicio="<?php echo $cita["id_servicio"]; ?>"
                                                                        data-fecha="<?php echo htmlspecialchars($cita["fecha"]); ?>"
                                                                        data-hora="<?php echo htmlspecialchars($horaCita); ?>"
                                                                        data-estado="<?php echo htmlspecialchars($cita["estado"]); ?>"
                                                                    >
                                                                        Editar
                                                                    </button>

                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-danger btn-eliminar-cita"
                                                                        data-id-cita="<?php echo $cita["id_cita"]; ?>"
                                                                        data-fecha="<?php echo htmlspecialchars($fecha); ?>"
                                                                        data-cliente="<?php echo htmlspecialchars($cita["cliente_nombre"], ENT_QUOTES); ?>"
                                                                        data-hora="<?php echo htmlspecialchars($horaCita); ?>"
                                                                    >
                                                                        Eliminar
                                                                    </button>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary">No editable</span>
                                                                    <span class="badge bg-secondary">No eliminable</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-12 col-lg-5">
                                <h5 class="mb-3">Huecos disponibles</h5>

                                <?php if (empty($empleado["huecos_disponibles"])): ?>
                                    <div class="alert alert-secondary mb-0">No hay huecos libres disponibles.</div>
                                <?php else: ?>
                                    <div class="huecos-wrap">
                                        <?php foreach ($empleado["huecos_disponibles"] as $hueco): ?>
                                            <?php
                                                $timestampHueco = strtotime($fecha . " " . $hueco);
                                                $huecoPasado = $timestampHueco < $ahoraTimestamp;
                                            ?>
                                            <?php if ($huecoPasado): ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    disabled
                                                >
                                                    <?php echo htmlspecialchars($hueco); ?>
                                                </button>
                                            <?php else: ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-success btn-sm btn-crear-cita"
                                                    data-id-empleado="<?php echo $empleado["id_empleado"]; ?>"
                                                    data-fecha="<?php echo htmlspecialchars($fecha); ?>"
                                                    data-hora="<?php echo htmlspecialchars($hueco); ?>"
                                                >
                                                    <?php echo htmlspecialchars($hueco); ?>
                                                </button>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card agenda-card">
        <div class="card-body">
            <h3 class="mb-4">Resumen del día</h3>

            <?php if (empty($resumenDia)): ?>
                <div class="alert alert-info mb-0">No hay citas registradas para este día.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                <th>Cliente</th>
                                <th>Profesional</th>
                                <th>Servicio</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumenDia as $fila): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($fila["hora"], 0, 5)); ?></td>
                                    <td><?php echo htmlspecialchars($fila["cliente_nombre"]); ?></td>
                                    <td><?php echo htmlspecialchars($fila["empleado_nombre"]); ?></td>
                                    <td><?php echo htmlspecialchars($fila["servicio_nombre"]); ?></td>
                                    <td>
                                        <?php if ($fila["estado"] === "pendiente"): ?>
                                            <span class="badge bg-warning text-dark">Pendiente</span>
                                        <?php elseif ($fila["estado"] === "confirmada"): ?>
                                            <span class="badge bg-success">Confirmada</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Cancelada</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Crear / Editar -->
<div class="modal fade" id="modalCitaAgenda" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <form action="../controllers/CitasController.php" method="POST" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalCita">Nueva cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="accion" id="modal_accion" value="crear">
                    <input type="hidden" name="id_cita" id="modal_id_cita" value="">
                    <input type="hidden" name="origin" value="agenda">
                    <input type="hidden" name="fecha_retorno" value="<?php echo htmlspecialchars($fecha); ?>">
                    <input type="hidden" name="id_cliente_existente" id="modal_id_cliente_existente" value="">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Nombre y apellidos</label>
                            <div class="sugerencias-box">
                                <input type="text" name="nombre_cliente" id="modal_nombre_cliente" class="form-control" required>
                                <div id="modal_sugerencias_clientes" class="sugerencias-lista"></div>
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono_cliente" id="modal_telefono_cliente" class="form-control">
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" name="email_cliente" id="modal_email_cliente" class="form-control">
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Empleado</label>
                            <select name="id_empleado" id="modal_id_empleado" class="form-select" required>
                                <option value="">Selecciona un empleado</option>
                                <?php foreach ($empleados as $empleado): ?>
                                    <option value="<?php echo $empleado["id_empleado"]; ?>">
                                        <?php echo htmlspecialchars($empleado["nombre"]); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Servicio</label>
                            <select name="id_servicio" id="modal_id_servicio" class="form-select" required>
                                <option value="">Selecciona un servicio</option>
                                <?php foreach ($servicios as $servicio): ?>
                                    <option value="<?php echo $servicio["id_servicio"]; ?>">
                                        <?php echo htmlspecialchars($servicio["nombre"]); ?> - <?php echo number_format((float)$servicio["precio"], 2, ",", "."); ?> €
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-2">
                            <label class="form-label">Fecha</label>
                            <input type="date" name="fecha" id="modal_fecha" class="form-control" required>
                        </div>

                        <div class="col-12 col-md-2">
                            <label class="form-label">Hora</label>
                            <input type="time" name="hora" id="modal_hora" class="form-control" step="900" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Estado</label>
                            <select name="estado" id="modal_estado" class="form-select" required>
                                <option value="pendiente">Pendiente</option>
                                <option value="confirmada">Confirmada</option>
                                <option value="cancelada">Cancelada</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex flex-column flex-sm-row gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar cita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar -->
<div class="modal fade" id="modalEliminarCita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header">
                <h5 class="modal-title">Eliminar cita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <p class="mb-2">¿Seguro que deseas eliminar esta cita?</p>
                <div class="bg-light rounded-3 p-3">
                    <p class="mb-1"><strong>Cliente:</strong> <span id="eliminar_cliente"></span></p>
                    <p class="mb-0"><strong>Hora:</strong> <span id="eliminar_hora"></span></p>
                </div>
            </div>

            <div class="modal-footer d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <a href="#" id="btnConfirmarEliminarCita" class="btn btn-danger">Sí, eliminar</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const selectorFecha = document.getElementById("selectorFechaVisual");
    const inputFecha = document.getElementById("fechaAgendaVisible");

    if (selectorFecha && inputFecha) {
        selectorFecha.addEventListener("click", function () {
            if (typeof inputFecha.showPicker === "function") {
                inputFecha.showPicker();
            } else {
                inputFecha.focus();
                inputFecha.click();
            }
        });
    }

    const modalElement = document.getElementById("modalCitaAgenda");
    const modal = new bootstrap.Modal(modalElement);

    const tituloModal = document.getElementById("tituloModalCita");
    const accionInput = document.getElementById("modal_accion");
    const idCitaInput = document.getElementById("modal_id_cita");
    const idClienteExistenteInput = document.getElementById("modal_id_cliente_existente");
    const nombreInput = document.getElementById("modal_nombre_cliente");
    const telefonoInput = document.getElementById("modal_telefono_cliente");
    const emailInput = document.getElementById("modal_email_cliente");
    const empleadoInput = document.getElementById("modal_id_empleado");
    const servicioInput = document.getElementById("modal_id_servicio");
    const fechaInput = document.getElementById("modal_fecha");
    const horaInput = document.getElementById("modal_hora");
    const estadoInput = document.getElementById("modal_estado");
    const sugerenciasBox = document.getElementById("modal_sugerencias_clientes");
    const btnNuevaCitaGeneral = document.getElementById("btnNuevaCitaGeneral");
    const modalEliminarElement = document.getElementById("modalEliminarCita");
    const modalEliminar = new bootstrap.Modal(modalEliminarElement);

    const eliminarCliente = document.getElementById("eliminar_cliente");
    const eliminarHora = document.getElementById("eliminar_hora");
    const btnConfirmarEliminar = document.getElementById("btnConfirmarEliminarCita");

    document.querySelectorAll(".btn-eliminar-cita").forEach(btn => {
        btn.addEventListener("click", function () {
            const idCita = this.dataset.idCita;
            const fecha = this.dataset.fecha;
            const cliente = this.dataset.cliente;
            const hora = this.dataset.hora;

            eliminarCliente.textContent = cliente || "-";
            eliminarHora.textContent = hora || "-";

            btnConfirmarEliminar.href = `../controllers/CitasController.php?accion=eliminar&id=${encodeURIComponent(idCita)}&origin=agenda&fecha=${encodeURIComponent(fecha)}`;

            modalEliminar.show();
        });
    });

    function limpiarFormularioModal() {
        accionInput.value = "crear";
        idCitaInput.value = "";
        idClienteExistenteInput.value = "";
        nombreInput.value = "";
        telefonoInput.value = "";
        emailInput.value = "";
        empleadoInput.value = "";
        servicioInput.value = "";
        fechaInput.value = "<?php echo htmlspecialchars($fecha); ?>";
        horaInput.value = "";
        estadoInput.value = "pendiente";
        sugerenciasBox.style.display = "none";
        sugerenciasBox.innerHTML = "";
    }

    function abrirModalCrear(idEmpleado = "", fecha = "", hora = "") {
        limpiarFormularioModal();
        tituloModal.textContent = "Nueva cita";
        empleadoInput.value = idEmpleado || "";
        fechaInput.value = fecha || "<?php echo htmlspecialchars($fecha); ?>";
        horaInput.value = hora || "";
        modal.show();
    }

    function abrirModalEditar(data) {
        limpiarFormularioModal();
        tituloModal.textContent = "Editar cita";
        accionInput.value = "actualizar";
        idCitaInput.value = data.idCita || "";
        idClienteExistenteInput.value = data.idCliente || "";
        nombreInput.value = data.nombreCliente || "";
        telefonoInput.value = data.telefonoCliente || "";
        emailInput.value = data.emailCliente || "";
        empleadoInput.value = data.idEmpleado || "";
        servicioInput.value = data.idServicio || "";
        fechaInput.value = data.fecha || "";
        horaInput.value = data.hora || "";
        estadoInput.value = data.estado || "pendiente";
        modal.show();
    }

    document.querySelectorAll(".btn-crear-cita").forEach(btn => {
        btn.addEventListener("click", function () {
            abrirModalCrear(
                this.dataset.idEmpleado,
                this.dataset.fecha,
                this.dataset.hora
            );
        });
    });

    document.querySelectorAll(".btn-editar-cita").forEach(btn => {
        btn.addEventListener("click", function () {
            abrirModalEditar({
                idCita: this.dataset.idCita,
                idCliente: this.dataset.idCliente,
                nombreCliente: this.dataset.nombreCliente,
                telefonoCliente: this.dataset.telefonoCliente,
                emailCliente: this.dataset.emailCliente,
                idEmpleado: this.dataset.idEmpleado,
                idServicio: this.dataset.idServicio,
                fecha: this.dataset.fecha,
                hora: this.dataset.hora,
                estado: this.dataset.estado
            });
        });
    });

    if (btnNuevaCitaGeneral) {
        btnNuevaCitaGeneral.addEventListener("click", function () {
            abrirModalCrear("", "<?php echo htmlspecialchars($fecha); ?>", "");
        });
    }

    function limpiarClienteSeleccionado() {
        idClienteExistenteInput.value = "";
    }

    function renderSugerencias(clientes) {
        if (!clientes.length) {
            sugerenciasBox.style.display = "none";
            sugerenciasBox.innerHTML = "";
            return;
        }

        sugerenciasBox.innerHTML = clientes.map(cliente => `
            <div class="sugerencia-item"
                 data-id="${cliente.id_cliente}"
                 data-nombre="${(cliente.nombre || '').replace(/"/g, '&quot;')}"
                 data-telefono="${(cliente.telefono || '').replace(/"/g, '&quot;')}"
                 data-email="${(cliente.email || '').replace(/"/g, '&quot;')}">
                <strong>${cliente.nombre || ''}</strong><br>
                <small class="text-muted">
                    ${cliente.telefono ? 'Tel: ' + cliente.telefono : 'Sin teléfono'}
                    ${cliente.email ? ' · ' + cliente.email : ''}
                </small>
            </div>
        `).join("");

        sugerenciasBox.style.display = "block";

        document.querySelectorAll(".sugerencia-item").forEach(item => {
            item.addEventListener("click", () => {
                idClienteExistenteInput.value = item.dataset.id;
                nombreInput.value = item.dataset.nombre;
                telefonoInput.value = item.dataset.telefono;
                emailInput.value = item.dataset.email;
                sugerenciasBox.style.display = "none";
            });
        });
    }

    nombreInput.addEventListener("input", async function () {
        const valor = nombreInput.value.trim();

        limpiarClienteSeleccionado();

        if (valor.length < 2) {
            sugerenciasBox.style.display = "none";
            sugerenciasBox.innerHTML = "";
            return;
        }

        try {
            const response = await fetch(`../controllers/BuscarClientesController.php?q=${encodeURIComponent(valor)}`);
            const clientes = await response.json();
            renderSugerencias(clientes);
        } catch (error) {
            sugerenciasBox.style.display = "none";
        }
    });

    document.addEventListener("click", function (e) {
        if (!sugerenciasBox.contains(e.target) && e.target !== nombreInput) {
            sugerenciasBox.style.display = "none";
        }
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>