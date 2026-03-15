<?php

class Usuario {
    private $conexion;
    private $tabla = "usuarios";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerPorEmail($email) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE email = :email LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerTodos() {
        $sql = "SELECT id_usuario, nombre, email, rol, fecha_creacion
                FROM " . $this->tabla . "
                ORDER BY id_usuario DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT id_usuario, nombre, email, rol, fecha_creacion
                FROM " . $this->tabla . "
                WHERE id_usuario = :id
                LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function emailExiste($email, $idExcluir = null) {
        $sql = "SELECT COUNT(*) AS total
                FROM " . $this->tabla . "
                WHERE email = :email";

        if ($idExcluir !== null) {
            $sql .= " AND id_usuario != :id_excluir";
        }

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":email", $email);

        if ($idExcluir !== null) {
            $stmt->bindParam(":id_excluir", $idExcluir, PDO::PARAM_INT);
        }

        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado["total"] > 0;
    }

    public function crearUsuario($nombre, $email, $password, $rol = "cliente") {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO " . $this->tabla . " (nombre, email, password, rol)
                VALUES (:nombre, :email, :password, :rol)";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $passwordHash);
        $stmt->bindParam(":rol", $rol);

        return $stmt->execute();
    }

    public function actualizarUsuario($id, $nombre, $email, $rol) {
        $sql = "UPDATE " . $this->tabla . "
                SET nombre = :nombre,
                    email = :email,
                    rol = :rol
                WHERE id_usuario = :id";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":rol", $rol);

        return $stmt->execute();
    }

    public function actualizarPassword($id, $password) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "UPDATE " . $this->tabla . "
                SET password = :password
                WHERE id_usuario = :id";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->bindParam(":password", $passwordHash);

        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_usuario = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
?>