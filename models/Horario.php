<?php

class Horario {
    private $conexion;
    private $tabla = "horarios_empleados";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodosConEmpleado() {
        $sql = "SELECT h.*, e.nombre AS empleado_nombre
                FROM " . $this->tabla . " h
                INNER JOIN empleados e ON h.id_empleado = e.id_empleado
                ORDER BY e.nombre ASC,
                FIELD(h.dia_semana, 'lunes','martes','miercoles','jueves','viernes','sabado','domingo'),
                h.hora_inicio ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_horario = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function existeSolapamiento($id_empleado, $dia_semana, $hora_inicio, $hora_fin, $idExcluir = null) {
        $sql = "SELECT COUNT(*) as total
                FROM " . $this->tabla . "
                WHERE id_empleado = :id_empleado
                  AND dia_semana = :dia_semana
                  AND (
                        :hora_inicio < hora_fin
                        AND :hora_fin > hora_inicio
                      )";

        if ($idExcluir !== null) {
            $sql .= " AND id_horario != :id_excluir";
        }

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":dia_semana", $dia_semana);
        $stmt->bindParam(":hora_inicio", $hora_inicio);
        $stmt->bindParam(":hora_fin", $hora_fin);

        if ($idExcluir !== null) {
            $stmt->bindParam(":id_excluir", $idExcluir, PDO::PARAM_INT);
        }

        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado["total"] > 0;
    }

    public function crear($id_empleado, $dia_semana, $hora_inicio, $hora_fin, $activo = 1) {
        $sql = "INSERT INTO " . $this->tabla . " 
                (id_empleado, dia_semana, hora_inicio, hora_fin, activo)
                VALUES (:id_empleado, :dia_semana, :hora_inicio, :hora_fin, :activo)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":dia_semana", $dia_semana);
        $stmt->bindParam(":hora_inicio", $hora_inicio);
        $stmt->bindParam(":hora_fin", $hora_fin);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizar($id_horario, $id_empleado, $dia_semana, $hora_inicio, $hora_fin, $activo) {
        $sql = "UPDATE " . $this->tabla . "
                SET id_empleado = :id_empleado,
                    dia_semana = :dia_semana,
                    hora_inicio = :hora_inicio,
                    hora_fin = :hora_fin,
                    activo = :activo
                WHERE id_horario = :id_horario";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_horario", $id_horario, PDO::PARAM_INT);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":dia_semana", $dia_semana);
        $stmt->bindParam(":hora_inicio", $hora_inicio);
        $stmt->bindParam(":hora_fin", $hora_fin);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_horario = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>