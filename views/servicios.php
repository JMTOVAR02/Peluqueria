<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Servicio.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar servicios");
    exit;
}

$servicioModel = new Servicio($conexion);

$servicioEditar = null;
if (isset($_GET["editar"]) && is_numeric($_GET["editar"])) {
    $servicioEditar = $servicioModel->obtenerPorId((int)$_GET["editar"]);
}

$servicios = $servicioModel->obtenerTodos();

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de servicios - Peluquería App</title>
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarServicios" aria-controls="navbarServicios" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarServicios">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Gestión de servicios</h1>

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
                        <?php echo $servicioEditar ? "Editar servicio" : "Nuevo servicio"; ?>
                    </h2>

                    <form action="../controllers/ServiciosController.php" method="POST">
                        <?php if ($servicioEditar): ?>
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_servicio" value="<?php echo $servicioEditar["id_servicio"]; ?>">
                        <?php else: ?>
                            <input type="hidden" name="accion" value="crear">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Nombre del servicio</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo $servicioEditar ? htmlspecialchars($servicioEditar["nombre"]) : ""; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea
                                name="descripcion"
                                class="form-control"
                                rows="4"
                            ><?php echo $servicioEditar ? htmlspecialchars($servicioEditar["descripcion"]) : ""; ?></textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Duración (minutos)</label>
                                <input
                                    type="number"
                                    name="duracion"
                                    class="form-control"
                                    required
                                    min="1"
                                    value="<?php echo $servicioEditar ? htmlspecialchars($servicioEditar["duracion"]) : ""; ?>"
                                >
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label">Precio (€)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    name="precio"
                                    class="form-control"
                                    required
                                    min="0"
                                    value="<?php echo $servicioEditar ? htmlspecialchars($servicioEditar["precio"]) : ""; ?>"
                                >
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <button type="submit" class="btn btn-dark">
                                <?php echo $servicioEditar ? "Actualizar servicio" : "Guardar servicio"; ?>
                            </button>

                            <?php if ($servicioEditar): ?>
                                <a href="servicios.php" class="btn btn-secondary">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-body">
            <h2 class="section-title">Listado de servicios</h2>

            <?php if (empty($servicios)): ?>
                <div class="alert alert-info mb-0">
                    No hay servicios registrados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Duración</th>
                                <th>Precio</th>
                                <th class="text-md-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $servicio): ?>
                                <tr>
                                    <td><?php echo $servicio["id_servicio"]; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($servicio["nombre"]); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($servicio["descripcion"]); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($servicio["duracion"]); ?> min</td>
                                    <td><?php echo number_format((float)$servicio["precio"], 2, ",", "."); ?> €</td>
                                    <td class="text-md-end">
                                        <div class="actions-wrap">
                                            <a href="servicios.php?editar=<?php echo $servicio["id_servicio"]; ?>" class="btn btn-sm btn-primary">
                                                Editar
                                            </a>
                                            <a
                                                href="../controllers/ServiciosController.php?accion=eliminar&id=<?php echo $servicio["id_servicio"]; ?>"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Seguro que deseas eliminar este servicio?');"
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