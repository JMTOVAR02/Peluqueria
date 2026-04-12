<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cita.php";
require_once "../models/Empleado.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para acceder a la consulta de citas");
    exit;
}

$citaModel = new Cita($conexion);
$empleadoModel = new Empleado($conexion);

$empleados = $empleadoModel->obtenerActivos();

$fecha = trim($_GET["fecha"] ?? "");
$id_empleado = (int)($_GET["id_empleado"] ?? 0);
$estado = trim($_GET["estado"] ?? "");
$cliente = trim($_GET["cliente"] ?? "");
$orden = strtolower(trim($_GET["orden"] ?? "desc"));
$vista = trim($_GET["vista"] ?? "todas");
$porPagina = (int)($_GET["por_pagina"] ?? 10);
$pagina = (int)($_GET["pagina"] ?? 1);

if (!in_array($orden, ["asc", "desc"], true)) {
    $orden = "desc";
}

if (!in_array($vista, ["todas", "proximas", "pasadas", "inactivas"], true)) {
    $vista = "todas";
}

if (!in_array($porPagina, [10, 15, 20], true)) {
    $porPagina = 10;
}

if ($pagina < 1) {
    $pagina = 1;
}

$filtros = [
    "fecha" => $fecha,
    "id_empleado" => $id_empleado,
    "estado" => $estado,
    "cliente" => $cliente,
    "orden" => $orden,
    "vista" => $vista
];

$totalRegistros = $citaModel->contarConsultaAdmin($filtros);
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}

$offset = ($pagina - 1) * $porPagina;
$citas = $citaModel->obtenerConsultaAdmin($filtros, $porPagina, $offset);

function construirQuery($cambios = []) {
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

function badgeEstado($estado) {
    if ($estado === "pendiente") {
        return '<span class="badge bg-warning text-dark">Pendiente</span>';
    }

    if ($estado === "confirmada") {
        return '<span class="badge bg-success">Confirmada</span>';
    }

    if ($estado === "cancelada") {
        return '<span class="badge bg-danger">Cancelada</span>';
    }

    if ($estado === "eliminada") {
        return '<span class="badge bg-dark">Eliminada</span>';
    }

    return '<span class="badge bg-secondary">' . htmlspecialchars($estado) . '</span>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de citas - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="agenda.php" class="btn btn-outline-light btn-sm">Agenda</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">Consulta de citas</h1>
            <p class="text-muted mb-0">Listado general para búsqueda, control e histórico administrativo.</p>
        </div>
        <div>
            <a href="agenda.php" class="btn btn-dark">Ir a agenda diaria</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?php echo htmlspecialchars($fecha); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Empleado</label>
                    <select name="id_empleado" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($empleados as $empleado): ?>
                            <option value="<?php echo $empleado["id_empleado"]; ?>" <?php echo ($id_empleado === (int)$empleado["id_empleado"]) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($empleado["nombre"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        <option value="pendiente" <?php echo ($estado === "pendiente") ? "selected" : ""; ?>>Pendiente</option>
                        <option value="confirmada" <?php echo ($estado === "confirmada") ? "selected" : ""; ?>>Confirmada</option>
                        <option value="cancelada" <?php echo ($estado === "cancelada") ? "selected" : ""; ?>>Cancelada</option>
                        <option value="eliminada" <?php echo ($estado === "eliminada") ? "selected" : ""; ?>>Eliminada</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Cliente</label>
                    <input type="text" name="cliente" class="form-control" placeholder="Buscar por nombre" value="<?php echo htmlspecialchars($cliente); ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">Orden</label>
                    <select name="orden" class="form-select">
                        <option value="desc" <?php echo ($orden === "desc") ? "selected" : ""; ?>>Más recientes</option>
                        <option value="asc" <?php echo ($orden === "asc") ? "selected" : ""; ?>>Más antiguas</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Por página</label>
                    <select name="por_pagina" class="form-select">
                        <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                        <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                        <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                    </select>
                </div>

                <div class="col-md-10">
                    <label class="form-label d-block">Vista rápida</label>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="?<?php echo construirQuery(["vista" => "todas", "pagina" => 1]); ?>" class="btn <?php echo ($vista === "todas") ? "btn-dark" : "btn-outline-dark"; ?>">Todas</a>
                        <a href="?<?php echo construirQuery(["vista" => "proximas", "pagina" => 1]); ?>" class="btn <?php echo ($vista === "proximas") ? "btn-dark" : "btn-outline-dark"; ?>">Próximas</a>
                        <a href="?<?php echo construirQuery(["vista" => "pasadas", "pagina" => 1]); ?>" class="btn <?php echo ($vista === "pasadas") ? "btn-dark" : "btn-outline-dark"; ?>">Pasadas</a>
                        <a href="?<?php echo construirQuery(["vista" => "inactivas", "pagina" => 1]); ?>" class="btn <?php echo ($vista === "inactivas") ? "btn-dark" : "btn-outline-dark"; ?>">Canceladas / eliminadas</a>
                    </div>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <input type="hidden" name="vista" value="<?php echo htmlspecialchars($vista); ?>">
                    <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                </div>

                <div class="col-12">
                    <a href="consulta_citas.php" class="btn btn-link px-0">Limpiar filtros</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h3 class="mb-0">Resultados</h3>
                <span class="text-muted">Total encontrados: <?php echo $totalRegistros; ?></span>
            </div>

            <?php if (empty($citas)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron citas con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Empleado</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $cita): ?>
                                <tr>
                                    <td><?php echo $cita["id_cita"]; ?></td>
                                    <td><?php echo htmlspecialchars($cita["cliente_nombre"]); ?></td>
                                    <td><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cita["servicio_nombre"]); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo (int)$cita["servicio_duracion"]; ?> min ·
                                            <?php echo number_format((float)$cita["servicio_precio"], 2, ",", "."); ?> €
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cita["fecha"]); ?></td>
                                    <td><?php echo htmlspecialchars(substr($cita["hora"], 0, 5)); ?></td>
                                    <td><?php echo badgeEstado($cita["estado"]); ?></td>
                                    <td class="text-end">
                                        <a href="agenda.php?fecha=<?php echo urlencode($cita["fecha"]); ?>" class="btn btn-sm btn-outline-primary">
                                            Ir al día
                                        </a>
                                        <a href="historial_cliente.php?id=<?php echo $cita["id_cliente"]; ?>" class="btn btn-sm btn-outline-dark">
                                            Historial
                                        </a>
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
                                <a class="page-link" href="?<?php echo construirQuery(["pagina" => $pagina - 1]); ?>">Anterior</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?php echo ($pagina === $i) ? "active" : ""; ?>">
                                    <a class="page-link" href="?<?php echo construirQuery(["pagina" => $i]); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo ($pagina >= $totalPaginas) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQuery(["pagina" => $pagina + 1]); ?>">Siguiente</a>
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