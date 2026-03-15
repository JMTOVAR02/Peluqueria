<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Usuario.php";
require_once __DIR__ . "/../models/Cliente.php";

if ($_SESSION["rol"] !== "admin") {
    header("Location: ../views/dashboard.php?error=No tienes permisos para gestionar usuarios");
    exit;
}

$usuarioModel = new Usuario($conexion);
$clienteModel = new Cliente($conexion);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear_desde_cliente") {
        $id_cliente = trim($_POST["id_cliente"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = trim($_POST["password"] ?? "");

        if ($id_cliente === "" || $email === "" || $password === "") {
            header("Location: ../views/crear_usuario_cliente.php?id=" . urlencode($id_cliente) . "&error=Todos los campos son obligatorios");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . urlencode($id_cliente) . "&error=El correo electrónico no es válido");
            exit;
        }

        if (strlen($password) < 6) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . urlencode($id_cliente) . "&error=La contraseña debe tener al menos 6 caracteres");
            exit;
        }

        $cliente = $clienteModel->obtenerPorId((int)$id_cliente);

        if (!$cliente) {
            header("Location: ../views/clientes.php?error=Cliente no encontrado");
            exit;
        }

        if (!empty($cliente["id_usuario"])) {
            header("Location: ../views/historial_cliente.php?id=" . $cliente["id_cliente"] . "&error=Este cliente ya tiene un usuario vinculado");
            exit;
        }

        if ($usuarioModel->emailExiste($email)) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . $cliente["id_cliente"] . "&error=Ya existe un usuario con ese correo");
            exit;
        }

        $nombreUsuario = $cliente["nombre"];

        if (!$usuarioModel->crearUsuario($nombreUsuario, $email, $password, "cliente")) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . $cliente["id_cliente"] . "&error=No se pudo crear el usuario");
            exit;
        }

        $usuarioCreado = $usuarioModel->obtenerPorEmail($email);

        if (!$usuarioCreado) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . $cliente["id_cliente"] . "&error=No se pudo recuperar el usuario creado");
            exit;
        }

        $clienteModel->actualizar(
            (int)$cliente["id_cliente"],
            $cliente["nombre"],
            $cliente["telefono"] ?? "",
            $email
        );

        if (!$clienteModel->vincularUsuario((int)$cliente["id_cliente"], (int)$usuarioCreado["id_usuario"])) {
            header("Location: ../views/crear_usuario_cliente.php?id=" . $cliente["id_cliente"] . "&error=No se pudo vincular el usuario al cliente");
            exit;
        }

        header("Location: ../views/historial_cliente.php?id=" . $cliente["id_cliente"] . "&success=Usuario creado y vinculado correctamente");
        exit;
    }
}

header("Location: ../views/dashboard.php");
exit;
?>