<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para crear usuarios");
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

if (!empty($cliente["id_usuario"])) {
    header("Location: historial_cliente.php?id=" . $cliente["id_cliente"] . "&error=Este cliente ya tiene un usuario vinculado");
    exit;
}

$error = $_GET["error"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear usuario para cliente - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-outline-light btn-sm">Volver al historial</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h1 class="mb-4">Crear usuario para cliente</h1>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <p class="mb-1"><strong>Cliente:</strong> <?php echo htmlspecialchars($cliente["nombre"]); ?></p>
                        <p class="mb-1"><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente["telefono"] ?: "No registrado"); ?></p>
                        <p class="mb-0"><strong>Email actual:</strong> <?php echo htmlspecialchars($cliente["email"] ?: "No registrado"); ?></p>
                    </div>

                    <form action="../controllers/UsuariosController.php" method="POST">
                        <input type="hidden" name="accion" value="crear_desde_cliente">
                        <input type="hidden" name="id_cliente" value="<?php echo $cliente["id_cliente"]; ?>">

                        <div class="mb-3">
                            <label class="form-label">Correo electrónico para acceso</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                required
                                value="<?php echo htmlspecialchars($cliente["email"] ?? ""); ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                required
                            >
                            <div class="form-text">Mínimo 6 caracteres.</div>
                        </div>

                        <button type="submit" class="btn btn-dark">Crear usuario</button>
                        <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-secondary">Cancelar</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>