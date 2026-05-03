<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["id_usuario"]) || ($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: ../views/login.php");
    exit;
}

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

function redirigir($url)
{
    header("Location: " . $url);
    exit;
}

function obtenerUsuarioPorEmail($conexion, $email)
{
    $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":email", $email, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerUsuarioPorId($conexion, $idUsuario)
{
    $sql = "SELECT * FROM usuarios WHERE id_usuario = :id_usuario LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":id_usuario", $idUsuario, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerClientePorId($conexion, $idCliente)
{
    $sql = "SELECT * FROM clientes WHERE id_cliente = :id_cliente LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(":id_cliente", $idCliente, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($accion === "crear") {
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $rol = trim($_POST["rol"] ?? "cliente");

    if ($nombre === "" || $email === "" || $password === "") {
        redirigir("../views/usuarios.php?error=" . urlencode("Todos los campos son obligatorios"));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirigir("../views/usuarios.php?error=" . urlencode("El correo electrónico no es válido"));
    }

    if (strlen($password) < 6) {
        redirigir("../views/usuarios.php?error=" . urlencode("La contraseña debe tener al menos 6 caracteres"));
    }

    if (!in_array($rol, ["admin", "cliente"], true)) {
        $rol = "cliente";
    }

    $usuarioExistente = obtenerUsuarioPorEmail($conexion, $email);
    if ($usuarioExistente) {
        redirigir("../views/usuarios.php?error=" . urlencode("Ese correo ya está registrado"));
    }

    try {
        $sql = "INSERT INTO usuarios (nombre, email, password, rol, fecha_creacion)
                VALUES (:nombre, :email, :password, :rol, NOW())";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ":nombre" => $nombre,
            ":email" => $email,
            ":password" => password_hash($password, PASSWORD_DEFAULT),
            ":rol" => $rol
        ]);

        redirigir("../views/usuarios.php?success=" . urlencode("Usuario creado correctamente"));
    } catch (Exception $e) {
        redirigir("../views/usuarios.php?error=" . urlencode("Error al crear el usuario"));
    }
}

if ($accion === "crear_usuario_cliente") {
    $idCliente = (int)($_POST["id_cliente"] ?? 0);
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $volver = trim($_POST["volver"] ?? "historial");

    $urlFormulario = "../views/crear_usuario_cliente.php?id=" . $idCliente . "&volver=" . urlencode($volver);
    $urlVolver = ($volver === "clientes")
        ? "../views/clientes.php"
        : "../views/historial_cliente.php?id=" . $idCliente;

    if ($idCliente <= 0 || $email === "" || $password === "") {
        redirigir($urlFormulario . "&error=" . urlencode("Todos los campos son obligatorios"));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirigir($urlFormulario . "&error=" . urlencode("El correo electrónico no es válido"));
    }

    if (strlen($password) < 6) {
        redirigir($urlFormulario . "&error=" . urlencode("La contraseña debe tener al menos 6 caracteres"));
    }

    $cliente = obtenerClientePorId($conexion, $idCliente);
    if (!$cliente) {
        redirigir("../views/clientes.php?error=" . urlencode("Cliente no encontrado"));
    }

    if (!empty($cliente["id_usuario"])) {
        redirigir($urlVolver . "?error=" . urlencode("Este cliente ya tiene un usuario asociado"));
    }

    $usuarioExistente = obtenerUsuarioPorEmail($conexion, $email);
    if ($usuarioExistente) {
        redirigir($urlFormulario . "&error=" . urlencode("Ese correo ya está registrado"));
    }

    try {
        $conexion->beginTransaction();

        $sqlUsuario = "INSERT INTO usuarios (nombre, email, password, rol, fecha_creacion)
                       VALUES (:nombre, :email, :password, 'cliente', NOW())";

        $stmtUsuario = $conexion->prepare($sqlUsuario);
        $stmtUsuario->execute([
            ":nombre" => $cliente["nombre"],
            ":email" => $email,
            ":password" => password_hash($password, PASSWORD_DEFAULT)
        ]);

        $idUsuarioNuevo = (int)$conexion->lastInsertId();

        if ($idUsuarioNuevo <= 0) {
            throw new Exception("No se pudo crear el usuario");
        }

        $sqlCliente = "UPDATE clientes
                       SET id_usuario = :id_usuario, email = :email
                       WHERE id_cliente = :id_cliente";

        $stmtCliente = $conexion->prepare($sqlCliente);
        $stmtCliente->execute([
            ":id_usuario" => $idUsuarioNuevo,
            ":email" => $email,
            ":id_cliente" => $idCliente
        ]);

        if ($stmtCliente->rowCount() === 0) {
            throw new Exception("No se pudo vincular el usuario al cliente");
        }

        $conexion->commit();

        redirigir($urlVolver . "?success=" . urlencode("Usuario creado correctamente"));
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        redirigir($urlFormulario . "&error=" . urlencode("Error al crear el usuario"));
    }
}

