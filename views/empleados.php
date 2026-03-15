<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Empleado.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar empleados");
    exit;
}

$empleadoModel = new Empleado($conexion);
$empleados = $empleadoModel->obtenerTodos();

$empleadoEditar = null;

if (isset($_GET["editar"]) && !empty($_GET["editar"])) {
    $empleadoEditar = $empleadoModel->obtenerPorId((int)$_GET["editar"]);
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empleados - Peluquería App</title>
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
    <h1 class="mb-4">Gestión de empleados</h1>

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
                    <h3 class="mb-4">
                        <?php echo $empleadoEditar ? "Editar empleado" : "Nuevo empleado"; ?>
                    </h3>

                    <form action="../controllers/EmpleadosController.php" method="POST">
                        <input type="hidden" name="accion" value="<?php echo $empleadoEditar ? "actualizar" : "crear"; ?>">

                        <?php if ($empleadoEditar): ?>
                            <input type="hidden" name="id_empleado" value="<?php echo $empleadoEditar["id_empleado"]; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo htmlspecialchars($empleadoEditar["nombre"] ?? ""); ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Especialidad</label>
                            <input
                                type="text"
                                name="especialidad"
                                class="form-control"
                                value="<?php echo htmlspecialchars($empleadoEditar["especialidad"] ?? ""); ?>"
                                placeholder="Ej: corte, color, peinados"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input
                                type="text"
                                name="telefono"
                                class="form-control"
                                value="<?php echo htmlspecialchars($empleadoEditar["telefono"] ?? ""); ?>"
                            >
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="activo"
                                id="activo"
                                <?php echo (!isset($empleadoEditar["activo"]) || $empleadoEditar["activo"] == 1) ? "checked" : ""; ?>
                            >
                            <label class="form-check-label" for="activo">
                                Empleado activo
                            </label>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark">
                                <?php echo $empleadoEditar ? "Actualizar" : "Guardar"; ?>
                            </button>

                            <?php if ($empleadoEditar): ?>
                                <a href="empleados.php" class="btn btn-secondary">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4">Listado de empleados</h3>

                    <?php if (empty($empleados)): ?>
                        <div class="alert alert-info mb-0">
                            No hay empleados registrados todavía.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Especialidad</th>
                                        <th>Teléfono</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($empleados as $empleado): ?>
                                        <tr>
                                            <td><?php echo $empleado["id_empleado"]; ?></td>
                                            <td><strong><?php echo htmlspecialchars($empleado["nombre"]); ?></strong></td>
                                            <td><?php echo htmlspecialchars($empleado["especialidad"]); ?></td>
                                            <td><?php echo htmlspecialchars($empleado["telefono"]); ?></td>
                                            <td>
                                                <?php if ($empleado["activo"]): ?>
                                                    <span class="badge bg-success">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <a href="empleados.php?editar=<?php echo $empleado["id_empleado"]; ?>" class="btn btn-sm btn-primary">
                                                    Editar
                                                </a>
                                                <a
                                                    href="../controllers/EmpleadosController.php?accion=eliminar&id=<?php echo $empleado["id_empleado"]; ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('¿Seguro que deseas eliminar este empleado?');"
                                                >
                                                    Eliminar
                                                </a>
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
    </div>
</div>

</body>
</html>