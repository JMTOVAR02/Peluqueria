<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["id_usuario"]) || ($_SESSION["rol"] ?? "") !== "cliente") {
    header("Location: ../views/login.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

function redirigir($url)
{
    header("Location: " . $url);
    exit;
}

function obtenerUsuarioActual($conexion, $idUsuario)
{
    $sql = "SELECT * FROM usuarios WHERE id_usuario = :id_usuario LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":id_usuario", $idUsuario, PDO::PARAM_INT);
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

$idUsuario = (int)$_SESSION["id_usuario"];

if ($accion === "actualizar_datos") {
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($nombre === "" || $email === "") {
        redirigir("../views/mi_perfil.php?error=" . urlencode("Todos los campos son obligatorios"));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("El correo electrónico no es válido"));
    }

    $usuarioActual = obtenerUsuarioActual($conexion, $idUsuario);

    if (!$usuarioActual) {
        redirigir("../views/login.php");
    }

    $usuarioExistente = obtenerUsuarioPorEmail($conexion, $email);
    if ($usuarioExistente && (int)$usuarioExistente["id_usuario"] !== $idUsuario) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("Ese correo ya está registrado por otro usuario"));
    }

    try {
        $conexion->beginTransaction();

        $sqlUsuario = "UPDATE usuarios
                       SET nombre = :nombre, email = :email
                       WHERE id_usuario = :id_usuario";

        $stmtUsuario = $conexion->prepare($sqlUsuario);
        $stmtUsuario->execute([
            ":nombre" => $nombre,
            ":email" => $email,
            ":id_usuario" => $idUsuario
        ]);

        $sqlCliente = "UPDATE clientes
                       SET nombre = :nombre, email = :email
                       WHERE id_usuario = :id_usuario";

        $stmtCliente = $conexion->prepare($sqlCliente);
        $stmtCliente->execute([
            ":nombre" => $nombre,
            ":email" => $email,
            ":id_usuario" => $idUsuario
        ]);

        $conexion->commit();

        $_SESSION["nombre"] = $nombre;

        redirigir("../views/mi_perfil.php?success=" . urlencode("Datos actualizados correctamente"));
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        redirigir("../views/mi_perfil.php?error=" . urlencode("Error al actualizar los datos"));
    }
}

if ($accion === "actualizar_password") {
    $passwordActual = trim($_POST["password_actual"] ?? "");
    $passwordNueva = trim($_POST["password_nueva"] ?? "");
    $confirmarPassword = trim($_POST["confirmar_password"] ?? "");

    if ($passwordActual === "" || $passwordNueva === "" || $confirmarPassword === "") {
        redirigir("../views/mi_perfil.php?error=" . urlencode("Todos los campos de contraseña son obligatorios"));
    }

    if (strlen($passwordNueva) < 6) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("La nueva contraseña debe tener al menos 6 caracteres"));
    }

    if ($passwordNueva !== $confirmarPassword) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("Las contraseñas nuevas no coinciden"));
    }

    $usuarioActual = obtenerUsuarioActual($conexion, $idUsuario);

    if (!$usuarioActual) {
        redirigir("../views/login.php");
    }

    if (!password_verify($passwordActual, $usuarioActual["password"])) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("La contraseña actual no es correcta"));
    }

    try {
        $sql = "UPDATE usuarios
                SET password = :password
                WHERE id_usuario = :id_usuario";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ":password" => password_hash($passwordNueva, PASSWORD_DEFAULT),
            ":id_usuario" => $idUsuario
        ]);

        redirigir("../views/mi_perfil.php?success=" . urlencode("Contraseña actualizada correctamente"));
    } catch (Exception $e) {
        redirigir("../views/mi_perfil.php?error=" . urlencode("Error al actualizar la contraseña"));
    }
}

redirigir("../views/mi_perfil.php?error=" . urlencode("Acción no válida"));