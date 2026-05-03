<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Usuario.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar usuarios");
    exit;
}

$usuarioModel = new Usuario($conexion);

function obtenerUsuarioPorIdVista($conexion, $idUsuario)
{
    $sql = "SELECT * FROM usuarios WHERE id_usuario = :id_usuario LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":id_usuario", $idUsuario, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$busqueda = trim($_GET["busqueda"] ?? "");
$rolFiltro = trim($_GET["rol"] ?? "");
$porPagina = (int)($_GET["por_pagina"] ?? 10);
$pagina = (int)($_GET["pagina"] ?? 1);
$idUsuarioEditar = (int)($_GET["editar"] ?? 0);
$idUsuarioPassword = (int)($_GET["password"] ?? 0);

if (!in_array($porPagina, [10, 15, 20], true)) {
    $porPagina = 10;
}

if ($pagina < 1) {
    $pagina = 1;
}

$totalRegistros = $usuarioModel->contarFiltrados($busqueda, $rolFiltro);
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}

$offset = ($pagina - 1) * $porPagina;
$usuarios = $usuarioModel->obtenerPaginados($busqueda, $rolFiltro, $porPagina, $offset);

$usuarioEditar = null;
if ($idUsuarioEditar > 0) {
    $usuarioEditar = obtenerUsuarioPorIdVista($conexion, $idUsuarioEditar);
}

$usuarioPassword = null;
if ($idUsuarioPassword > 0) {
    $usuarioPassword = obtenerUsuarioPorIdVista($conexion, $idUsuarioPassword);
}

$modoEdicion = ($usuarioEditar !== null || $usuarioPassword !== null);

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

