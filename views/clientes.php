<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar clientes");
    exit;
}

$clienteModel = new Cliente($conexion);

$clienteEditar = null;
if (isset($_GET["editar"]) && is_numeric($_GET["editar"])) {
    $clienteEditar = $clienteModel->obtenerPorId((int)$_GET["editar"]);
}

$busqueda = trim($_GET["busqueda"] ?? "");
$porPagina = (int)($_GET["por_pagina"] ?? 10);
$pagina = (int)($_GET["pagina"] ?? 1);

if (!in_array($porPagina, [10, 15, 20], true)) {
    $porPagina = 10;
}

if ($pagina < 1) {
    $pagina = 1;
}

$totalRegistros = $clienteModel->contarFiltrados($busqueda);
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}

$offset = ($pagina - 1) * $porPagina;
$clientes = $clienteModel->obtenerPaginados($busqueda, $porPagina, $offset);

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

function construirQueryClientes($cambios = [])
{
    $params = $_GET;

    foreach ($cambios as $clave => $valor) {
        if ($valor === null || $valor === "") {
            unset($params[$clave]);
        } else {
            $params[$clave] = $valor;
        }
    }

    return http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de clientes - Peluquería App</title>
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

        .section-title {
            font-size: clamp(1.5rem, 3vw, 2.2rem);
            font-weight: 700;
            margin-bottom: 1.25rem;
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

        .actions-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            justify-content: flex-end;
        }

        .search-stats {
            color: #6c757d;
            font-size: .95rem;
        }

        .mobile-clientes {
            display: none;
        }

        .cliente-mobile-card {
            border: 1px solid #e9ecef;
            border-radius: 1rem;
            padding: 1rem;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .cliente-mobile-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: .75rem;
            margin-bottom: .75rem;
        }

        .cliente-mobile-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: .2rem;
        }

        .cliente-mobile-sub {
            color: #6c757d;
            font-size: .95rem;
        }

        .cliente-mobile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: .75rem;
            margin-top: .75rem;
            margin-bottom: 1rem;
        }

        .cliente-mobile-item small {
            display: block;
            color: #6c757d;
            margin-bottom: .2rem;
        }

        .cliente-mobile-actions {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .cliente-mobile-actions .btn,
        .cliente-mobile-actions .badge {
            width: 100%;
            justify-content: center;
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
            .page-title {
                margin-bottom: 1.25rem;
            }

            .app-card .card-body {
                padding: 1.25rem;
            }

            .actions-wrap {
                justify-content: flex-start;
            }

            .table-responsive {
                border-radius: 1rem;
            }

            .desktop-clientes {
                display: none;
            }

            .mobile-clientes {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }
        }

        @media (max-width: 575.98px) {
            .page-section {
                padding-top: 1.5rem;
            }

            .pagination {
                flex-wrap: wrap;
                gap: .35rem;
            }

            .pagination .page-link {
                border-radius: .5rem !important;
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarClientes" aria-controls="navbarClientes" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarClientes">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Gestión de clientes</h1>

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

    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card app-card h-100">
                <div class="card-body">
                    <h2 class="section-title">
                        <?php echo $clienteEditar ? "Editar cliente" : "Nuevo cliente"; ?>
                    </h2>

                    <form action="../controllers/ClientesController.php" method="POST">
                        <?php if ($clienteEditar): ?>
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_cliente" value="<?php echo $clienteEditar["id_cliente"]; ?>">
                        <?php else: ?>
                            <input type="hidden" name="accion" value="crear">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                required
                                value="<?php echo $clienteEditar ? htmlspecialchars($clienteEditar["nombre"]) : ""; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input
                                type="text"
                                name="telefono"
                                class="form-control"
                                value="<?php echo $clienteEditar ? htmlspecialchars($clienteEditar["telefono"]) : ""; ?>"
                            >
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Correo electrónico</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                value="<?php echo $clienteEditar ? htmlspecialchars($clienteEditar["email"]) : ""; ?>"
                            >
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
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

        <div class="col-12 col-lg-5">
            <div class="card app-card h-100">
                <div class="card-body">
                    <h2 class="section-title">Buscar clientes</h2>

                    <form method="GET" class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Buscar por nombre, teléfono o correo</label>
                            <input
                                type="text"
                                name="busqueda"
                                class="form-control"
                                placeholder="Ej: Sofía, 333222222 o correo@gmail.com"
                                value="<?php echo htmlspecialchars($busqueda); ?>"
                            >
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label">Por página</label>
                            <select name="por_pagina" class="form-select">
                                <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                                <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                                <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                        </div>

                        <div class="col-12">
                            <a href="clientes.php" class="btn btn-link px-0">Limpiar búsqueda</a>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="search-stats">
                        <div><strong>Total encontrados:</strong> <?php echo $totalRegistros; ?></div>
                        <div><strong>Página actual:</strong> <?php echo $pagina; ?> de <?php echo $totalPaginas; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-body">
            <h2 class="section-title">Listado de clientes</h2>

            <?php if (empty($clientes)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron clientes con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="desktop-clientes">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Teléfono</th>
                                    <th>Email</th>
                                    <th class="text-md-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientes as $cliente): ?>
                                    <tr>
                                        <td><?php echo $cliente["id_cliente"]; ?></td>
                                        <td><strong><?php echo htmlspecialchars($cliente["nombre"]); ?></strong></td>
                                        <td><?php echo htmlspecialchars($cliente["telefono"]); ?></td>
                                        <td><?php echo htmlspecialchars($cliente["email"]); ?></td>
                                        <td class="text-md-end">
                                            <div class="actions-wrap">
                                                <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-sm btn-dark">
                                                    Historial
                                                </a>

                                                <?php if (empty($cliente["id_usuario"])): ?>
                                                    <a href="crear_usuario_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>&volver=clientes" class="btn btn-sm btn-secondary">
                                                        Crear usuario
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-success d-inline-flex align-items-center">Ya tiene usuario</span>
                                                <?php endif; ?>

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
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mobile-clientes">
                    <?php foreach ($clientes as $cliente): ?>
                        <div class="cliente-mobile-card">
                            <div class="cliente-mobile-top">
                                <div>
                                    <div class="cliente-mobile-title">
                                        <?php echo htmlspecialchars($cliente["nombre"]); ?>
                                    </div>
                                    <div class="cliente-mobile-sub">
                                        ID: <?php echo $cliente["id_cliente"]; ?>
                                    </div>
                                </div>

                                <?php if (!empty($cliente["id_usuario"])): ?>
                                    <span class="badge bg-success d-inline-flex align-items-center">Ya tiene usuario</span>
                                <?php endif; ?>
                            </div>

                            <div class="cliente-mobile-grid">
                                <div class="cliente-mobile-item">
                                    <small>Teléfono</small>
                                    <strong><?php echo htmlspecialchars($cliente["telefono"] ?: "No registrado"); ?></strong>
                                </div>

                                <div class="cliente-mobile-item">
                                    <small>Email</small>
                                    <strong><?php echo htmlspecialchars($cliente["email"] ?: "No registrado"); ?></strong>
                                </div>
                            </div>

                            <div class="cliente-mobile-actions">
                                <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-dark btn-sm">
                                    Historial
                                </a>

                                <?php if (empty($cliente["id_usuario"])): ?>
                                    <a href="crear_usuario_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>&volver=clientes" class="btn btn-secondary btn-sm">
                                        Crear usuario
                                    </a>
                                <?php endif; ?>

                                <a href="clientes.php?editar=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-primary btn-sm">
                                    Editar
                                </a>

                                <a
                                    href="../controllers/ClientesController.php?accion=eliminar&id=<?php echo $cliente["id_cliente"]; ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Seguro que deseas eliminar este cliente?');"
                                >
                                    Eliminar
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo ($pagina <= 1) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQueryClientes(["pagina" => $pagina - 1]); ?>">Anterior</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?php echo ($pagina === $i) ? "active" : ""; ?>">
                                    <a class="page-link" href="?<?php echo construirQueryClientes(["pagina" => $i]); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo ($pagina >= $totalPaginas) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQueryClientes(["pagina" => $pagina + 1]); ?>">Siguiente</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>