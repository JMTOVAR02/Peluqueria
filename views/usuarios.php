<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Usuario.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para gestionar usuarios");
    exit;
}

$usuarioModel = new Usuario($conexion);

$busqueda = trim($_GET["busqueda"] ?? "");
$rolFiltro = trim($_GET["rol"] ?? "");
$porPagina = (int)($_GET["por_pagina"] ?? 10);
$pagina = (int)($_GET["pagina"] ?? 1);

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
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="mb-4">Nuevo usuario</h2>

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

                        <button type="submit" class="btn btn-dark">Guardar usuario</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="mb-4">Buscar usuarios</h2>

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

                        <div class="col-md-6">
                            <label class="form-label">Rol</label>
                            <select name="rol" class="form-select">
                                <option value="">Todos</option>
                                <option value="admin" <?php echo ($rolFiltro === "admin") ? "selected" : ""; ?>>Admin</option>
                                <option value="cliente" <?php echo ($rolFiltro === "cliente") ? "selected" : ""; ?>>Cliente</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Por página</label>
                            <select name="por_pagina" class="form-select">
                                <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                                <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                                <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                            </select>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Buscar</button>
                            <a href="usuarios.php" class="btn btn-outline-secondary">Limpiar</a>
                        </div>

                        <div class="col-12 pt-2">
                            <div class="text-muted small">
                                <div><strong>Total encontrados:</strong> <?php echo $totalRegistros; ?></div>
                                <div><strong>Página actual:</strong> <?php echo $pagina; ?> de <?php echo $totalPaginas; ?></div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h2 class="mb-4">Listado de usuarios</h2>

            <?php if (empty($usuarios)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron usuarios con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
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
                                                href="../controllers/UsuariosController.php?accion=eliminar&id=<?php echo $usuario["id_usuario"]; ?>"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Seguro que deseas eliminar este usuario?');"
                                            >
                                                Eliminar
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Sesión actual</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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

</body>
</html>