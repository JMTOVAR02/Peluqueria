<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: dashboard.php?error=No tienes permisos para consultar citas");
    exit;
}

$busqueda = trim($_GET["busqueda"] ?? "");
$fecha = trim($_GET["fecha"] ?? "");
$idEmpleado = trim($_GET["id_empleado"] ?? "");
$estado = trim($_GET["estado"] ?? "");
$vista = trim($_GET["vista"] ?? "todas");
$orden = trim($_GET["orden"] ?? "desc");
$porPagina = (int)($_GET["por_pagina"] ?? 10);
$pagina = (int)($_GET["pagina"] ?? 1);

if (!in_array($porPagina, [10, 15, 20], true)) {
    $porPagina = 10;
}

if (!in_array($orden, ["asc", "desc"], true)) {
    $orden = "desc";
}

if (!in_array($vista, ["todas", "proximas", "pasadas", "canceladas"], true)) {
    $vista = "todas";
}

if ($pagina < 1) {
    $pagina = 1;
}

$empleadosStmt = $conexion->query("SELECT id_empleado, nombre FROM empleados WHERE activo = 1 ORDER BY nombre ASC");
$empleados = $empleadosStmt->fetchAll(PDO::FETCH_ASSOC);

$where = [];
$params = [];

if ($busqueda !== "") {
    $where[] = "(c.nombre LIKE :busqueda OR c.telefono LIKE :busqueda OR c.email LIKE :busqueda)";
    $params[":busqueda"] = "%" . $busqueda . "%";
}

if ($fecha !== "") {
    $where[] = "ci.fecha = :fecha";
    $params[":fecha"] = $fecha;
}

if ($idEmpleado !== "" && ctype_digit($idEmpleado)) {
    $where[] = "ci.id_empleado = :id_empleado";
    $params[":id_empleado"] = (int)$idEmpleado;
}

if ($estado !== "") {
    $where[] = "ci.estado = :estado";
    $params[":estado"] = $estado;
}

switch ($vista) {
    case "proximas":
        $where[] = "ci.fecha >= CURDATE() AND ci.estado <> 'cancelada'";
        break;
    case "pasadas":
        $where[] = "ci.fecha < CURDATE()";
        break;
    case "canceladas":
        $where[] = "ci.estado = 'cancelada'";
        break;
}

$whereSql = "";
if (!empty($where)) {
    $whereSql = "WHERE " . implode(" AND ", $where);
}

$countSql = "
    SELECT COUNT(*)
    FROM citas ci
    INNER JOIN clientes c ON ci.id_cliente = c.id_cliente
    INNER JOIN empleados e ON ci.id_empleado = e.id_empleado
    INNER JOIN servicios s ON ci.id_servicio = s.id_servicio
    $whereSql
";

$countStmt = $conexion->prepare($countSql);
foreach ($params as $clave => $valor) {
    $countStmt->bindValue($clave, $valor);
}
$countStmt->execute();
$totalRegistros = (int)$countStmt->fetchColumn();

$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}

$offset = ($pagina - 1) * $porPagina;

$sql = "
    SELECT 
        ci.id_cita,
        ci.fecha,
        ci.hora,
        ci.estado,
        c.id_cliente,
        c.nombre AS cliente_nombre,
        c.telefono AS cliente_telefono,
        c.email AS cliente_email,
        e.nombre AS empleado_nombre,
        s.nombre AS servicio_nombre,
        s.duracion,
        s.precio
    FROM citas ci
    INNER JOIN clientes c ON ci.id_cliente = c.id_cliente
    INNER JOIN empleados e ON ci.id_empleado = e.id_empleado
    INNER JOIN servicios s ON ci.id_servicio = s.id_servicio
    $whereSql
    ORDER BY ci.fecha " . strtoupper($orden) . ", ci.hora " . strtoupper($orden) . "
    LIMIT :limit OFFSET :offset
";

$stmt = $conexion->prepare($sql);

