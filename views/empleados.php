<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Empleado.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar empleados");
    exit;
}

$empleadoModel = new Empleado($conexion);

$empleadoEditar = null;
if (isset($_GET["editar"]) && is_numeric($_GET["editar"])) {
    $empleadoEditar = $empleadoModel->obtenerPorId((int)$_GET["editar"]);
}

$empleados = $empleadoModel->obtenerTodos();

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";
$rol = $_SESSION["rol"] ?? "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de empleados - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">

    <style>
        body {
            background-color: #f5f6f8;
            overflow-x: hidden;
        }

        .page-section {
            padding-top: 2rem;
            padding-bottom: 2.5rem;
        }

        .page-title {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .app-card {
            border: 0;
            border-radius: 1.5rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        }

        .app-card .card-body {
            padding: 1.5rem;
        }

        .section-title {
            font-size: clamp(1.5rem, 3vw, 2.2rem);
            font-weight: 700;
            margin-bottom: 1.25rem;
        }

        .navbar-brand img {
            height: 50px;
            width: auto;
            display: block;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .actions-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            justify-content: flex-end;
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
        }

        @media (max-width: 767.98px) {
            .app-card .card-body {
                padding: 1.25rem;
            }

            .actions-wrap {
                justify-content: flex-start;
            }

            .table-responsive {
                border-radius: 1rem;
            }
        }

        @media (max-width: 575.98px) {
            .page-section {
                padding-top: 1.5rem;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php" style="padding: 0; margin: 0;">
            <img src="../assets/img/logo.png" alt="Logo Peluquería App">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarEmpleados" aria-controls="navbarEmpleados" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarEmpleados">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Gestión de empleados</h1>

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

    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card app-card mx-auto" style="max-width: 1100px;">
                <div class="card-body">
                    <h2 class="section-title">
                        <?php echo $empleadoEditar ? "Editar empleado" : "Nuevo empleado"; ?>
                    </h2>

                    <form action="../controllers/EmpleadosController.php" method="POST">
                        <?php if ($empleadoEditar): ?>
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_empleado" value="<?php echo $empleadoEditar["id_empleado"]; ?>">
                        <?php else: ?>
                            <input type="hidden" name="accion" value="crear">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo $empleadoEditar ? htmlspecialchars($empleadoEditar["nombre"]) : ""; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Especialidad</label>
                            <input
                                type="text"
                                name="especialidad"
                                class="form-control"
                                placeholder="Ej: corte, color, peinados"
                                value="<?php echo $empleadoEditar ? htmlspecialchars($empleadoEditar["especialidad"]) : ""; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input
                                type="text"
                                name="telefono"
                                class="form-control"
                                value="<?php echo $empleadoEditar ? htmlspecialchars($empleadoEditar["telefono"]) : ""; ?>"
                            >
                        </div>

                        <div class="form-check mb-4">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="activo"
                                id="activo"
                                value="1"
                                <?php
                                if ($empleadoEditar) {
                                    echo !empty($empleadoEditar["activo"]) ? "checked" : "";
                                } else {
                                    echo "checked";
                                }
                                ?>
                            >
                            <label class="form-check-label" for="activo">
                                Empleado activo
                            </label>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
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
    </div>

    <div class="card app-card">
        <div class="card-body">
            <h2 class="section-title">Listado de empleados</h2>

            <?php if (empty($empleados)): ?>
                <div class="alert alert-info mb-0">
                    No hay empleados registrados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Especialidad</th>
                                <th>Teléfono</th>
                                <th>Estado</th>
                                <th class="text-md-end">Acciones</th>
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
                                        <?php if (!empty($empleado["activo"])): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-md-end">
                                        <div class="actions-wrap">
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
                                        </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>