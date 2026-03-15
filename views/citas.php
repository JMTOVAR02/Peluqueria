<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cita.php";
require_once "../models/Cliente.php";

$citaModel = new Cita($conexion);
$clienteModel = new Cliente($conexion);

$esAdmin = $_SESSION["rol"] === "admin";
$esCliente = $_SESSION["rol"] === "cliente";

if (!$esAdmin && !$esCliente) {
    header("Location: dashboard.php?error=No tienes permisos para gestionar citas");
    exit;
}

$clienteActual = null;

if ($esCliente) {
    $clienteActual = $clienteModel->obtenerPorUsuario((int)$_SESSION["id_usuario"]);

    if (!$clienteActual) {
        header("Location: dashboard.php?error=Tu usuario no está vinculado a un cliente");
        exit;
    }

    $citas = $citaModel->obtenerPorCliente((int)$clienteActual["id_cliente"]);
} else {
    $citas = $citaModel->obtenerTodasConDetalles();
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citas - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="crear_cita.php" class="btn btn-light btn-sm">Nueva cita</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0"><?php echo $esAdmin ? "Gestión de citas" : "Mis citas"; ?></h1>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card shadow rounded-4">
        <div class="card-body p-4">
            <?php if (empty($citas)): ?>
                <div class="alert alert-info mb-0">
                    No hay citas registradas todavía.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>

                                <?php if ($esAdmin): ?>
                                    <th>Cliente</th>
                                <?php endif; ?>

                                <th>Empleado</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?php echo $cita["id_cita"]; ?></td>

                                    <?php if ($esAdmin): ?>
                                        <td><?php echo htmlspecialchars($cita["cliente_nombre"]); ?></td>
                                    <?php endif; ?>

                                    <td><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cita["servicio_nombre"]); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($cita["servicio_duracion"]); ?> min ·
                                            <?php echo number_format((float)$cita["servicio_precio"], 2, ",", "."); ?> €
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cita["fecha"]); ?></td>
                                    <td><?php echo htmlspecialchars(substr($cita["hora"], 0, 5)); ?></td>
                                    <td>
                                        <?php if ($cita["estado"] === "pendiente"): ?>
                                            <span class="badge bg-warning text-dark">Pendiente</span>
                                        <?php elseif ($cita["estado"] === "confirmada"): ?>
                                            <span class="badge bg-success">Confirmada</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Cancelada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="crear_cita.php?editar=<?php echo $cita["id_cita"]; ?>" class="btn btn-sm btn-primary">
                                            Editar
                                        </a>

                                        <?php if ($esAdmin): ?>
                                            <a
                                                href="../controllers/CitasController.php?accion=eliminar&id=<?php echo $cita["id_cita"]; ?>"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Seguro que deseas eliminar esta cita?');"
                                            >
                                                Eliminar
                                            </a>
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

</body>
</html>
