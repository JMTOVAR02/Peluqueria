<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Cliente.php";

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para acceder a clientes");
    exit;
}

$clienteModel = new Cliente($conexion);

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

function redirigir($url)
{
    header("Location: " . $url);
    exit;
}

function obtenerClientePorId($conexion, $idCliente)
{
    $sql = "SELECT * FROM clientes WHERE id_cliente = :id_cliente LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":id_cliente", $idCliente, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerUsuarioPorEmail($conexion, $email)
{
    $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":email", $email, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($accion === "crear") {
        if ($nombre === "") {
            redirigir("../views/clientes.php?error=" . urlencode("El nombre del cliente es obligatorio"));
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigir("../views/clientes.php?error=" . urlencode("El correo electrónico no es válido"));
        }

        if ($clienteModel->crear($nombre, $telefono, $email)) {
            redirigir("../views/clientes.php?success=" . urlencode("Cliente creado correctamente"));
        } else {
            redirigir("../views/clientes.php?error=" . urlencode("No se pudo crear el cliente"));
        }
    }

    if ($accion === "actualizar") {
        $id = $_POST["id_cliente"] ?? "";

        if ($id === "" || !ctype_digit((string)$id) || $nombre === "") {
            redirigir("../views/clientes.php?error=" . urlencode("Los campos obligatorios no están completos"));
        }

        $idCliente = (int)$id;
        $clienteActual = obtenerClientePorId($conexion, $idCliente);

        if (!$clienteActual) {
            redirigir("../views/clientes.php?error=" . urlencode("Cliente no encontrado"));
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigir("../views/clientes.php?error=" . urlencode("El correo electrónico no es válido"));
        }

        try {
            $conexion->beginTransaction();

            $actualizadoCliente = $clienteModel->actualizar($idCliente, $nombre, $telefono, $email);

            if (!$actualizadoCliente) {
                throw new Exception("No se pudo actualizar el cliente");
            }

            if (!empty($clienteActual["id_usuario"])) {
                $idUsuario = (int)$clienteActual["id_usuario"];

                if ($email === "") {
                    throw new Exception("No puedes dejar vacío el correo de un cliente vinculado a un usuario");
                }

                $usuarioExistente = obtenerUsuarioPorEmail($conexion, $email);

                if ($usuarioExistente && (int)$usuarioExistente["id_usuario"] !== $idUsuario) {
                    throw new Exception("Ese correo ya está registrado por otro usuario");
                }

                $sqlUsuario = "UPDATE usuarios
                               SET nombre = :nombre, email = :email
                               WHERE id_usuario = :id_usuario";

                $stmtUsuario = $conexion->prepare($sqlUsuario);
                $stmtUsuario->execute([
                    ":nombre" => $nombre,
                    ":email" => $email,
                    ":id_usuario" => $idUsuario
                ]);
            }

            $conexion->commit();
            redirigir("../views/clientes.php?success=" . urlencode("Cliente actualizado correctamente"));
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            redirigir("../views/clientes.php?error=" . urlencode($e->getMessage()));
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && $accion === "eliminar") {
    $id = $_GET["id"] ?? "";

    if ($id === "" || !ctype_digit((string)$id)) {
        redirigir("../views/clientes.php?error=" . urlencode("Cliente no válido"));
    }

    if ($clienteModel->eliminar((int)$id)) {
        redirigir("../views/clientes.php?success=" . urlencode("Cliente eliminado correctamente"));
    } else {
        redirigir("../views/clientes.php?error=" . urlencode("No se pudo eliminar el cliente"));
    }
}

redirigir("../views/clientes.php");
?>