<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Cita.php";
require_once __DIR__ . "/../models/Cliente.php";

$citaModel = new Cita($conexion);
$clienteModel = new Cliente($conexion);

$esAdmin = $_SESSION["rol"] === "admin";
$esCliente = $_SESSION["rol"] === "cliente";

if (!$esAdmin && !$esCliente) {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a citas");
    exit;
}

$clienteActual = null;

if ($esCliente) {
    $clienteActual = $clienteModel->obtenerPorUsuario((int)$_SESSION["id_usuario"]);

    if (!$clienteActual) {
        header("Location: ../views/dashboard.php?error=Tu usuario no está vinculado a un cliente");
        exit;
    }
}

function redireccionar($origin, $fechaRetorno, $tipo, $mensaje, $idCita = null) {
    if ($origin === "agenda") {
        $fecha = $fechaRetorno ?: date("Y-m-d");
        header("Location: ../views/agenda.php?fecha=" . urlencode($fecha) . "&" . $tipo . "=" . urlencode($mensaje));
        exit;
    }

    if ($tipo === "success") {
        header("Location: ../views/citas.php?success=" . urlencode($mensaje));
        exit;
    }

    if ($idCita) {
        header("Location: ../views/crear_cita.php?editar=" . $idCita . "&error=" . urlencode($mensaje));
        exit;
    }

    header("Location: ../views/crear_cita.php?error=" . urlencode($mensaje));
    exit;
}

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";
$origin = $_POST["origin"] ?? $_GET["origin"] ?? "";
$fechaRetorno = $_POST["fecha_retorno"] ?? $_GET["fecha"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idClienteExistente = trim($_POST["id_cliente_existente"] ?? "");
    $nombreCliente = trim($_POST["nombre_cliente"] ?? "");
    $telefonoCliente = trim($_POST["telefono_cliente"] ?? "");
    $emailCliente = trim($_POST["email_cliente"] ?? "");

    $id_empleado = trim($_POST["id_empleado"] ?? "");
    $id_servicio = trim($_POST["id_servicio"] ?? "");
    $fecha = trim($_POST["fecha"] ?? "");
    $hora = trim($_POST["hora"] ?? "");
    $estado = $esAdmin
        ? trim($_POST["estado"] ?? "pendiente")
        : "pendiente";

    if ($hora !== "") {
        $minutos = (int)substr($hora, 3, 2);
        if (!in_array($minutos, [0, 15, 30, 45], true)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La hora debe estar en intervalos de 15 minutos");
        }
    }

    if ($esCliente) {
        $id_cliente = (int)$clienteActual["id_cliente"];

        $clienteModel->actualizar(
            $id_cliente,
            $clienteActual["nombre"],
            $telefonoCliente,
            $emailCliente
        );
    } else {
        if ($nombreCliente === "") {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "El nombre y apellidos del cliente son obligatorios");
        }

        if ($idClienteExistente !== "") {
            $clienteExistente = $clienteModel->obtenerPorId((int)$idClienteExistente);

            if (!$clienteExistente) {
                redireccionar($origin, $fechaRetorno ?: $fecha, "error", "El cliente seleccionado no existe");
            }

            $clienteModel->actualizar(
                (int)$clienteExistente["id_cliente"],
                $nombreCliente,
                $telefonoCliente,
                $emailCliente
            );

            $id_cliente = (int)$clienteExistente["id_cliente"];
        } else {
            $cliente = $clienteModel->obtenerOCrearPorDatos($nombreCliente, $telefonoCliente, $emailCliente);

            if (!$cliente) {
                redireccionar($origin, $fechaRetorno ?: $fecha, "error", "No se pudo crear o recuperar el cliente");
            }

            $id_cliente = (int)$cliente["id_cliente"];
        }
    }

    if ($accion === "crear") {
        if ($id_empleado === "" || $id_servicio === "" || $fecha === "" || $hora === "") {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Todos los campos obligatorios deben estar completos");
        }

        $duracionServicio = $citaModel->obtenerDuracionServicio((int)$id_servicio);

        if ($duracionServicio <= 0) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La duración del servicio no es válida");
        }

        if (!$citaModel->empleadoTrabajaEnHorario((int)$id_empleado, $fecha, $hora, $duracionServicio)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La cita está fuera del horario asignado al empleado o invade la pausa");
        }

        if ($citaModel->existeSolapamientoCita((int)$id_empleado, $fecha, $hora, $duracionServicio)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Ese empleado ya tiene otra cita que se solapa en esa franja");
        }

        if ($citaModel->crear($id_cliente, (int)$id_empleado, (int)$id_servicio, $fecha, $hora, $estado)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "success", "Cita creada correctamente");
        } else {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "No se pudo crear la cita");
        }
    }

    if ($accion === "actualizar") {
        $id_cita = trim($_POST["id_cita"] ?? "");

        if ($id_cita === "" || $id_empleado === "" || $id_servicio === "" || $fecha === "" || $hora === "") {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Todos los campos obligatorios deben estar completos");
        }

        $citaExistente = $citaModel->obtenerPorId((int)$id_cita);

        if (!$citaExistente) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Cita no encontrada");
        }

        if ($esCliente && (int)$citaExistente["id_cliente"] !== (int)$clienteActual["id_cliente"]) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "No puedes modificar una cita que no es tuya");
        }

        $duracionServicio = $citaModel->obtenerDuracionServicio((int)$id_servicio);

        if ($duracionServicio <= 0) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La duración del servicio no es válida", (int)$id_cita);
        }

        if (!$citaModel->empleadoTrabajaEnHorario((int)$id_empleado, $fecha, $hora, $duracionServicio)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La cita está fuera del horario asignado al empleado o invade la pausa", (int)$id_cita);
        }

        if ($citaModel->existeSolapamientoCita((int)$id_empleado, $fecha, $hora, $duracionServicio, (int)$id_cita)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Ese empleado ya tiene otra cita que se solapa en esa franja", (int)$id_cita);
        }

        if ($esCliente) {
            $estado = $citaExistente["estado"];
        }

        if ($citaModel->actualizar((int)$id_cita, $id_cliente, (int)$id_empleado, (int)$id_servicio, $fecha, $hora, $estado)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "success", "Cita actualizada correctamente");
        } else {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "No se pudo actualizar la cita", (int)$id_cita);
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "") {
        redireccionar($origin, $fechaRetorno, "error", "Cita no válida");
    }

    if ($esCliente) {
        $citaExistente = $citaModel->obtenerPorId((int)$id);

        if (!$citaExistente || (int)$citaExistente["id_cliente"] !== (int)$clienteActual["id_cliente"]) {
            redireccionar($origin, $fechaRetorno, "error", "No puedes eliminar una cita que no es tuya");
        }
    }

    if ($citaModel->eliminar((int)$id)) {
        redireccionar($origin, $fechaRetorno, "success", "Cita eliminada correctamente");
    } else {
        redireccionar($origin, $fechaRetorno, "error", "No se pudo eliminar la cita");
    }
}

header("Location: ../views/agenda.php?fecha=" . urlencode($fechaRetorno ?: date("Y-m-d")));
exit;
?>