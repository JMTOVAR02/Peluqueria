<?php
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
$ahoraTimestamp = time();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citas - Peluquería App</title>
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
            font-size: clamp(2rem, 5vw, 3.5rem);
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

        .navbar-brand img {
            height: 50px;
            width: auto;
            display: block;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .acciones-cita {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            justify-content: flex-end;
        }

        .cita-badge {
            min-width: 100px;
            display: inline-flex;
            justify-content: center;
        }

        .mobile-citas {
            display: none;
        }

        .cita-mobile-card {
            border: 1px solid #e9ecef;
            border-radius: 1rem;
            padding: 1rem;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .cita-mobile-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: .75rem;
            margin-bottom: .75rem;
        }

        .cita-mobile-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: .25rem;
        }

        .cita-mobile-sub {
            color: #6c757d;
            font-size: .95rem;
        }

        .cita-mobile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem;
            margin-top: .75rem;
            margin-bottom: 1rem;
        }

        .cita-mobile-item small {
            display: block;
            color: #6c757d;
            margin-bottom: .2rem;
        }

        .cita-mobile-actions {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .cita-mobile-actions .btn {
            width: 100%;
        }

        .cita-pasada {
            background-color: #f1f3f5 !important;
        }

        .cita-pasada td,
        .cita-pasada strong,
        .cita-pasada small {
            color: #6c757d !important;
        }

        .cita-mobile-card.cita-pasada {
            background-color: #f1f3f5 !important;
            border-color: #d6d8db;
        }

        .cita-mobile-card.cita-pasada .cita-mobile-title,
        .cita-mobile-card.cita-pasada .cita-mobile-sub,
        .cita-mobile-card.cita-pasada .cita-mobile-item strong,
        .cita-mobile-card.cita-pasada .cita-mobile-item small {
            color: #6c757d !important;
        }

        .badge-pasada {
            background-color: #6c757d;
            color: #fff;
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
            .page-section {
                padding-top: 1.5rem;
            }

            .app-card .card-body {
                padding: 1.25rem;
            }

            .acciones-cita {
                justify-content: flex-start;
            }

            .table-responsive {
                border-radius: 1rem;
            }

            .desktop-citas {
                display: none;
            }

            .mobile-citas {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }

            .cita-mobile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php" style="padding: 0; margin: 0;">
            <img src="../assets/img/logo.png" alt="Logo Peluquería App">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCitas" aria-controls="navbarCitas" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarCitas">
            <div class="ms-auto d-flex gap-2 navbar-actions">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="crear_cita.php" class="btn btn-light btn-sm">Nueva cita</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <h1 class="page-title mb-0"><?php echo $esAdmin ? "Gestión de citas" : "Mis citas"; ?></h1>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card app-card">
        <div class="card-body">
            <?php if (empty($citas)): ?>
                <div class="alert alert-info mb-0">
                    No hay citas registradas todavía.
                </div>
            <?php else: ?>
                <div class="desktop-citas">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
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
                                    <th class="text-md-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                    <?php
                                        $horaCita = substr($cita["hora"], 0, 5);
                                        $timestampCita = strtotime($cita["fecha"] . " " . $horaCita);
                                        $esPasada = $timestampCita < $ahoraTimestamp;
                                    ?>
                                    <tr class="<?php echo $esPasada ? 'cita-pasada' : ''; ?>">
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
                                        <td><?php echo htmlspecialchars($horaCita); ?></td>
                                        <td>
                                            <?php if ($esPasada): ?>
                                                <span class="badge badge-pasada cita-badge">Finalizada</span>
                                            <?php else: ?>
                                                <?php if ($cita["estado"] === "pendiente"): ?>
                                                    <span class="badge bg-warning text-dark cita-badge">Pendiente</span>
                                                <?php elseif ($cita["estado"] === "confirmada"): ?>
                                                    <span class="badge bg-success cita-badge">Confirmada</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger cita-badge">Cancelada</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-md-end">
                                            <div class="acciones-cita">
                                                <?php if (!$esPasada): ?>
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
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No editable</span>
                                                    <?php if ($esAdmin): ?>
                                                        <span class="badge bg-secondary">No eliminable</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mobile-citas">
                    <?php foreach ($citas as $cita): ?>
                        <?php
                            $horaCita = substr($cita["hora"], 0, 5);
                            $timestampCita = strtotime($cita["fecha"] . " " . $horaCita);
                            $esPasada = $timestampCita < $ahoraTimestamp;
                        ?>
                        <div class="cita-mobile-card <?php echo $esPasada ? 'cita-pasada' : ''; ?>">
                            <div class="cita-mobile-top">
                                <div>
                                    <div class="cita-mobile-title">
                                        <?php echo htmlspecialchars($cita["servicio_nombre"]); ?>
                                    </div>
                                    <div class="cita-mobile-sub">
                                        <?php echo htmlspecialchars($cita["servicio_duracion"]); ?> min ·
                                        <?php echo number_format((float)$cita["servicio_precio"], 2, ",", "."); ?> €
                                    </div>
                                </div>

                                <div>
                                    <?php if ($esPasada): ?>
                                        <span class="badge badge-pasada cita-badge">Finalizada</span>
                                    <?php else: ?>
                                        <?php if ($cita["estado"] === "pendiente"): ?>
                                            <span class="badge bg-warning text-dark cita-badge">Pendiente</span>
                                        <?php elseif ($cita["estado"] === "confirmada"): ?>
                                            <span class="badge bg-success cita-badge">Confirmada</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger cita-badge">Cancelada</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="cita-mobile-grid">
                                <?php if ($esAdmin): ?>
                                    <div class="cita-mobile-item">
                                        <small>Cliente</small>
                                        <strong><?php echo htmlspecialchars($cita["cliente_nombre"]); ?></strong>
                                    </div>
                                <?php endif; ?>

                                <div class="cita-mobile-item">
                                    <small>Empleado</small>
                                    <strong><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></strong>
                                </div>

                                <div class="cita-mobile-item">
                                    <small>Fecha</small>
                                    <strong><?php echo htmlspecialchars($cita["fecha"]); ?></strong>
                                </div>

                                <div class="cita-mobile-item">
                                    <small>Hora</small>
                                    <strong><?php echo htmlspecialchars($horaCita); ?></strong>
                                </div>
                            </div>

                            <div class="cita-mobile-actions">
                                <?php if (!$esPasada): ?>
                                    <a href="crear_cita.php?editar=<?php echo $cita["id_cita"]; ?>" class="btn btn-primary btn-sm">
                                        Editar
                                    </a>

                                    <?php if ($esAdmin): ?>
                                        <a
                                            href="../controllers/CitasController.php?accion=eliminar&id=<?php echo $cita["id_cita"]; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('¿Seguro que deseas eliminar esta cita?');"
                                        >
                                            Eliminar
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No editable</span>
                                    <?php if ($esAdmin): ?>
                                        <span class="badge bg-secondary">No eliminable</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>