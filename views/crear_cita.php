<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../models/Cita.php";
require_once "../models/Cliente.php";
require_once "../models/Empleado.php";
require_once "../models/Servicio.php";

$citaModel = new Cita($conexion);
$clienteModel = new Cliente($conexion);
$empleadoModel = new Empleado($conexion);
$servicioModel = new Servicio($conexion);

$esAdmin = $_SESSION["rol"] === "admin";
$esCliente = $_SESSION["rol"] === "cliente";

$empleadoPreseleccionado = $_GET["id_empleado"] ?? "";
$fechaPreseleccionada = $_GET["fecha"] ?? "";
$horaPreseleccionada = $_GET["hora"] ?? "";

$valorEmpleado = $citaEditar["id_empleado"] ?? $empleadoPreseleccionado;
$valorFecha = $citaEditar["fecha"] ?? $fechaPreseleccionada;
$valorHora = isset($citaEditar["hora"]) ? substr($citaEditar["hora"], 0, 5) : $horaPreseleccionada;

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
}

$empleados = $empleadoModel->obtenerActivos();
$servicios = $servicioModel->obtenerTodos();

$citaEditar = null;
$clienteDeLaCita = null;

if (isset($_GET["editar"]) && !empty($_GET["editar"])) {
    $citaEditar = $citaModel->obtenerPorId((int)$_GET["editar"]);

    if (!$citaEditar) {
        header("Location: citas.php?error=Cita no encontrada");
        exit;
    }

    if ($esCliente && (int)$citaEditar["id_cliente"] !== (int)$clienteActual["id_cliente"]) {
        header("Location: citas.php?error=No puedes editar una cita que no es tuya");
        exit;
    }

    $clienteDeLaCita = $clienteModel->obtenerPorId((int)$citaEditar["id_cliente"]);
}

$error = $_GET["error"] ?? "";

$nombreCliente = "";
$telefonoCliente = "";
$emailCliente = "";
$idClienteExistente = "";

