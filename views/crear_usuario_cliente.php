<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos");
    exit;
}

$clienteModel = new Cliente($conexion);

$idCliente = (int)($_GET["id"] ?? $_POST["id_cliente"] ?? 0);
$volver = $_GET["volver"] ?? $_POST["volver"] ?? "historial";

if ($idCliente <= 0) {
    header("Location: clientes.php?error=Cliente no válido");
    exit;
}

$cliente = $clienteModel->obtenerPorId($idCliente);

if (!$cliente) {
    header("Location: clientes.php?error=Cliente no encontrado");
    exit;
}

$cancelUrl = ($volver === "clientes")
    ? "clientes.php"
    : "historial_cliente.php?id=" . $idCliente;

$textoVolver = ($volver === "clientes")
    ? "Volver a clientes"
    : "Volver al historial";

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear usuario para cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="<?php echo $cancelUrl; ?>" class="btn btn-outline-light btn-sm"><?php echo $textoVolver; ?></a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="card border-0 shadow-sm rounded-4 mx-auto" style="max-width: 700px;">
        <div class="card-body p-4">
            <h1 class="mb-4">Crear usuario para cliente</h1>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <p class="mb-2"><strong>Cliente:</strong> <?php echo htmlspecialchars($cliente["nombre"]); ?></p>
            <p class="mb-2"><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente["telefono"] ?: "No registrado"); ?></p>
            <p class="mb-4"><strong>Email actual:</strong> <?php echo htmlspecialchars($cliente["email"] ?: "No registrado"); ?></p>

            <form action="../controllers/UsuariosController.php" method="POST">
                <input type="hidden" name="accion" value="crear_usuario_cliente">
                <input type="hidden" name="id_cliente" value="<?php echo $idCliente; ?>">
                <input type="hidden" name="volver" value="<?php echo htmlspecialchars($volver); ?>">

                <div class="mb-3">
                    <label class="form-label">Correo electrónico para acceso</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                    <small class="text-muted">Mínimo 6 caracteres.</small>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-dark">Crear usuario</button>
                    <a href="<?php echo $cancelUrl; ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>