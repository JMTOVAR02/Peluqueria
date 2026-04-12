<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Servicio.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar servicios");
    exit;
}

$servicioModel = new Servicio($conexion);
$servicios = $servicioModel->obtenerTodos();

$servicioEditar = null;

if (isset($_GET["editar"]) && !empty($_GET["editar"])) {
    $servicioEditar = $servicioModel->obtenerPorId((int)$_GET["editar"]);
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servicios - Peluquería App</title>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gestión de servicios</h1>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="d-flex flex-column gap-4">

    <!-- Formulario arriba -->
    <div class="card border-0 shadow-sm rounded-4 mx-auto">
        <div class="card-body p-4">
            <h2 class="mb-4">
                <?php echo isset($servicioEditar) ? "Editar servicio" : "Nuevo servicio"; ?>
            </h2>

            <form action="../controllers/ServiciosController.php" method="POST">
                <?php if (isset($servicioEditar)): ?>
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="id_servicio" value="<?php echo $servicioEditar['id_servicio']; ?>">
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
                        value="<?php echo isset($servicioEditar) ? htmlspecialchars($servicioEditar['nombre']) : ''; ?>"
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Descripción</label>
                    <textarea
                        name="descripcion"
                        class="form-control"
                        rows="4"
                    ><?php echo isset($servicioEditar) ? htmlspecialchars($servicioEditar['descripcion']) : ''; ?></textarea>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Duración (minutos)</label>
                        <input
                            type="number"
                            name="duracion"
                            class="form-control"
                            required
                            min="1"
                            value="<?php echo isset($servicioEditar) ? htmlspecialchars($servicioEditar['duracion']) : ''; ?>"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Precio (€)</label>
                        <input
                            type="number"
                            step="0.01"
                            name="precio"
                            class="form-control"
                            required
                            min="0"
                            value="<?php echo isset($servicioEditar) ? htmlspecialchars($servicioEditar['precio']) : ''; ?>"
                        >
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-dark">
                        <?php echo isset($servicioEditar) ? "Actualizar servicio" : "Guardar servicio"; ?>
                    </button>

                    <?php if (isset($servicioEditar)): ?>
                        <a href="servicios.php" class="btn btn-secondary">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Listado abajo -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h2 class="mb-4">Listado de servicios</h2>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Duración</th>
                            <th>Precio</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($servicios as $servicio): ?>
                            <tr>
                                <td><?php echo $servicio['id_servicio']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($servicio['nombre']); ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($servicio['descripcion']); ?>
                                    </small>
                                </td>
                                <td><?php echo htmlspecialchars($servicio['duracion']); ?> min</td>
                                <td><?php echo number_format($servicio['precio'], 2, ',', '.'); ?> €</td>
                                <td class="text-end">
                                    <a href="servicios.php?editar=<?php echo $servicio['id_servicio']; ?>" class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                    <a href="../controllers/ServiciosController.php?accion=eliminar&id=<?php echo $servicio['id_servicio']; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('¿Seguro que deseas eliminar este servicio?');">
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

</body>
</html>