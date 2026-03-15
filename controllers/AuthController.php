<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Usuario.php";

$usuarioModel = new Usuario($conexion);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "login") {
        $email = trim($_POST["email"] ?? "");
        $password = trim($_POST["password"] ?? "");

        if (empty($email) || empty($password)) {
            header("Location: ../login.php?error=Todos los campos son obligatorios");
            exit;
        }

        $usuario = $usuarioModel->obtenerPorEmail($email);

        if ($usuario && password_verify($password, $usuario["password"])) {
            $_SESSION["id_usuario"] = $usuario["id_usuario"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["email"] = $usuario["email"];
            $_SESSION["rol"] = $usuario["rol"];

            header("Location: ../views/dashboard.php");
            exit;
        } else {
            header("Location: ../login.php?error=Correo o contraseña incorrectos");
            exit;
        }
    }

    if ($accion === "crear_usuario") {
        require_once __DIR__ . "/../includes/auth.php";

        if ($_SESSION["rol"] !== "admin") {
            header("Location: ../views/dashboard.php?error=No tienes permisos para crear usuarios");
            exit;
        }

        $nombre = trim($_POST["nombre"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = trim($_POST["password"] ?? "");
        $rol = trim($_POST["rol"] ?? "cliente");

        if ($nombre === "" || $email === "" || $password === "" || $rol === "") {
            header("Location: ../views/usuarios.php?error=Todos los campos son obligatorios");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header("Location: ../views/usuarios.php?error=El correo electrónico no es válido");
            exit;
        }

        if (strlen($password) < 6) {
            header("Location: ../views/usuarios.php?error=La contraseña debe tener al menos 6 caracteres");
            exit;
        }

        if ($usuarioModel->emailExiste($email)) {
            header("Location: ../views/usuarios.php?error=Ya existe un usuario con ese correo");
            exit;
        }

        if ($usuarioModel->crearUsuario($nombre, $email, $password, $rol)) {
            header("Location: ../views/usuarios.php?success=Usuario creado correctamente");
            exit;
        } else {
            header("Location: ../views/usuarios.php?error=No se pudo crear el usuario");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    require_once __DIR__ . "/../includes/auth.php";

    if ($_SESSION["rol"] !== "admin") {
        header("Location: ../views/dashboard.php?error=No tienes permisos para gestionar usuarios");
        exit;
    }

    $accion = $_GET["accion"] ?? "";

    if ($accion === "eliminar") {
        $id = $_GET["id"] ?? "";

        if ($id === "" || (int)$id === (int)$_SESSION["id_usuario"]) {
            header("Location: ../views/usuarios.php?error=No se puede eliminar ese usuario");
            exit;
        }

        if ($usuarioModel->eliminar((int)$id)) {
            header("Location: ../views/usuarios.php?success=Usuario eliminado correctamente");
            exit;
        } else {
            header("Location: ../views/usuarios.php?error=No se pudo eliminar el usuario");
            exit;
        }
    }
}

header("Location: ../login.php");
exit;
?>