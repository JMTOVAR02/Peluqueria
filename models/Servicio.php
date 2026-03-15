<?php

class Servicio {
    private $conexion;
    private $tabla = "servicios";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodos() {
        $sql = "SELECT * FROM " . $this->tabla . " ORDER BY id_servicio DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_servicio = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $descripcion, $duracion, $precio) {
        $sql = "INSERT INTO " . $this->tabla . " (nombre, descripcion, duracion, precio)
                VALUES (:nombre, :descripcion, :duracion, :precio)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":descripcion", $descripcion);
        $stmt->bindParam(":duracion", $duracion, PDO::PARAM_INT);
        $stmt->bindParam(":precio", $precio);
        return $stmt->execute();
    }

    public function actualizar($id, $nombre, $descripcion, $duracion, $precio) {
        $sql = "UPDATE " . $this->tabla . "
                SET nombre = :nombre,
                    descripcion = :descripcion,
                    duracion = :duracion,
                    precio = :precio
                WHERE id_servicio = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":descripcion", $descripcion);
        $stmt->bindParam(":duracion", $duracion, PDO::PARAM_INT);
        $stmt->bindParam(":precio", $precio);
        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_servicio = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>