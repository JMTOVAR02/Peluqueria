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
            margin-bottom: 1rem;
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

        .historial-badge {
            min-width: 100px;
            display: inline-flex;
            justify-content: center;
        }

        .mobile-historial {
            display: none;
        }

        .historial-mobile-card {
            border: 1px solid #e9ecef;
            border-radius: 1rem;
            padding: 1rem;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .historial-mobile-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: .75rem;
            margin-bottom: .75rem;
        }

        .historial-mobile-title {
            font-weight: 700;
            font-size: 1.05rem;
            margin-bottom: .2rem;
        }

        .historial-mobile-sub {
            color: #6c757d;
            font-size: .95rem;
        }

        .historial-mobile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem;
            margin-top: .75rem;
        }

        .historial-mobile-item small {
            display: block;
            color: #6c757d;
            margin-bottom: .2rem;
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

            .desktop-historial {
                display: none;
            }

            .mobile-historial {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }

            .historial-mobile-grid {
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarHistorial" aria-controls="navbarHistorial" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarHistorial">
            <div class="ms-auto d-flex gap-2 navbar-actions">
                <a href="clientes.php" class="btn btn-outline-light btn-sm">Volver a clientes</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card app-card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="page-title">Historial de cliente</h1>
                    <p class="mb-1"><strong>Nombre:</strong> <?php echo htmlspecialchars($cliente["nombre"]); ?></p>
                    <p class="mb-1"><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente["telefono"] ?: "No registrado"); ?></p>
                    <p class="mb-0"><strong>Email:</strong> <?php echo htmlspecialchars($cliente["email"] ?: "No registrado"); ?></p>
                </div>

                <div class="text-start text-md-end w-100 w-md-auto">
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
        <div class="col-12 col-lg-3">
            <div class="card app-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Total de citas</small>
                    <h2 class="mb-0"><?php echo $totalCitas; ?></h2>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-9">
            <div class="card app-card">
                <div class="card-body">
                    <h3 class="mb-4">Listado de citas</h3>

                    <?php if (empty($historial)): ?>
                        <div class="alert alert-info mb-0">
                            Este cliente todavía no tiene citas registradas.
                        </div>
                    <?php else: ?>
                        <div class="desktop-historial">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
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
                                                        <span class="badge bg-warning text-dark historial-badge">Pendiente</span>
                                                    <?php elseif ($cita["estado"] === "confirmada"): ?>
                                                        <span class="badge bg-success historial-badge">Confirmada</span>
                                                    <?php elseif ($cita["estado"] === "cancelada"): ?>
                                                        <span class="badge bg-danger historial-badge">Cancelada</span>
                                                    <?php elseif ($cita["estado"] === "eliminada"): ?>
                                                        <span class="badge bg-dark historial-badge">Eliminada</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary historial-badge"><?php echo htmlspecialchars($cita["estado"]); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mobile-historial">
                            <?php foreach ($historial as $cita): ?>
                                <div class="historial-mobile-card">
                                    <div class="historial-mobile-top">
                                        <div>
                                            <div class="historial-mobile-title">
                                                <?php echo htmlspecialchars($cita["servicio_nombre"]); ?>
                                            </div>
                                            <div class="historial-mobile-sub">
                                                ID cita: <?php echo $cita["id_cita"]; ?>
                                            </div>
                                        </div>

                                        <div>
                                            <?php if ($cita["estado"] === "pendiente"): ?>
                                                <span class="badge bg-warning text-dark historial-badge">Pendiente</span>
                                            <?php elseif ($cita["estado"] === "confirmada"): ?>
                                                <span class="badge bg-success historial-badge">Confirmada</span>
                                            <?php elseif ($cita["estado"] === "cancelada"): ?>
                                                <span class="badge bg-danger historial-badge">Cancelada</span>
                                            <?php elseif ($cita["estado"] === "eliminada"): ?>
                                                <span class="badge bg-dark historial-badge">Eliminada</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary historial-badge"><?php echo htmlspecialchars($cita["estado"]); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="historial-mobile-grid">
                                        <div class="historial-mobile-item">
                                            <small>Fecha</small>
                                            <strong><?php echo htmlspecialchars($cita["fecha"]); ?></strong>
                                        </div>

                                        <div class="historial-mobile-item">
                                            <small>Hora</small>
                                            <strong><?php echo htmlspecialchars(substr($cita["hora"], 0, 5)); ?></strong>
                                        </div>

                                        <div class="historial-mobile-item">
                                            <small>Empleado</small>
                                            <strong><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></strong>
                                        </div>

                                        <div class="historial-mobile-item">
                                            <small>Duración</small>
                                            <strong><?php echo (int)$cita["servicio_duracion"]; ?> min</strong>
                                        </div>

                                        <div class="historial-mobile-item">
                                            <small>Precio</small>
                                            <strong><?php echo number_format((float)$cita["servicio_precio"], 2, ",", "."); ?> €</strong>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>