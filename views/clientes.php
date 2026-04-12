<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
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
    <h1 class="mb-4">Gestión de clientes</h1>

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
                    <h2 class="mb-4">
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

                        <div class="d-flex gap-2">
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

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="mb-4">Buscar clientes</h2>

                    <form method="GET" class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Buscar por nombre, teléfono o correo</label>
                            <input
                                type="text"
                                name="busqueda"
                                class="form-control"
                                placeholder="Ej: Sofía, 333222222, correo@gmail.com"
                                value="<?php echo htmlspecialchars($busqueda); ?>"
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Por página</label>
                            <select name="por_pagina" class="form-select">
                                <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                                <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                                <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                        </div>

                        <div class="col-12">
                            <a href="clientes.php" class="btn btn-link px-0">Limpiar búsqueda</a>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="text-muted small">
                        <div><strong>Total encontrados:</strong> <?php echo $totalRegistros; ?></div>
                        <div><strong>Página actual:</strong> <?php echo $pagina; ?> de <?php echo $totalPaginas; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h2 class="mb-4">Listado de clientes</h2>

            <?php if (empty($clientes)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron clientes con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes as $cliente): ?>
                                <tr>
                                    <td><?php echo $cliente["id_cliente"]; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cliente["nombre"]); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cliente["telefono"]); ?></td>
                                    <td><?php echo htmlspecialchars($cliente["email"]); ?></td>
                                    <td class="text-end">
                                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                                            <a href="historial_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>" class="btn btn-sm btn-dark">
                                                Historial
                                            </a>

                                            <?php if (empty($cliente["id_usuario"])): ?>
                                                <a href="crear_usuario_cliente.php?id=<?php echo $cliente["id_cliente"]; ?>&volver=clientes" class="btn btn-sm btn-secondary">
                                                    Crear usuario
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-success d-flex align-items-center">Ya tiene usuario</span>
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

</body>
</html>