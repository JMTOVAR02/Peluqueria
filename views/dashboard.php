<?php
require_once "../includes/auth.php";

$error = $_GET["error"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto">
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="mb-4">
        <h1 class="mb-1">Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?></h1>
        <p class="text-muted mb-0">Rol: <strong><?php echo htmlspecialchars($_SESSION["rol"]); ?></strong></p>
    </div>

    <div class="row g-3">
        <?php if ($_SESSION["rol"] === "admin"): ?>



            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Agenda diaria</h5>
                        <p class="text-muted">Consulta citas y huecos disponibles por profesional.</p>
                        <a href="agenda.php" class="btn btn-dark btn-sm">Ir a agenda</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Citas</h5>
                        <p class="text-muted">Gestiona todas las citas.</p>
                        <a href="consulta_citas.php" class="btn btn-dark">Consulta de citas</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Servicios</h5>
                        <p class="text-muted">Gestiona servicios.</p>
                        <a href="servicios.php" class="btn btn-dark btn-sm">Ir a servicios</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Empleados</h5>
                        <p class="text-muted">Gestiona empleados.</p>
                        <a href="empleados.php" class="btn btn-dark btn-sm">Ir a empleados</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Horarios</h5>
                        <p class="text-muted">Gestiona horarios.</p>
                        <a href="horarios.php" class="btn btn-dark btn-sm">Ir a horarios</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Clientes</h5>
                        <p class="text-muted">Gestiona clientes.</p>
                        <a href="clientes.php" class="btn btn-dark btn-sm">Ir a clientes</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Usuarios</h5>
                        <p class="text-muted">Gestiona accesos.</p>
                        <a href="usuarios.php" class="btn btn-dark btn-sm">Ir a usuarios</a>
                    </div>
                </div>
            </div>

        <?php elseif ($_SESSION["rol"] === "cliente"): ?>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Mis citas</h5>
                        <p class="text-muted">Consulta y modifica tus citas.</p>
                        <a href="citas.php" class="btn btn-dark btn-sm">Ver mis citas</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5>Nueva cita</h5>
                        <p class="text-muted">Solicita una nueva cita.</p>
                        <a href="crear_cita.php" class="btn btn-dark btn-sm">Reservar cita</a>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
