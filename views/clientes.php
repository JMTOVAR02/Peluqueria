<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar clientes");
    exit;
}

$clienteModel = new Cliente($conexion);
$clientes = $clienteModel->obtenerTodos();

$clienteEditar = null;

if (isset($_GET["editar"]) && !empty($_GET["editar"])) {
    $clienteEditar = $clienteModel->obtenerPorId((int)$_GET["editar"]);
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Peluquería App</title>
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
    <h1 class="mb-4">Gestión de clientes</h1>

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
                        <?php echo $clienteEditar ? "Editar cliente" : "Nuevo cliente"; ?>
                    </h3>

                    <form action="../controllers/ClientesController.php" method="POST">
                        <input type="hidden" name="accion" value="<?php echo $clienteEditar ? "actualizar" : "crear"; ?>">

                        <?php if ($clienteEditar): ?>
                            <input type="hidden" name="id_cliente" value="<?php echo $clienteEditar["id_cliente"]; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo htmlspecialchars($clienteEditar["nombre"] ?? ""); ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input
                                type="text"
                                name="telefono"
                                class="form-control"
                                value="<?php echo htmlspecialchars($clienteEditar["telefono"] ?? ""); ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Correo electrónico</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                value="<?php echo htmlspecialchars($clienteEditar["email"] ?? ""); ?>"
                            >
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark">
                                <?php echo $clienteEditar ? "Actualizar" : "Guardar"; ?>
                            </button>

                            <?php if ($clienteEditar): ?>
                                <a href="clientes.php" class="btn btn-secondary">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4">Listado de clientes</h3>

                    <?php if (empty($clientes)): ?>
                        <div class="alert alert-info mb-0">
                            No hay clientes registrados todavía.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Teléfono</th>
                                        <th>Email</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <tr>
                                            <td><?php echo $cliente["id_cliente"]; ?></td>
                                            <td><strong><?php echo htmlspecialchars($cliente["nombre"]); ?></strong></td>
                                            <td><?php echo htmlspecialchars($cliente["telefono"]); ?></td>
                                            <td><?php echo htmlspecialchars($cliente["email"]); ?></td>
                                            <td class="text-end">
                                                <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-sm btn-dark">
                                                    Historial
                                                </a>
                                                <a href="clientes.php?editar=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-sm btn-primary">
                                                    Editar
                                                </a>
                                                <a
                                                    href="../controllers/ClientesController.php?accion=eliminar&id=<?php echo $cliente["id_cliente"]; ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('¿Seguro que deseas eliminar este cliente?');"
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