if ($accion === "actualizar_datos") {
    $idUsuario = (int)($_POST["id_usuario"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($idUsuario <= 0) {
        redirigir("../views/usuarios.php?error=" . urlencode("Usuario no válido"));
    }

    if ($nombre === "" || $email === "") {
        redirigir("../views/usuarios.php?editar=" . $idUsuario . "&error=" . urlencode("Todos los campos son obligatorios"));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirigir("../views/usuarios.php?editar=" . $idUsuario . "&error=" . urlencode("El correo electrónico no es válido"));
    }

    $usuario = obtenerUsuarioPorId($conexion, $idUsuario);

    if (!$usuario) {
        redirigir("../views/usuarios.php?error=" . urlencode("Usuario no encontrado"));
    }

    $usuarioExistente = obtenerUsuarioPorEmail($conexion, $email);
    if ($usuarioExistente && (int)$usuarioExistente["id_usuario"] !== $idUsuario) {
        redirigir("../views/usuarios.php?editar=" . $idUsuario . "&error=" . urlencode("Ese correo ya está registrado por otro usuario"));
    }

    try {
        $conexion->beginTransaction();

        $sql = "UPDATE usuarios
                SET nombre = :nombre, email = :email
                WHERE id_usuario = :id_usuario";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([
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

        if ($idUsuario === (int)$_SESSION["id_usuario"]) {
            $_SESSION["nombre"] = $nombre;
        }

        redirigir("../views/usuarios.php?success=" . urlencode("Datos del usuario actualizados correctamente"));
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        redirigir("../views/usuarios.php?editar=" . $idUsuario . "&error=" . urlencode("Error al actualizar los datos del usuario"));
    }
}

if ($accion === "actualizar_password") {
    $idUsuario = (int)($_POST["id_usuario"] ?? 0);
    $password = trim($_POST["password"] ?? "");
    $confirmarPassword = trim($_POST["confirmar_password"] ?? "");

    if ($idUsuario <= 0) {
        redirigir("../views/usuarios.php?error=" . urlencode("Usuario no válido"));
    }

    if ($password === "" || $confirmarPassword === "") {
        redirigir("../views/usuarios.php?password=" . $idUsuario . "&error=" . urlencode("Todos los campos son obligatorios"));
    }

    if (strlen($password) < 6) {
        redirigir("../views/usuarios.php?password=" . $idUsuario . "&error=" . urlencode("La contraseña debe tener al menos 6 caracteres"));
    }

    if ($password !== $confirmarPassword) {
        redirigir("../views/usuarios.php?password=" . $idUsuario . "&error=" . urlencode("Las contraseñas no coinciden"));
    }

    $usuario = obtenerUsuarioPorId($conexion, $idUsuario);

    if (!$usuario) {
        redirigir("../views/usuarios.php?error=" . urlencode("Usuario no encontrado"));
    }

    try {
        $sql = "UPDATE usuarios
                SET password = :password
                WHERE id_usuario = :id_usuario";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ":password" => password_hash($password, PASSWORD_DEFAULT),
            ":id_usuario" => $idUsuario
        ]);

        redirigir("../views/usuarios.php?success=" . urlencode("Contraseña actualizada correctamente"));
    } catch (Exception $e) {
        redirigir("../views/usuarios.php?password=" . $idUsuario . "&error=" . urlencode("Error al actualizar la contraseña"));
    }
}

if ($accion === "eliminar") {
    $idUsuario = (int)($_GET["id"] ?? $_POST["id"] ?? 0);

    if ($idUsuario <= 0) {
        redirigir("../views/usuarios.php?error=" . urlencode("Usuario no válido"));
    }

    if ($idUsuario === (int)$_SESSION["id_usuario"]) {
        redirigir("../views/usuarios.php?error=" . urlencode("No puedes eliminar tu propia sesión"));
    }

    try {
        $conexion->beginTransaction();

        $sqlDesvincular = "UPDATE clientes SET id_usuario = NULL WHERE id_usuario = :id_usuario";
        $stmtDesvincular = $conexion->prepare($sqlDesvincular);
        $stmtDesvincular->execute([
            ":id_usuario" => $idUsuario
        ]);

        $sqlEliminar = "DELETE FROM usuarios WHERE id_usuario = :id_usuario";
        $stmtEliminar = $conexion->prepare($sqlEliminar);
        $stmtEliminar->execute([
            ":id_usuario" => $idUsuario
        ]);

        if ($stmtEliminar->rowCount() === 0) {
            throw new Exception("No se encontró el usuario");
        }

        $conexion->commit();

        redirigir("../views/usuarios.php?success=" . urlencode("Usuario eliminado correctamente"));
    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }

        redirigir("../views/usuarios.php?error=" . urlencode("Error al eliminar el usuario"));
    }
}

redirigir("../views/usuarios.php?error=" . urlencode("Acción no válida"));