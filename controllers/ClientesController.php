<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a clientes");
    exit;
}

$clienteModel = new Cliente($conexion);

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($accion === "crear") {
        if ($nombre === "") {
            header("Location: ../views/clientes.php?error=El nombre del cliente es obligatorio");
            exit;
        }

        if ($clienteModel->crear($nombre, $telefono, $email)) {
            header("Location: ../views/clientes.php?success=Cliente creado correctamente");
            exit;
        } else {
            header("Location: ../views/clientes.php?error=No se pudo crear el cliente");
            exit;
        }
    }

    if ($accion === "actualizar") {
        $id = $_POST["id_cliente"] ?? "";

        if ($id === "" || $nombre === "") {
            header("Location: ../views/clientes.php?error=Los campos obligatorios no están completos");
            exit;
        }

        if ($clienteModel->actualizar((int)$id, $nombre, $telefono, $email)) {
            header("Location: ../views/clientes.php?success=Cliente actualizado correctamente");
            exit;
        } else {
            header("Location: ../views/clientes.php?error=No se pudo actualizar el cliente");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "") {
        header("Location: ../views/clientes.php?error=Cliente no válido");
        exit;
    }

    if ($clienteModel->eliminar((int)$id)) {
        header("Location: ../views/clientes.php?success=Cliente eliminado correctamente");
        exit;
    } else {
        header("Location: ../views/clientes.php?error=No se pudo eliminar el cliente");
        exit;
    }
}

header("Location: ../views/clientes.php");
exit;
?>