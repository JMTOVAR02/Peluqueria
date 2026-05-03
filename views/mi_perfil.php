<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

if (!isset($_SESSION["id_usuario"]) || ($_SESSION["rol"] ?? "") !== "cliente") {
    header("Location: dashboard.php");
    exit;
}

$idUsuario = (int)$_SESSION["id_usuario"];

$sql = "SELECT u.id_usuario, u.nombre, u.email, u.rol
        FROM usuarios u
        WHERE u.id_usuario = :id_usuario
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bindValue(":id_usuario", $idUsuario, PDO::PARAM_INT);
$stmt->execute();

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header("Location: ../logout.php");
    exit;
}

$error = $_GET["error"] ?? "";
$success = $_GET["success"] ?? "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - Peluquería App</title>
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
            font-size: clamp(2rem, 5vw, 3.2rem);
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
            font-size: clamp(1.5rem, 3vw, 2rem);
            font-weight: 700;
            margin-bottom: 1.25rem;
        }

        .navbar-brand img {
            height: 50px;
            width: auto;
            display: block;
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

            .form-actions {
                display: flex;
                flex-direction: column;
                gap: .5rem;
            }

            .form-actions .btn {
                width: 100%;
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPerfil" aria-controls="navbarPerfil" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPerfil">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Mi perfil</h1>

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

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="card app-card h-100">
                <div class="card-body">
                    <h2 class="section-title">Editar datos</h2>

                    <form action="../controllers/MiPerfilController.php" method="POST">
                        <input type="hidden" name="accion" value="actualizar_datos">

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo htmlspecialchars($usuario["nombre"]); ?>"
                            >
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Correo electrónico</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                required
                                value="<?php echo htmlspecialchars($usuario["email"]); ?>"
                            >
                        </div>

                        <div class="form-actions d-flex gap-2">
                            <button type="submit" class="btn btn-dark">Guardar cambios</button>
                            <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card app-card h-100">
                <div class="card-body">
                    <h2 class="section-title">Cambiar contraseña</h2>

                    <form action="../controllers/MiPerfilController.php" method="POST">
                        <input type="hidden" name="accion" value="actualizar_password">

                        <div class="mb-3">
                            <label class="form-label">Contraseña actual</label>
                            <input type="password" name="password_actual" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nueva contraseña</label>
                            <input type="password" name="password_nueva" class="form-control" required minlength="6">
                            <small class="text-muted">Mínimo 6 caracteres.</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Confirmar nueva contraseña</label>
                            <input type="password" name="confirmar_password" class="form-control" required minlength="6">
                        </div>

                        <div class="form-actions d-flex gap-2">
                            <button type="submit" class="btn btn-dark">Actualizar contraseña</button>
                            <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>