if ($citaEditar && $clienteDeLaCita) {
    $nombreCliente = $clienteDeLaCita["nombre"] ?? "";
    $telefonoCliente = $clienteDeLaCita["telefono"] ?? "";
    $emailCliente = $clienteDeLaCita["email"] ?? "";
    $idClienteExistente = $clienteDeLaCita["id_cliente"] ?? "";
} elseif ($esCliente && $clienteActual) {
    $nombreCliente = $clienteActual["nombre"] ?? "";
    $telefonoCliente = $clienteActual["telefono"] ?? "";
    $emailCliente = $clienteActual["email"] ?? "";
    $idClienteExistente = $clienteActual["id_cliente"] ?? "";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $citaEditar ? "Editar cita" : "Nueva cita"; ?> - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        .sugerencias-box {
            position: relative;
        }

        .sugerencias-lista {
            position: absolute;
            width: 100%;
            z-index: 1000;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.08);
            margin-top: 0.25rem;
            max-height: 220px;
            overflow-y: auto;
            display: none;
        }

        .sugerencia-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
        }

        .sugerencia-item:last-child {
            border-bottom: none;
        }

        .sugerencia-item:hover {
            background: #f8f9fa;
        }

        .cliente-seleccionado {
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Peluquería App</a>
        <div class="ms-auto d-flex gap-2">
            <a href="citas.php" class="btn btn-outline-light btn-sm">Volver a citas</a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow rounded-4">
                <div class="card-body p-4">
                    <h1 class="mb-4"><?php echo $citaEditar ? "Editar cita" : "Nueva cita"; ?></h1>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <?php if (empty($empleados) || empty($servicios)): ?>
                        <div class="alert alert-warning mb-0">
                            Para crear una cita necesitas tener al menos un empleado activo y un servicio registrados.
                        </div>
                    <?php else: ?>
                        <form action="../controllers/CitasController.php" method="POST" autocomplete="off">
                            <input type="hidden" name="accion" value="<?php echo $citaEditar ? "actualizar" : "crear"; ?>">

                            <?php if ($citaEditar): ?>
                                <input type="hidden" name="id_cita" value="<?php echo $citaEditar["id_cita"]; ?>">
                            <?php endif; ?>

                            <input type="hidden" name="id_cliente_existente" id="id_cliente_existente" value="<?php echo htmlspecialchars($idClienteExistente); ?>">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre y apellidos</label>
                                    <div class="sugerencias-box">
                                        <input
                                            type="text"
                                            name="nombre_cliente"
                                            id="nombre_cliente"
                                            class="form-control"
                                            required
                                            value="<?php echo htmlspecialchars($nombreCliente); ?>"
                                            <?php echo $esCliente ? "readonly" : ""; ?>
                                        >
                                        <div id="sugerencias_clientes" class="sugerencias-lista"></div>
                                    </div>
                                    <div id="cliente_seleccionado_info" class="cliente-seleccionado text-success mt-2"></div>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Teléfono</label>
                                    <input
                                        type="text"
                                        name="telefono_cliente"
                                        id="telefono_cliente"
                                        class="form-control"
                                        value="<?php echo htmlspecialchars($telefonoCliente); ?>"
                                    >
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Correo electrónico</label>
                                    <input
                                        type="email"
                                        name="email_cliente"
                                        id="email_cliente"
                                        class="form-control"
                                        value="<?php echo htmlspecialchars($emailCliente); ?>"
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Empleado</label>
                                    <select name="id_empleado" class="form-select" required>
                                        <option value="">Selecciona un empleado</option>
                                        <?php foreach ($empleados as $empleado): ?>
                                            <option
                                                value="<?php echo $empleado["id_empleado"]; ?>"
                                                <?php echo ($valorEmpleado == $empleado["id_empleado"]) ? "selected" : ""; ?>                                            >
                                                <?php echo htmlspecialchars($empleado["nombre"]); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Servicio</label>
                                    <select name="id_servicio" class="form-select" required>
                                        <option value="">Selecciona un servicio</option>
                                        <?php foreach ($servicios as $servicio): ?>
                                            <option
                                                value="<?php echo $servicio["id_servicio"]; ?>"
                                                <?php echo (($citaEditar["id_servicio"] ?? "") == $servicio["id_servicio"]) ? "selected" : ""; ?>
                                            >
                                                <?php echo htmlspecialchars($servicio["nombre"]); ?> - <?php echo number_format((float)$servicio["precio"], 2, ",", "."); ?> €
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Fecha</label>
                                    <input
                                        type="date"
                                        name="fecha"
                                        class="form-control"
                                        required
                                        value="<?php echo htmlspecialchars($valorFecha); ?>"                                    >
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Hora</label>
                                    <input
                                        type="time"
                                        name="hora"
                                        class="form-control"
                                        required
                                        step="900"
                                        value="<?php echo htmlspecialchars($valorHora); ?>"
                                    >
                                </div>

                                <?php if ($esAdmin): ?>
                                    <div class="col-md-4">
                                        <label class="form-label">Estado</label>
                                        <select name="estado" class="form-select" required>
                                            <option value="pendiente" <?php echo (($citaEditar["estado"] ?? "pendiente") === "pendiente") ? "selected" : ""; ?>>Pendiente</option>
                                            <option value="confirmada" <?php echo (($citaEditar["estado"] ?? "") === "confirmada") ? "selected" : ""; ?>>Confirmada</option>
                                            <option value="cancelada" <?php echo (($citaEditar["estado"] ?? "") === "cancelada") ? "selected" : ""; ?>>Cancelada</option>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <button type="submit" class="btn btn-dark">
                                    <?php echo $citaEditar ? "Actualizar cita" : "Guardar cita"; ?>
                                </button>
                                <a href="citas.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const esCliente = <?php echo $esCliente ? 'true' : 'false'; ?>;
const nombreInput = document.getElementById('nombre_cliente');
const telefonoInput = document.getElementById('telefono_cliente');
const emailInput = document.getElementById('email_cliente');
const idClienteInput = document.getElementById('id_cliente_existente');
const sugerenciasBox = document.getElementById('sugerencias_clientes');
const infoSeleccionado = document.getElementById('cliente_seleccionado_info');

function limpiarSeleccionCliente() {
    if (!esCliente) {
        idClienteInput.value = '';
        infoSeleccionado.textContent = '';
    }
}

function renderSugerencias(clientes) {
    if (!clientes.length) {
        sugerenciasBox.style.display = 'none';
        sugerenciasBox.innerHTML = '';
        return;
    }

    sugerenciasBox.innerHTML = clientes.map(cliente => `
        <div class="sugerencia-item"
             data-id="${cliente.id_cliente}"
             data-nombre="${(cliente.nombre || '').replace(/"/g, '&quot;')}"
             data-telefono="${(cliente.telefono || '').replace(/"/g, '&quot;')}"
             data-email="${(cliente.email || '').replace(/"/g, '&quot;')}">
            <strong>${cliente.nombre || ''}</strong><br>
            <small class="text-muted">
                ${cliente.telefono ? 'Tel: ' + cliente.telefono : 'Sin teléfono'}
                ${cliente.email ? ' · ' + cliente.email : ''}
            </small>
        </div>
    `).join('');

    sugerenciasBox.style.display = 'block';

    document.querySelectorAll('.sugerencia-item').forEach(item => {
        item.addEventListener('click', () => {
            idClienteInput.value = item.dataset.id;
            nombreInput.value = item.dataset.nombre;
            telefonoInput.value = item.dataset.telefono;
            emailInput.value = item.dataset.email;
            infoSeleccionado.textContent = 'Cliente existente seleccionado';
            sugerenciasBox.style.display = 'none';
        });
    });
}

if (nombreInput && !esCliente) {
    nombreInput.addEventListener('input', async () => {
        const valor = nombreInput.value.trim();

        limpiarSeleccionCliente();

        if (valor.length < 2) {
            sugerenciasBox.style.display = 'none';
            sugerenciasBox.innerHTML = '';
            return;
        }

        try {
            const response = await fetch(`../controllers/BuscarClientesController.php?q=${encodeURIComponent(valor)}`);
            const clientes = await response.json();
            renderSugerencias(clientes);
        } catch (error) {
            sugerenciasBox.style.display = 'none';
        }
    });

    document.addEventListener('click', (e) => {
        if (!sugerenciasBox.contains(e.target) && e.target !== nombreInput) {
            sugerenciasBox.style.display = 'none';
        }
    });
}

if (idClienteInput.value) {
    infoSeleccionado.textContent = 'Cliente existente vinculado';
}
</script>

</body>
</html>