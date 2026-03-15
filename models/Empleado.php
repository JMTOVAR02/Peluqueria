<?php

class Empleado {
    private $conexion;
    private $tabla = "empleados";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodos() {
        $sql = "SELECT * FROM " . $this->tabla . " ORDER BY id_empleado DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerActivos() {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE activo = 1 ORDER BY nombre ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_empleado = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $especialidad, $telefono, $activo = 1) {
        $sql = "INSERT INTO " . $this->tabla . " (nombre, especialidad, telefono, activo)
                VALUES (:nombre, :especialidad, :telefono, :activo)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":especialidad", $especialidad);
        $stmt->bindParam(":telefono", $telefono);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizar($id, $nombre, $especialidad, $telefono, $activo) {
        $sql = "UPDATE " . $this->tabla . "
                SET nombre = :nombre,
                    especialidad = :especialidad,
                    telefono = :telefono,
                    activo = :activo
                WHERE id_empleado = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":especialidad", $especialidad);
        $stmt->bindParam(":telefono", $telefono);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_empleado = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>