foreach ($params as $clave => $valor) {
    if ($clave === ":id_empleado") {
        $stmt->bindValue($clave, $valor, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($clave, $valor);
    }
}

$stmt->bindValue(":limit", $porPagina, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();

$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = $_GET["success"] ?? "";
$error = $_GET["error"] ?? "";

function construirQueryConsulta($cambios = [])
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
    <title>Consulta de citas - Peluquería App</title>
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

        .badge-estado {
            min-width: 100px;
            display: inline-flex;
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
            .app-card .card-body {
                padding: 1.25rem;
            }

            .actions-wrap {
                justify-content: flex-start;
            }

            .table-responsive {
                border-radius: 1rem;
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarConsultaCitas" aria-controls="navbarConsultaCitas" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarConsultaCitas">
            <div class="ms-auto navbar-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-section">
    <h1 class="page-title">Consulta de citas</h1>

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

    <div class="card app-card mb-4">
        <div class="card-body">
            <h2 class="section-title">Filtros de búsqueda</h2>

            <form method="GET" class="row g-3">
                <div class="col-12 col-lg-4">
                    <label class="form-label">Cliente, teléfono o correo</label>
                    <input
                        type="text"
                        name="busqueda"
                        class="form-control"
                        placeholder="Ej: Sofía, 333222222 o correo@gmail.com"
                        value="<?php echo htmlspecialchars($busqueda); ?>"
                    >
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Fecha</label>
                    <input
                        type="date"
                        name="fecha"
                        class="form-control"
                        value="<?php echo htmlspecialchars($fecha); ?>"
                    >
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Empleado</label>
                    <select name="id_empleado" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($empleados as $empleado): ?>
                            <option value="<?php echo $empleado["id_empleado"]; ?>" <?php echo ($idEmpleado !== "" && (int)$idEmpleado === (int)$empleado["id_empleado"]) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($empleado["nombre"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        <option value="pendiente" <?php echo ($estado === "pendiente") ? "selected" : ""; ?>>Pendiente</option>
                        <option value="confirmada" <?php echo ($estado === "confirmada") ? "selected" : ""; ?>>Confirmada</option>
                        <option value="cancelada" <?php echo ($estado === "cancelada") ? "selected" : ""; ?>>Cancelada</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Vista</label>
                    <select name="vista" class="form-select">
                        <option value="todas" <?php echo ($vista === "todas") ? "selected" : ""; ?>>Todas</option>
                        <option value="proximas" <?php echo ($vista === "proximas") ? "selected" : ""; ?>>Próximas</option>
                        <option value="pasadas" <?php echo ($vista === "pasadas") ? "selected" : ""; ?>>Pasadas</option>
                        <option value="canceladas" <?php echo ($vista === "canceladas") ? "selected" : ""; ?>>Canceladas</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Orden</label>
                    <select name="orden" class="form-select">
                        <option value="desc" <?php echo ($orden === "desc") ? "selected" : ""; ?>>Más recientes</option>
                        <option value="asc" <?php echo ($orden === "asc") ? "selected" : ""; ?>>Más antiguas</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label">Por página</label>
                    <select name="por_pagina" class="form-select">
                        <option value="10" <?php echo ($porPagina === 10) ? "selected" : ""; ?>>10</option>
                        <option value="15" <?php echo ($porPagina === 15) ? "selected" : ""; ?>>15</option>
                        <option value="20" <?php echo ($porPagina === 20) ? "selected" : ""; ?>>20</option>
                    </select>
                </div>

                <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                    <a href="consulta_citas.php" class="btn btn-outline-secondary">Limpiar</a>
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

    <div class="card app-card">
        <div class="card-body">
            <h2 class="section-title">Listado de citas</h2>

            <?php if (empty($citas)): ?>
                <div class="alert alert-info mb-0">
                    No se encontraron citas con los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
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
                                <tr>
                                    <td><?php echo $cita["id_cita"]; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cita["cliente_nombre"]); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($cita["cliente_telefono"] ?? ""); ?>
                                            <?php if (!empty($cita["cliente_email"])): ?>
                                                · <?php echo htmlspecialchars($cita["cliente_email"]); ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cita["empleado_nombre"]); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cita["servicio_nombre"]); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo (int)$cita["duracion"]; ?> min · <?php echo number_format((float)$cita["precio"], 2, ",", "."); ?> €
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cita["fecha"]); ?></td>
                                    <td><?php echo htmlspecialchars(substr($cita["hora"], 0, 5)); ?></td>
                                    <td>
                                        <?php if ($cita["estado"] === "pendiente"): ?>
                                            <span class="badge bg-warning text-dark badge-estado">Pendiente</span>
                                        <?php elseif ($cita["estado"] === "confirmada"): ?>
                                            <span class="badge bg-success badge-estado">Confirmada</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger badge-estado">Cancelada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-md-end">
                                        <div class="actions-wrap">
                                            <a href="agenda.php?fecha=<?php echo urlencode($cita["fecha"]); ?>" class="btn btn-sm btn-dark">
                                                Ir a agenda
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
                                <a class="page-link" href="?<?php echo construirQueryConsulta(["pagina" => $pagina - 1]); ?>">Anterior</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?php echo ($pagina === $i) ? "active" : ""; ?>">
                                    <a class="page-link" href="?<?php echo construirQueryConsulta(["pagina" => $i]); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo ($pagina >= $totalPaginas) ? "disabled" : ""; ?>">
                                <a class="page-link" href="?<?php echo construirQueryConsulta(["pagina" => $pagina + 1]); ?>">Siguiente</a>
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