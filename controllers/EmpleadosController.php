<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Empleado.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a empleados");
    exit;
}

$empleadoModel = new Empleado($conexion);

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $especialidad = trim($_POST["especialidad"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($accion === "crear") {
        if ($nombre === "") {
            header("Location: ../views/empleados.php?error=El nombre del empleado es obligatorio");
            exit;
        }

        if ($empleadoModel->crear($nombre, $especialidad, $telefono, $activo)) {
            header("Location: ../views/empleados.php?success=Empleado creado correctamente");
            exit;
        } else {
            header("Location: ../views/empleados.php?error=No se pudo crear el empleado");
            exit;
        }
    }

    if ($accion === "actualizar") {
        $id = $_POST["id_empleado"] ?? "";

        if ($id === "" || $nombre === "") {
            header("Location: ../views/empleados.php?error=Los campos obligatorios no están completos");
            exit;
        }

        if ($empleadoModel->actualizar((int)$id, $nombre, $especialidad, $telefono, $activo)) {
            header("Location: ../views/empleados.php?success=Empleado actualizado correctamente");
            exit;
        } else {
            header("Location: ../views/empleados.php?error=No se pudo actualizar el empleado");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "") {
        header("Location: ../views/empleados.php?error=Empleado no válido");
        exit;
    }

    if ($empleadoModel->eliminar((int)$id)) {
        header("Location: ../views/empleados.php?success=Empleado eliminado correctamente");
        exit;
    } else {
        header("Location: ../views/empleados.php?error=No se pudo eliminar el empleado");
        exit;
    }
}

header("Location: ../views/empleados.php");
exit;
?>