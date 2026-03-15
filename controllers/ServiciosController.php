<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Servicio.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a servicios");
    exit;
}

$servicioModel = new Servicio($conexion);

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $duracion = trim($_POST["duracion"] ?? "");
    $precio = trim($_POST["precio"] ?? "");

    if ($accion === "crear") {
        if ($nombre === "" || $duracion === "" || $precio === "") {
            header("Location: ../views/servicios.php?error=Los campos nombre, duración y precio son obligatorios");
            exit;
        }

        if ($servicioModel->crear($nombre, $descripcion, (int)$duracion, $precio)) {
            header("Location: ../views/servicios.php?success=Servicio creado correctamente");
            exit;
        } else {
            header("Location: ../views/servicios.php?error=No se pudo crear el servicio");
            exit;
        }
    }

    if ($accion === "actualizar") {
        $id = $_POST["id_servicio"] ?? "";

        if ($id === "" || $nombre === "" || $duracion === "" || $precio === "") {
            header("Location: ../views/servicios.php?error=Todos los campos obligatorios deben estar completos");
            exit;
        }

        if ($servicioModel->actualizar((int)$id, $nombre, $descripcion, (int)$duracion, $precio)) {
            header("Location: ../views/servicios.php?success=Servicio actualizado correctamente");
            exit;
        } else {
            header("Location: ../views/servicios.php?error=No se pudo actualizar el servicio");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "") {
        header("Location: ../views/servicios.php?error=Servicio no válido");
        exit;
    }

    if ($servicioModel->eliminar((int)$id)) {
        header("Location: ../views/servicios.php?success=Servicio eliminado correctamente");
        exit;
    } else {
        header("Location: ../views/servicios.php?error=No se pudo eliminar el servicio");
        exit;
    }
}

header("Location: ../views/servicios.php");
exit;
?>