function construirQueryUsuarios($cambios = [])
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
    <title>Gestión de usuarios - Peluquería App</title>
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

        .search-stats {
            color: #6c757d;
            font-size: .95rem;
        }

        .actions-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            justify-content: flex-end;
        }

        .mobile-usuarios {
            display: none;
        }

        .usuario-mobile-card {
            border: 1px solid #e9ecef;
            border-radius: 1rem;
            padding: 1rem;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .usuario-mobile-top {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: .75rem;
            margin-bottom: .75rem;
        }

        .usuario-mobile-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: .2rem;
        }

        .usuario-mobile-sub {
            color: #6c757d;
            font-size: .95rem;
            word-break: break-word;
        }

        .usuario-mobile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: .75rem;
            margin-top: .75rem;
            margin-bottom: 1rem;
        }

        .usuario-mobile-item small {
            display: block;
            color: #6c757d;
            margin-bottom: .2rem;
        }

        .usuario-mobile-actions {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .usuario-mobile-actions .btn {
            width: 100%;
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

            .actions-wrap {
                justify-content: flex-start;
            }

            .table-responsive {
                border-radius: 1rem;
            }

            .desktop-usuarios {
                display: none;
            }

            .mobile-usuarios {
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarUsuarios" aria-controls="navbarUsuarios" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarUsuarios">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Gestión de usuarios</h1>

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

    <?php if (!$modoEdicion): ?>
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-7">
                <div class="card app-card h-100">
                    <div class="card-body">
                        <h2 class="section-title">Nuevo usuario</h2>

                        <form action="../controllers/UsuariosController.php" method="POST">
                            <input type="hidden" name="accion" value="crear">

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
                                <input type="password" name="password" class="form-control" required minlength="6">
                                <small class="text-muted">Mínimo 6 caracteres.</small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Rol</label>
                                <select name="rol" class="form-select" required>
                                    <option value="cliente">Cliente</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-dark w-100">Guardar usuario</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card app-card h-100">
                    <div class="card-body">
                        <h2 class="section-title">Buscar usuarios</h2>

                        <form method="GET" class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Buscar por nombre o correo</label>
                                <input
                                    type="text"
                                    name="busqueda"
                                    class="form-control"
                                    placeholder="Ej: marga o correo@gmail.com"
                                    value="<?php echo htmlspecialchars($busqueda); ?>"
                                >
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="form-label">Rol</label>
                                <select name="rol" class="form-select">
                                    <option value="">Todos</option>
                                    <option value="admin" <?php echo ($rolFiltro === "admin") ? "selected" : ""; ?>>Admin</option>
                                    <option value="cliente" <?php echo ($rolFiltro === "cliente") ? "selected" : ""; ?>>Cliente</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="form-label">Por página</label>
                                <select name="por_pagina" class="form-select">
                                    <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                                    <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                                    <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                                </select>
                            </div>

                            <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-primary">Buscar</button>
                                <a href="usuarios.php" class="btn btn-outline-secondary">Limpiar</a>
                            </div>

                            <div class="col-12 pt-2">
                                <div class="search-stats">
                                    <div><strong>Total encontrados:</strong> <?php echo $totalRegistros; ?></div>
                                    <div><strong>Página actual:</strong> <?php echo $pagina; ?> de <?php echo $totalPaginas; ?></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($modoEdicion): ?>
        <div class="mb-4">
            <a href="usuarios.php" class="btn btn-outline-secondary">← Volver a gestión normal</a>
        </div>
    <?php endif; ?>

    <?php if ($usuarioEditar): ?>
        <div class="card app-card mb-4">
            <div class="card-body">
                <h2 class="section-title">Editar datos del usuario</h2>
                <p class="mb-3">
                    <strong>Usuario actual:</strong> <?php echo htmlspecialchars($usuarioEditar["nombre"]); ?>
                    <br>
                    <strong>Email actual:</strong> <?php echo htmlspecialchars($usuarioEditar["email"]); ?>
                </p>

                <form action="../controllers/UsuariosController.php" method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="actualizar_datos">
                    <input type="hidden" name="id_usuario" value="<?php echo (int)$usuarioEditar["id_usuario"]; ?>">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Nombre</label>
                        <input
                            type="text"
                            name="nombre"
                            class="form-control"
                            required
                            value="<?php echo htmlspecialchars($usuarioEditar["nombre"]); ?>"
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Correo electrónico</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            required
                            value="<?php echo htmlspecialchars($usuarioEditar["email"]); ?>"
                        >
                    </div>

                    <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn btn-dark">Guardar cambios</button>
                        <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($usuarioPassword): ?>
        <div class="card app-card mb-4">
            <div class="card-body">
                <h2 class="section-title">Cambiar contraseña</h2>
                <p class="mb-3">
                    <strong>Usuario:</strong> <?php echo htmlspecialchars($usuarioPassword["nombre"]); ?>
                    <br>
                    <strong>Email:</strong> <?php echo htmlspecialchars($usuarioPassword["email"]); ?>
                </p>

                <form action="../controllers/UsuariosController.php" method="POST" class="row g-3">
                    <input type="hidden" name="accion" value="actualizar_password">
                    <input type="hidden" name="id_usuario" value="<?php echo (int)$usuarioPassword["id_usuario"]; ?>">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Nueva contraseña</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Confirmar contraseña</label>
                        <input type="password" name="confirmar_password" class="form-control" required minlength="6">
                    </div>

                    <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn btn-dark">Guardar nueva contraseña</button>
                        <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card app-card">
        <div class="card-body">
            <h2 class="section-title">Listado de usuarios</h2>

            <?php if (empty($usuarios)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron usuarios con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="desktop-usuarios">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Fecha</th>
                                    <th class="text-md-end">Acciones</th>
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
                                        <td class="text-md-end">
                                            <div class="actions-wrap">
                                                <a href="usuarios.php?editar=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-sm btn-primary">
                                                    Editar datos
                                                </a>

                                                <a href="usuarios.php?password=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-sm btn-warning">
                                                    Contraseña
                                                </a>

                                                <?php if ((int)$usuario["id_usuario"] !== (int)$_SESSION["id_usuario"]): ?>
                                                    <a
                                                        href="../controllers/UsuariosController.php?accion=eliminar&id=<?php echo $usuario["id_usuario"]; ?>"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('¿Seguro que deseas eliminar este usuario?');"
                                                    >
                                                        Eliminar
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Sesión actual</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mobile-usuarios">
                    <?php foreach ($usuarios as $usuario): ?>
                        <div class="usuario-mobile-card">
                            <div class="usuario-mobile-top">
                                <div>
                                    <div class="usuario-mobile-title">
                                        <?php echo htmlspecialchars($usuario["nombre"]); ?>
                                    </div>
                                    <div class="usuario-mobile-sub">
                                        <?php echo htmlspecialchars($usuario["email"]); ?>
                                    </div>
                                </div>

                                <div>
                                    <?php if ($usuario["rol"] === "admin"): ?>
                                        <span class="badge bg-dark">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Cliente</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="usuario-mobile-grid">
                                <div class="usuario-mobile-item">
                                    <small>ID</small>
                                    <strong><?php echo $usuario["id_usuario"]; ?></strong>
                                </div>

                                <div class="usuario-mobile-item">
                                    <small>Fecha</small>
                                    <strong><?php echo htmlspecialchars($usuario["fecha_creacion"]); ?></strong>
                                </div>
                            </div>

                            <div class="usuario-mobile-actions">
                                <a href="usuarios.php?editar=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-primary btn-sm">
                                    Editar datos
                                </a>

                                <a href="usuarios.php?password=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-warning btn-sm">
                                    Contraseña
                                </a>

                                <?php if ((int)$usuario["id_usuario"] !== (int)$_SESSION["id_usuario"]): ?>
                                    <a
                                        href="../controllers/UsuariosController.php?accion=eliminar&id=<?php echo $usuario["id_usuario"]; ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('¿Seguro que deseas eliminar este usuario?');"
                                    >
                                        Eliminar
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Sesión actual</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo ($pagina <= 1) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQueryUsuarios(["pagina" => $pagina - 1]); ?>">Anterior</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?php echo ($pagina === $i) ? "active" : ""; ?>">
                                    <a class="page-link" href="?<?php echo construirQueryUsuarios(["pagina" => $i]); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo ($pagina >= $totalPaginas) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQueryUsuarios(["pagina" => $pagina + 1]); ?>">Siguiente</a>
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