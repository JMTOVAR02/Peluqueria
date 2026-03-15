<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Usuario.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar usuarios");
    exit;
}

$usuarioModel = new Usuario($conexion);
$usuarios = $usuarioModel->obtenerTodos();

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Peluquería App</title>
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
    <h1 class="mb-4">Gestión de usuarios</h1>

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
                    <h3 class="mb-4">Nuevo usuario</h3>

                    <form action="../controllers/AuthController.php" method="POST">
                        <input type="hidden" name="accion" value="crear_usuario">

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input type="password" name="password" class="form-control" required>
                            <div class="form-text">Mínimo 6 caracteres.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select name="rol" class="form-select" required>
                                <option value="cliente">Cliente</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-dark">Guardar usuario</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h3 class="mb-4">Listado de usuarios</h3>

                    <?php if (empty($usuarios)): ?>
                        <div class="alert alert-info mb-0">
                            No hay usuarios registrados.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Rol</th>
                                        <th>Fecha</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <tr>
                                            <td><?php echo $usuario["id_usuario"]; ?></td>
                                            <td><strong><?php echo htmlspecialchars($usuario["nombre"]); ?></strong></td>
                                            <td><?php echo htmlspecialchars($usuario["email"]); ?></td>
                                            <td>
                                                <?php if ($usuario["rol"] === "admin"): ?>
                                                    <span class="badge bg-dark">Admin</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Cliente</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($usuario["fecha_creacion"]); ?></td>
                                            <td class="text-end">
                                                <?php if ((int)$usuario["id_usuario"] !== (int)$_SESSION["id_usuario"]): ?>
                                                    <a
                                                        href="../controllers/AuthController.php?accion=eliminar&id=<?php echo $usuario["id_usuario"]; ?>"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('¿Seguro que deseas eliminar este usuario?');"
                                                    >
                                                        Eliminar
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">Sesión actual</span>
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