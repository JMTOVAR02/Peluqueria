<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Usuario.php";

$usuarioModel = new Usuario($conexion);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

if ($accion !== "login") {
    header("Location: ../login.php?error=" . urlencode("Acción no válida"));
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = trim($_POST["password"] ?? "");

if ($email === "" || $password === "") {
    header("Location: ../login.php?error=" . urlencode("Todos los campos son obligatorios"));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../login.php?error=" . urlencode("El correo electrónico no es válido"));
    exit;
}

$usuario = $usuarioModel->obtenerPorEmail($email);

if (!$usuario || !password_verify($password, $usuario["password"])) {
    header("Location: ../login.php?error=" . urlencode("Correo o contraseña incorrectos"));
    exit;
}

$_SESSION["id_usuario"] = $usuario["id_usuario"];
$_SESSION["nombre"] = $usuario["nombre"];
$_SESSION["email"] = $usuario["email"];
$_SESSION["rol"] = $usuario["rol"];

header("Location: ../views/dashboard.php");
exit;