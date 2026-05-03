<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

$rol = $_SESSION["rol"] ?? "";
$nombreUsuario = $_SESSION["nombre"] ?? "Usuario";

function obtenerTotal($conexion, $sql, $params = [])
{
    $stmt = $conexion->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

$totalCitasHoy = 0;
$totalPendientes = 0;
$totalConfirmadasMes = 0;

if ($rol === "admin") {
    $totalCitasHoy = obtenerTotal(
        $conexion,
        "SELECT COUNT(*) 
         FROM citas
         WHERE fecha = CURDATE()
         AND estado != 'eliminada'"
    );

    $totalPendientes = obtenerTotal(
        $conexion,
        "SELECT COUNT(*)
         FROM citas
         WHERE estado = 'pendiente'"
    );

    $totalConfirmadasMes = obtenerTotal(
        $conexion,
        "SELECT COUNT(*)
         FROM citas
         WHERE estado = 'confirmada'
         AND MONTH(fecha) = MONTH(CURDATE())
         AND YEAR(fecha) = YEAR(CURDATE())"
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">

    <style>
        body {
            background-color: #f5f6f8;
            overflow-x: hidden;
        }

        .dashboard-page {
            padding-top: 2rem;
            padding-bottom: 2.5rem;
        }

        .dashboard-title {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 700;
            margin-bottom: .5rem;
        }

        .dashboard-subtitle {
            font-size: clamp(1rem, 2vw, 1.15rem);
            color: #6c757d;
            margin-bottom: 0;
        }

        .dashboard-stat-card,
        .dashboard-module-card {
            border: 0;
            border-radius: 1.5rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        }

        .dashboard-stat-card .card-body,
        .dashboard-module-card .card-body {
            padding: 1.5rem;
        }

        .dashboard-stat-card .stat-label {
            color: #6c757d;
            font-size: 1rem;
            margin-bottom: .75rem;
        }

        .dashboard-stat-card .stat-value {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            margin-bottom: 0;
            line-height: 1;
        }

        .dashboard-module-card h4 {
            font-size: clamp(1.2rem, 2vw, 1.5rem);
            font-weight: 700;
        }

        .dashboard-module-card p {
            color: #6c757d;
            margin-bottom: 1.25rem;
        }

        .dashboard-module-card .btn {
            width: 100%;
        }

        .navbar-brand img {
            height: 50px;
            width: auto;
            display: block;
        }

        .navbar .btn {
            white-space: nowrap;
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

        @media (max-width: 575.98px) {
            .dashboard-page {
                padding-top: 1.5rem;
            }

            .dashboard-stat-card .card-body,
            .dashboard-module-card .card-body {
                padding: 1.25rem;
            }

            .navbar > .container {
                padding-left: 1rem;
                padding-right: 1rem;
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarDashboard" aria-controls="navbarDashboard" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarDashboard">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <?php if ($rol === "admin"): ?>
                    <a href="agenda.php" class="btn btn-outline-light btn-sm">Agenda</a>
                <?php endif; ?>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container dashboard-page">
    <div class="mb-4 mb-md-5">
        <h1 class="dashboard-title">Dashboard</h1>
        <p class="dashboard-subtitle">Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>.</p>
    </div>

    <?php if ($rol === "admin"): ?>
        <div class="row g-4 mb-4 mb-md-5">
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body">
                        <p class="stat-label">Citas de hoy</p>
                        <h2 class="stat-value"><?php echo $totalCitasHoy; ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body">
                        <p class="stat-label">Citas pendientes</p>
                        <h2 class="stat-value"><?php echo $totalPendientes; ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body">
                        <p class="stat-label">Confirmadas este mes</p>
                        <h2 class="stat-value"><?php echo $totalConfirmadasMes; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Agenda diaria</h4>
                        <p>Visualiza citas y huecos disponibles.</p>
                        <a href="agenda.php" class="btn btn-dark mt-auto">Ir a agenda</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Consulta de citas</h4>
                        <p>Consulta general con filtros y paginación.</p>
                        <a href="consulta_citas.php" class="btn btn-dark mt-auto">Ir a consulta</a>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Clientes</h4>
                        <p>Gestiona los clientes del sistema.</p>
                        <a href="clientes.php" class="btn btn-dark mt-auto">Ir a clientes</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Empleados</h4>
                        <p>Consulta y administra los empleados.</p>
                        <a href="empleados.php" class="btn btn-dark mt-auto">Ir a empleados</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Servicios</h4>
                        <p>Gestiona los servicios disponibles.</p>
                        <a href="servicios.php" class="btn btn-dark mt-auto">Ir a servicios</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Horarios</h4>
                        <p>Organiza la disponibilidad por empleado.</p>
                        <a href="horarios.php" class="btn btn-dark mt-auto">Ir a horarios</a>
                    </div>
                </div>
            </div>

            

            <div class="col-12 col-md-6 col-xl-3">
                <div class="card dashboard-module-card h-100">
                    <div class="card-body d-flex flex-column">
                        <h4 class="mb-2">Usuarios</h4>
                        <p>Gestiona accesos y cuentas del sistema.</p>
                        <a href="usuarios.php" class="btn btn-dark mt-auto">Ir a usuarios</a>
                    </div>
                </div>
            </div>
        </div>

<?php else: ?>
    <div class="row g-4">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card dashboard-module-card h-100">
                <div class="card-body d-flex flex-column">
                    <h4 class="mb-2">Mis citas</h4>
                    <p>Consulta el listado de tus citas y revisa su estado.</p>
                    <a href="citas.php" class="btn btn-dark mt-auto">Ver mis citas</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card dashboard-module-card h-100">
                <div class="card-body d-flex flex-column">
                    <h4 class="mb-2">Reservar cita</h4>
                    <p>Solicita una nueva cita seleccionando servicio, fecha y hora.</p>
                    <a href="crear_cita.php" class="btn btn-dark mt-auto">Reservar cita</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card dashboard-module-card h-100">
                <div class="card-body d-flex flex-column">
                    <h4 class="mb-2">Mi perfil</h4>
                    <p>Actualiza tu nombre, correo electrónico y contraseña.</p>
                    <a href="mi_perfil.php" class="btn btn-dark mt-auto">Editar mi perfil</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>