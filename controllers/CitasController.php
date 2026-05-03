<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Cita.php";
require_once __DIR__ . "/../models/Cliente.php";

$citaModel = new Cita($conexion);
$clienteModel = new Cliente($conexion);

$esAdmin = ($_SESSION["rol"] ?? "") === "admin";
$esCliente = ($_SESSION["rol"] ?? "") === "cliente";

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

function redireccionar($origin, $fechaRetorno, $tipo, $mensaje, $idCita = null)
{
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
        header("Location: ../views/crear_cita.php?editar=" . (int)$idCita . "&error=" . urlencode($mensaje));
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
    $estado = $esAdmin ? trim($_POST["estado"] ?? "pendiente") : "pendiente";

    if (!in_array($accion, ["crear", "actualizar"], true)) {
        redireccionar($origin, $fechaRetorno, "error", "Acción no válida");
    }

    if ($id_empleado === "" || $id_servicio === "" || $fecha === "" || $hora === "") {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Todos los campos obligatorios deben estar completos");
    }

    if (!ctype_digit((string)$id_empleado) || !ctype_digit((string)$id_servicio)) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Empleado o servicio no válidos");
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La fecha no es válida");
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La hora no es válida");
    }

    $minutos = (int)substr($hora, 3, 2);
    if (!in_array($minutos, [0, 15, 30, 45], true)) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La hora debe estar en intervalos de 15 minutos");
    }

    if ($emailCliente !== "" && !filter_var($emailCliente, FILTER_VALIDATE_EMAIL)) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "El correo electrónico del cliente no es válido");
    }

    $id_cita = null;
    $citaExistente = null;

    if ($accion === "actualizar") {
        $id_cita = trim($_POST["id_cita"] ?? "");

        if ($id_cita === "" || !ctype_digit((string)$id_cita)) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Cita no válida");
        }

        $citaExistente = $citaModel->obtenerPorId((int)$id_cita);

        if (!$citaExistente) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "Cita no encontrada");
        }

        if ($esCliente && (int)$citaExistente["id_cliente"] !== (int)$clienteActual["id_cliente"]) {
            redireccionar($origin, $fechaRetorno ?: $fecha, "error", "No puedes modificar una cita que no es tuya");
        }

        $timestampCitaExistente = strtotime($citaExistente["fecha"] . " " . substr($citaExistente["hora"], 0, 5));

        if ($timestampCitaExistente < time()) {
            redireccionar(
                $origin,
                $fechaRetorno ?: $citaExistente["fecha"],
                "error",
                "No se puede editar una cita pasada",
                (int)$id_cita
            );
        }
    }

    $duracionServicio = $citaModel->obtenerDuracionServicio((int)$id_servicio);

    if ($duracionServicio <= 0) {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "La duración del servicio no es válida", $id_cita ? (int)$id_cita : null);
    }

    if (!$citaModel->empleadoTrabajaEnHorario((int)$id_empleado, $fecha, $hora, $duracionServicio)) {
        redireccionar(
            $origin,
            $fechaRetorno ?: $fecha,
            "error",
            "La cita está fuera del horario asignado al empleado o invade la pausa",
            $id_cita ? (int)$id_cita : null
        );
    }

    if ($citaModel->existeSolapamientoCita((int)$id_empleado, $fecha, $hora, $duracionServicio, $id_cita ? (int)$id_cita : null)) {
        redireccionar(
            $origin,
            $fechaRetorno ?: $fecha,
            "error",
            "Ese empleado ya tiene otra cita que se solapa en esa franja",
            $id_cita ? (int)$id_cita : null
        );
    }

    if ($esAdmin && $nombreCliente === "") {
        redireccionar($origin, $fechaRetorno ?: $fecha, "error", "El nombre y apellidos del cliente son obligatorios", $id_cita ? (int)$id_cita : null);
    }

    try {
        $conexion->beginTransaction();

        if ($esCliente) {
            $id_cliente = (int)$clienteActual["id_cliente"];

            $clienteActualizado = $clienteModel->actualizar(
                $id_cliente,
                $clienteActual["nombre"],
                $telefonoCliente,
                $emailCliente
            );

            if (!$clienteActualizado) {
                throw new Exception("No se pudieron actualizar los datos del cliente");
            }
        } else {
            if ($idClienteExistente !== "") {
                if (!ctype_digit((string)$idClienteExistente)) {
                    throw new Exception("El cliente seleccionado no es válido");
                }

                $clienteExistente = $clienteModel->obtenerPorId((int)$idClienteExistente);

                if (!$clienteExistente) {
                    throw new Exception("El cliente seleccionado no existe");
                }

                $clienteActualizado = $clienteModel->actualizar(
                    (int)$clienteExistente["id_cliente"],
                    $nombreCliente,
                    $telefonoCliente,
                    $emailCliente
                );

                if (!$clienteActualizado) {
                    throw new Exception("No se pudo actualizar el cliente");
                }

                $id_cliente = (int)$clienteExistente["id_cliente"];
            } else {
                $cliente = $clienteModel->obtenerOCrearPorDatos($nombreCliente, $telefonoCliente, $emailCliente);

                if (!$cliente) {
                    throw new Exception("No se pudo crear o recuperar el cliente");
                }

                $id_cliente = (int)$cliente["id_cliente"];
            }
        }

        if ($accion === "crear") {
            $creada = $citaModel->crear(
                $id_cliente,
                (int)$id_empleado,
                (int)$id_servicio,
                $fecha,
                $hora,
                $estado
            );

            if (!$creada) {
                throw new Exception("No se pudo crear la cita");
            }

            $conexion->commit();
            redireccionar($origin, $fechaRetorno ?: $fecha, "success", "Cita creada correctamente");
        }

        if ($esCliente && $citaExistente) {
            $estado = $citaExistente["estado"];
        }

        $actualizada = $citaModel->actualizar(
            (int)$id_cita,
            $id_cliente,
            (int)$id_empleado,
            (int)$id_servicio,
            $fecha,
            $hora,
            $estado
        );

        if (!$actualizada) {
            throw new Exception("No se pudo actualizar la cita");
        }

        $conexion->commit();
        redireccionar($origin, $fechaRetorno ?: $fecha, "success", "Cita actualizada correctamente");
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        redireccionar(
            $origin,
            $fechaRetorno ?: $fecha,
            "error",
            $e->getMessage(),
            $id_cita ? (int)$id_cita : null
        );
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "" || !ctype_digit((string)$id)) {
        redireccionar($origin, $fechaRetorno, "error", "Cita no válida");
    }

    $citaExistente = $citaModel->obtenerPorId((int)$id);

    if (!$citaExistente) {
        redireccionar($origin, $fechaRetorno, "error", "Cita no encontrada");
    }

    if ($esCliente && (int)$citaExistente["id_cliente"] !== (int)$clienteActual["id_cliente"]) {
        redireccionar($origin, $fechaRetorno, "error", "No puedes eliminar una cita que no es tuya");
    }

    $timestampCitaExistente = strtotime($citaExistente["fecha"] . " " . substr($citaExistente["hora"], 0, 5));

    if ($timestampCitaExistente < time()) {
        redireccionar(
            $origin,
            $fechaRetorno ?: $citaExistente["fecha"],
            "error",
            "No se puede eliminar una cita pasada"
        );
    }

    if ($citaModel->eliminar((int)$id)) {
        redireccionar($origin, $fechaRetorno, "success", "Cita eliminada correctamente");
    } else {
        redireccionar($origin, $fechaRetorno, "error", "No se pudo eliminar la cita");
    }
}

header("Location: ../views/agenda.php?fecha=" . urlencode($fechaRetorno ?: date("Y-m-d")));
exit;