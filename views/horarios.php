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

$empleados = $empleadoModel->obtenerActivos();
$horarios = $horarioModel->obtenerTodosConEmpleado();

$horarioEditar = null;

if (isset($_GET["editar"]) && is_numeric($_GET["editar"])) {
    $horarioEditar = $horarioModel->obtenerPorId((int)$_GET["editar"]);
}

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

$ordenDias = [
    "lunes" => 1,
    "martes" => 2,
    "miercoles" => 3,
    "miércoles" => 3,
    "jueves" => 4,
    "viernes" => 5,
    "sabado" => 6,
    "sábado" => 6,
    "domingo" => 7
];

$horariosAgrupados = [];

foreach ($horarios as $horario) {
    $nombreEmpleado = $horario["empleado_nombre"];
    $dia = strtolower(trim($horario["dia_semana"]));

    if (!isset($horariosAgrupados[$nombreEmpleado])) {
        $horariosAgrupados[$nombreEmpleado] = [];
    }

    if (!isset($horariosAgrupados[$nombreEmpleado][$dia])) {
        $horariosAgrupados[$nombreEmpleado][$dia] = [
            "bloques" => [],
            "activo" => 0,
            "registros" => []
        ];
    }

    $horariosAgrupados[$nombreEmpleado][$dia]["bloques"][] =
        substr($horario["hora_inicio"], 0, 5) . " - " . substr($horario["hora_fin"], 0, 5);

    if (!empty($horario["activo"])) {
        $horariosAgrupados[$nombreEmpleado][$dia]["activo"] = 1;
    }

    $horariosAgrupados[$nombreEmpleado][$dia]["registros"][] = $horario;
}

foreach ($horariosAgrupados as $empleado => $dias) {
    uksort($dias, function ($a, $b) use ($ordenDias) {
        return ($ordenDias[$a] ?? 99) <=> ($ordenDias[$b] ?? 99);
    });

    foreach ($dias as $dia => $info) {
        $horariosAgrupados[$empleado][$dia]["texto"] = implode(" / ", $info["bloques"]);
    }
}

