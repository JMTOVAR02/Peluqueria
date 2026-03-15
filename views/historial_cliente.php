<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para ver el historial de clientes");
    exit;
}

$id_cliente = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_cliente <= 0) {
    header("Location: clientes.php?error=Cliente no válido");
    exit;
}

$clienteModel = new Cliente($conexion);
$cliente = $clienteModel->obtenerPorId($id_cliente);

if (!$cliente) {
    header("Location: clientes.php?error=Cliente no encontrado");
    exit;
}

$historial = $clienteModel->obtenerHistorialCitas($id_cliente);
$totalCitas = $clienteModel->contarCitas($id_cliente);

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial del cliente - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="clientes.php" class="btn btn-outline-light btn-sm">Volver a clientes</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card shadow rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="mb-3">Historial de cliente</h1>
                    <p class="mb-1"><strong>Nombre:</strong> <?php echo htmlspecialchars($cliente["nombre"]); ?></p>
                    <p class="mb-1"><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente["telefono"] ?: "No registrado"); ?></p>
                    <p class="mb-0"><strong>Email:</strong> <?php echo htmlspecialchars($cliente["email"] ?: "No registrado"); ?></p>
                </div>

                <div class="text-end">
                    <?php if (!empty($cliente["id_usuario"])): ?>
                        <div class="badge bg-success p-2">Cliente con acceso al sistema</div>
                    <?php else: ?>
                        <a href="crear_usuario_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-dark">
                            Crear usuario de acceso
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <small class="text-muted d-block">Total de citas</small>
                    <h2 class="mb-0"><?php echo $totalCitas; ?></h2>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4">Listado de citas</h3>

                    <?php if (empty($historial)): ?>
                        <div class="alert alert-info mb-0">
                            Este cliente todavía no tiene citas registradas.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Empleado</th>
                                        <th>Servicio</th>
                                        <th>Duración</th>
                                        <th>Precio</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historial as $cita): ?>
                                        <tr>
                                            <td><?php echo $cita["id_cita"]; ?></td>
                                            <td><?php echo htmlspecialchars($cita["fecha"]); ?></td>
                                            <td><?php echo htmlspecialchars(substr($cita["hora"], 0, 5)); ?></td>
                                            <td><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></td>
                                            <td><?php echo htmlspecialchars($cita["servicio_nombre"]); ?></td>
                                            <td><?php echo (int)$cita["servicio_duracion"]; ?> min</td>
                                            <td><?php echo number_format((float)$cita["servicio_precio"], 2, ",", "."); ?> €</td>
                                            <td>
                                                <?php if ($cita["estado"] === "pendiente"): ?>
                                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                                <?php elseif ($cita["estado"] === "confirmada"): ?>
                                                    <span class="badge bg-success">Confirmada</span>
                                                <?php elseif ($cita["estado"] === "cancelada"): ?>
                                                    <span class="badge bg-danger">Cancelada</span>
                                                <?php elseif ($cita["estado"] === "eliminada"): ?>
                                                    <span class="badge bg-dark">Eliminada</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($cita["estado"]); ?></span>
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
    </div>
</div>

</body>
</html>