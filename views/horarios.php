<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Horario.php";
require_once "../models/Empleado.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar horarios");
    exit;
}

$horarioModel = new Horario($conexion);
$empleadoModel = new Empleado($conexion);

$horarios = $horarioModel->obtenerTodosConEmpleado();
$empleados = $empleadoModel->obtenerTodos();

$horarioEditar = null;

if (isset($_GET["editar"]) && !empty($_GET["editar"])) {
    $horarioEditar = $horarioModel->obtenerPorId((int)$_GET["editar"]);
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";

/*
|--------------------------------------------------------------------------
| Agrupar horarios por empleado
|--------------------------------------------------------------------------
*/
$horariosAgrupados = [];

foreach ($horarios as $horario) {
    $idEmpleado = $horario["id_empleado"];

    if (!isset($horariosAgrupados[$idEmpleado])) {
        $horariosAgrupados[$idEmpleado] = [
            "empleado_nombre" => $horario["empleado_nombre"],
            "horarios" => []
        ];
    }

    $horariosAgrupados[$idEmpleado]["horarios"][] = $horario;
}

$diasOrden = ["lunes", "martes", "miercoles", "jueves", "viernes", "sabado", "domingo"];

function formatearHoraResumen($hora) {
    return substr($hora, 0, 5);
}

function agruparHorariosPorDia($horariosEmpleado, $diasOrden) {
    $resultado = [];

    foreach ($diasOrden as $dia) {
        $resultado[$dia] = [];
    }

    foreach ($horariosEmpleado as $horario) {
        $dia = $horario["dia_semana"];
        if (!isset($resultado[$dia])) {
            $resultado[$dia] = [];
        }

        $resultado[$dia][] = $horario;
    }

    foreach ($resultado as $dia => $franjas) {
        usort($franjas, function ($a, $b) {
            return strcmp($a["hora_inicio"], $b["hora_inicio"]);
        });
        $resultado[$dia] = $franjas;
    }

    return $resultado;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        .resumen-dia-row {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 1rem;
            padding: 0.9rem 0;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .resumen-dia-row:last-child {
            border-bottom: none;
        }

        .resumen-dia-label {
            font-weight: 600;
            font-size: 1.05rem;
        }

        .resumen-dia-horario {
            font-size: 1rem;
        }

        .resumen-dia-principal {
            font-weight: 600;
            color: #111;
        }

        .resumen-dia-pausa {
            margin-left: 1rem;
            color: #8b90a8;
        }

        .resumen-dia-vacio {
            color: #777;
        }

        .accordion-button:not(.collapsed) {
            background-color: #fff;
            color: #111;
            box-shadow: none;
        }

        .accordion-button:focus {
            box-shadow: none;
            border-color: rgba(0,0,0,.125);
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <h1 class="mb-4">Gestión de horarios</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4"><?php echo $horarioEditar ? "Editar horario" : "Nuevo horario"; ?></h3>

                    <form action="../controllers/HorariosController.php" method="POST">
                        <input type="hidden" name="accion" value="<?php echo $horarioEditar ? "actualizar" : "crear"; ?>">

                        <?php if ($horarioEditar): ?>
                            <input type="hidden" name="id_horario" value="<?php echo $horarioEditar["id_horario"]; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Empleado</label>
                            <select name="id_empleado" class="form-select" required>
                                <option value="">Selecciona un empleado</option>
                                <?php foreach ($empleados as $empleado): ?>
                                    <option value="<?php echo $empleado["id_empleado"]; ?>"
                                        <?php echo (($horarioEditar["id_empleado"] ?? "") == $empleado["id_empleado"]) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($empleado["nombre"]); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Día de la semana</label>
                            <select name="dia_semana" class="form-select" required>
                                <?php
                                foreach ($diasOrden as $dia):
                                ?>
                                    <option value="<?php echo $dia; ?>"
                                        <?php echo (($horarioEditar["dia_semana"] ?? "") === $dia) ? "selected" : ""; ?>>
                                        <?php echo ucfirst($dia); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hora inicio</label>
                                <input
                                    type="time"
                                    name="hora_inicio"
                                    class="form-control"
                                    required
                                    step="900"
                                    value="<?php echo isset($horarioEditar["hora_inicio"]) ? substr($horarioEditar["hora_inicio"], 0, 5) : ""; ?>"
                                >
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hora fin</label>
                                <input
                                    type="time"
                                    name="hora_fin"
                                    class="form-control"
                                    required
                                    step="900"
                                    value="<?php echo isset($horarioEditar["hora_fin"]) ? substr($horarioEditar["hora_fin"], 0, 5) : ""; ?>"
                                >
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="activo"
                                id="activo"
                                <?php echo (!isset($horarioEditar["activo"]) || $horarioEditar["activo"] == 1) ? "checked" : ""; ?>
                            >
                            <label class="form-check-label" for="activo">
                                Horario activo
                            </label>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark">
                                <?php echo $horarioEditar ? "Actualizar" : "Guardar"; ?>
                            </button>

                            <?php if ($horarioEditar): ?>
                                <a href="horarios.php" class="btn btn-secondary">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4">Listado de horarios</h3>

                    <?php if (empty($horariosAgrupados)): ?>
                        <div class="alert alert-info mb-0">No hay horarios registrados todavía.</div>
                    <?php else: ?>
                        <div class="accordion" id="accordionHorarios">
                            <?php
                            $primero = true;
                            foreach ($horariosAgrupados as $idEmpleado => $grupo):
                                $collapseId = "collapseEmpleado" . $idEmpleado;
                                $headingId = "headingEmpleado" . $idEmpleado;
                                $resumenPorDia = agruparHorariosPorDia($grupo["horarios"], $diasOrden);
                                $detalleId = "detalleEmpleado" . $idEmpleado;
                            ?>
                                <div class="accordion-item mb-3 border rounded-3 overflow-hidden">
                                    <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                        <button
                                            class="accordion-button <?php echo $primero ? "" : "collapsed"; ?>"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?php echo $collapseId; ?>"
                                            aria-expanded="<?php echo $primero ? "true" : "false"; ?>"
                                            aria-controls="<?php echo $collapseId; ?>"
                                        >
                                            <strong><?php echo htmlspecialchars($grupo["empleado_nombre"]); ?></strong>
                                        </button>
                                    </h2>

                                    <div
                                        id="<?php echo $collapseId; ?>"
                                        class="accordion-collapse collapse <?php echo $primero ? "show" : ""; ?>"
                                        aria-labelledby="<?php echo $headingId; ?>"
                                        data-bs-parent="#accordionHorarios"
                                    >
                                        <div class="accordion-body">
                                            <?php foreach ($diasOrden as $dia): ?>
                                                <?php $franjas = $resumenPorDia[$dia] ?? []; ?>

                                                <div class="resumen-dia-row">
                                                    <div class="resumen-dia-label">
                                                        <?php echo ucfirst($dia); ?>
                                                    </div>

                                                    <div class="resumen-dia-horario">
                                                        <?php if (empty($franjas)): ?>
                                                            <span class="resumen-dia-vacio">-</span>
                                                        <?php else: ?>
                                                            <?php
                                                            $primeraFranja = $franjas[0];
                                                            $ultimaFranja = $franjas[count($franjas) - 1];
                                                            ?>
                                                            <span class="resumen-dia-principal">
                                                                <?php echo formatearHoraResumen($primeraFranja["hora_inicio"]); ?>
                                                                -
                                                                <?php echo formatearHoraResumen($ultimaFranja["hora_fin"]); ?>
                                                            </span>

                                                            <?php if (count($franjas) > 1): ?>
                                                                <?php for ($i = 0; $i < count($franjas) - 1; $i++): ?>
                                                                    <?php
                                                                    $finActual = formatearHoraResumen($franjas[$i]["hora_fin"]);
                                                                    $inicioSiguiente = formatearHoraResumen($franjas[$i + 1]["hora_inicio"]);
                                                                    ?>
                                                                    <span class="resumen-dia-pausa">
                                                                        P <?php echo $finActual; ?> - <?php echo $inicioSiguiente; ?>
                                                                    </span>
                                                                <?php endfor; ?>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>

                                            <div class="mt-4">
                                                <button
                                                    class="btn btn-outline-secondary btn-sm"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#<?php echo $detalleId; ?>"
                                                    aria-expanded="false"
                                                    aria-controls="<?php echo $detalleId; ?>"
                                                >
                                                    Ver detalle y acciones
                                                </button>
                                            </div>

                                            <div class="collapse mt-3" id="<?php echo $detalleId; ?>">
                                                <div class="table-responsive">
                                                    <table class="table table-hover align-middle">
                                                        <thead>
                                                            <tr>
                                                                <th>Día</th>
                                                                <th>Inicio</th>
                                                                <th>Fin</th>
                                                                <th>Estado</th>
                                                                <th class="text-end">Acciones</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($grupo["horarios"] as $horario): ?>
                                                                <tr>
                                                                    <td><?php echo ucfirst(htmlspecialchars($horario["dia_semana"])); ?></td>
                                                                    <td><?php echo htmlspecialchars(substr($horario["hora_inicio"], 0, 5)); ?></td>
                                                                    <td><?php echo htmlspecialchars(substr($horario["hora_fin"], 0, 5)); ?></td>
                                                                    <td>
                                                                        <?php if ($horario["activo"]): ?>
                                                                            <span class="badge bg-success">Activo</span>
                                                                        <?php else: ?>
                                                                            <span class="badge bg-secondary">Inactivo</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <a
                                                                            href="horarios.php?editar=<?php echo $horario["id_horario"]; ?>"
                                                                            class="btn btn-sm btn-primary"
                                                                        >
                                                                            Editar
                                                                        </a>
                                                                        <a
                                                                            href="../controllers/HorariosController.php?accion=eliminar&id=<?php echo $horario["id_horario"]; ?>"
                                                                            class="btn btn-sm btn-danger"
                                                                            onclick="return confirm('¿Seguro que deseas eliminar este horario?');"
                                                                        >
                                                                            Eliminar
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            <?php
                                $primero = false;
                            endforeach;
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>