function formatearDia($dia)
{
    $dia = strtolower(trim($dia));

    $nombres = [
        "lunes" => "Lunes",
        "martes" => "Martes",
        "miercoles" => "Miércoles",
        "miércoles" => "Miércoles",
        "jueves" => "Jueves",
        "viernes" => "Viernes",
        "sabado" => "Sábado",
        "sábado" => "Sábado",
        "domingo" => "Domingo"
    ];

    return $nombres[$dia] ?? ucfirst($dia);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de horarios - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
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

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column gap-4">

        <div class="card border-0 shadow-sm rounded-4 mx-auto" style="max-width: 1100px; width: 100%;">
            <div class="card-body p-4">
                <h2 class="mb-4">
                    <?php echo isset($horarioEditar) && $horarioEditar ? "Editar horario" : "Nuevo horario"; ?>
                </h2>

                <form action="../controllers/HorariosController.php" method="POST">
                    <?php if (isset($horarioEditar) && $horarioEditar): ?>
                        <input type="hidden" name="accion" value="actualizar">
                        <input type="hidden" name="id_horario" value="<?php echo $horarioEditar["id_horario"]; ?>">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Empleado</label>
                        <select name="id_empleado" class="form-select" required>
                            <option value="">Selecciona un empleado</option>
                            <?php foreach ($empleados as $empleado): ?>
                                <option
                                    value="<?php echo $empleado["id_empleado"]; ?>"
                                    <?php echo (isset($horarioEditar) && $horarioEditar && (int)$horarioEditar["id_empleado"] === (int)$empleado["id_empleado"]) ? "selected" : ""; ?>
                                >
                                    <?php echo htmlspecialchars($empleado["nombre"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Día de la semana</label>
                        <select name="dia_semana" class="form-select" required>
                            <?php
                            $dias = ["lunes", "martes", "miercoles", "jueves", "viernes", "sabado", "domingo"];
                            foreach ($dias as $dia):
                            ?>
                                <option
                                    value="<?php echo $dia; ?>"
                                    <?php echo (isset($horarioEditar) && $horarioEditar && strtolower($horarioEditar["dia_semana"]) === $dia) ? "selected" : ""; ?>
                                >
                                    <?php echo formatearDia($dia); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Hora inicio</label>
                            <input
                                type="time"
                                name="hora_inicio"
                                class="form-control"
                                required
                                value="<?php echo (isset($horarioEditar) && $horarioEditar) ? htmlspecialchars(substr($horarioEditar["hora_inicio"], 0, 5)) : ""; ?>"
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Hora fin</label>
                            <input
                                type="time"
                                name="hora_fin"
                                class="form-control"
                                required
                                value="<?php echo (isset($horarioEditar) && $horarioEditar) ? htmlspecialchars(substr($horarioEditar["hora_fin"], 0, 5)) : ""; ?>"
                            >
                        </div>
                    </div>

                    <div class="form-check mt-4 mb-4">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="activo"
                            id="activo"
                            value="1"
                            <?php
                            if (isset($horarioEditar) && $horarioEditar) {
                                echo !empty($horarioEditar["activo"]) ? "checked" : "";
                            } else {
                                echo "checked";
                            }
                            ?>
                        >
                        <label class="form-check-label" for="activo">
                            Horario activo
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark">
                            <?php echo (isset($horarioEditar) && $horarioEditar) ? "Actualizar" : "Guardar"; ?>
                        </button>

                        <?php if (isset($horarioEditar) && $horarioEditar): ?>
                            <a href="horarios.php" class="btn btn-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h2 class="mb-4">Listado de horarios</h2>

                <?php if (empty($horariosAgrupados)): ?>
                    <div class="alert alert-info mb-0">
                        No hay horarios registrados.
                    </div>
                <?php else: ?>
                    <div class="accordion" id="accordionHorarios">
                        <?php $index = 0; ?>
                        <?php foreach ($horariosAgrupados as $nombreEmpleado => $diasEmpleado): ?>
                            <div class="accordion-item border rounded-4 mb-3 overflow-hidden">
                                <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                                    <button
                                        class="accordion-button <?php echo $index !== 0 ? "collapsed" : ""; ?>"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#collapse<?php echo $index; ?>"
                                        aria-expanded="<?php echo $index === 0 ? "true" : "false"; ?>"
                                        aria-controls="collapse<?php echo $index; ?>"
                                    >
                                        <strong><?php echo htmlspecialchars($nombreEmpleado); ?></strong>
                                    </button>
                                </h2>

                                <div
                                    id="collapse<?php echo $index; ?>"
                                    class="accordion-collapse collapse <?php echo $index === 0 ? "show" : ""; ?>"
                                    aria-labelledby="heading<?php echo $index; ?>"
                                    data-bs-parent="#accordionHorarios"
                                >
                                    <div class="accordion-body">
                                        <div class="table-responsive">
                                            <table class="table align-middle mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Día</th>
                                                        <th>Horario</th>
                                                        <th>Estado</th>
                                                        <th class="text-end">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($diasEmpleado as $dia => $infoDia): ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?php echo formatearDia($dia); ?></strong>
                                                            </td>

                                                            <td>
                                                                <div class="d-flex flex-column gap-2">
                                                                    <?php foreach ($infoDia["registros"] as $horario): ?>
                                                                        <div>
                                                                            <?php
                                                                            $horaInicio = substr($horario["hora_inicio"], 0, 5);

                                                                            if ($horaInicio < "15:00") {
                                                                                $etiqueta = "Mañana";
                                                                            } else {
                                                                                $etiqueta = "Tarde";
                                                                            }
                                                                            ?>
                                                                            <strong><?php echo $etiqueta; ?>:</strong>
                                                                            <?php echo htmlspecialchars(substr($horario["hora_inicio"], 0, 5)); ?>
                                                                            -
                                                                            <?php echo htmlspecialchars(substr($horario["hora_fin"], 0, 5)); ?>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </td>

                                                            <td>
                                                                <div class="d-flex flex-column gap-2">
                                                                    <?php foreach ($infoDia["registros"] as $horario): ?>
                                                                        <div>
                                                                            <?php if (!empty($horario["activo"])): ?>
                                                                                <span class="badge bg-success">Activo</span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-secondary">Inactivo</span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </td>

                                                            <td class="text-end">
                                                                <div class="d-flex flex-column gap-2 align-items-end">
                                                                    <?php foreach ($infoDia["registros"] as $horario): ?>
                                                                        <div class="d-flex gap-2 flex-wrap justify-content-end">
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
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php $index++; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>