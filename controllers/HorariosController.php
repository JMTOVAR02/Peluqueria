<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Horario.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a horarios");
    exit;
}

$horarioModel = new Horario($conexion);
$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_empleado = trim($_POST["id_empleado"] ?? "");
    $dia_semana = trim($_POST["dia_semana"] ?? "");
    $hora_inicio = trim($_POST["hora_inicio"] ?? "");
    $hora_fin = trim($_POST["hora_fin"] ?? "");
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($id_empleado === "" || $dia_semana === "" || $hora_inicio === "" || $hora_fin === "") {
        header("Location: ../views/horarios.php?error=Todos los campos son obligatorios");
        exit;
    }

    if ($hora_inicio >= $hora_fin) {
        header("Location: ../views/horarios.php?error=La hora de inicio debe ser menor que la hora de fin");
        exit;
    }

    if ($accion === "crear") {
        if ($horarioModel->existeSolapamiento((int)$id_empleado, $dia_semana, $hora_inicio, $hora_fin)) {
            header("Location: ../views/horarios.php?error=Ese horario se solapa con otro ya existente para el empleado");
            exit;
        }

        if ($horarioModel->crear((int)$id_empleado, $dia_semana, $hora_inicio, $hora_fin, $activo)) {
            header("Location: ../views/horarios.php?success=Horario creado correctamente");
            exit;
        } else {
            header("Location: ../views/horarios.php?error=No se pudo crear el horario");
            exit;
        }
    }

    if ($accion === "actualizar") {
        $id_horario = trim($_POST["id_horario"] ?? "");

        if ($id_horario === "") {
            header("Location: ../views/horarios.php?error=Horario no válido");
            exit;
        }

        if ($horarioModel->existeSolapamiento((int)$id_empleado, $dia_semana, $hora_inicio, $hora_fin, (int)$id_horario)) {
            header("Location: ../views/horarios.php?error=Ese horario se solapa con otro ya existente para el empleado");
            exit;
        }

        if ($horarioModel->actualizar((int)$id_horario, (int)$id_empleado, $dia_semana, $hora_inicio, $hora_fin, $activo)) {
            header("Location: ../views/horarios.php?success=Horario actualizado correctamente");
            exit;
        } else {
            header("Location: ../views/horarios.php?error=No se pudo actualizar el horario");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "") {
        header("Location: ../views/horarios.php?error=Horario no válido");
        exit;
    }

    if ($horarioModel->eliminar((int)$id)) {
        header("Location: ../views/horarios.php?success=Horario eliminado correctamente");
        exit;
    } else {
        header("Location: ../views/horarios.php?error=No se pudo eliminar el horario");
        exit;
    }
}

header("Location: ../views/horarios.php");
exit;
?>