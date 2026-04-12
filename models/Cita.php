<?php

class Cita {
    private $conexion;
    private $tabla = "citas";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodasConDetalles() {
        $sql = "SELECT 
                    c.id_cita,
                    c.id_cliente,
                    c.id_empleado,
                    c.id_servicio,
                    c.fecha,
                    c.hora,
                    c.estado,
                    cl.nombre AS cliente_nombre,
                    e.nombre AS empleado_nombre,
                    s.nombre AS servicio_nombre,
                    s.precio AS servicio_precio,
                    s.duracion AS servicio_duracion
                FROM " . $this->tabla . " c
                INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
                INNER JOIN empleados e ON c.id_empleado = e.id_empleado
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                WHERE c.estado != 'eliminada'
                ORDER BY c.fecha DESC, c.hora DESC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorCliente($id_cliente) {
        $sql = "SELECT 
                    c.id_cita,
                    c.id_cliente,
                    c.id_empleado,
                    c.id_servicio,
                    c.fecha,
                    c.hora,
                    c.estado,
                    e.nombre AS empleado_nombre,
                    s.nombre AS servicio_nombre,
                    s.precio AS servicio_precio,
                    s.duracion AS servicio_duracion
                FROM " . $this->tabla . " c
                INNER JOIN empleados e ON c.id_empleado = e.id_empleado
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                WHERE c.id_cliente = :id_cliente
                  AND c.estado != 'eliminada'
                ORDER BY c.fecha DESC, c.hora DESC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_cita = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerDuracionServicio($id_servicio) {
        $sql = "SELECT duracion FROM servicios WHERE id_servicio = :id_servicio LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_servicio", $id_servicio, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ? (int)$resultado["duracion"] : 0;
    }

    public function empleadoTrabajaEnHorario($id_empleado, $fecha, $hora, $duracionMinutos) {
        $dias = [
            1 => "lunes",
            2 => "martes",
            3 => "miercoles",
            4 => "jueves",
            5 => "viernes",
            6 => "sabado",
            7 => "domingo"
        ];

        $numeroDia = (int)date("N", strtotime($fecha));
        $diaSemana = $dias[$numeroDia] ?? null;

        if (!$diaSemana) {
            return false;
        }

        $duracionSegundos = $duracionMinutos * 60;

        $sql = "SELECT COUNT(*) as total
                FROM horarios_empleados h
                INNER JOIN empleados e ON h.id_empleado = e.id_empleado
                WHERE h.id_empleado = :id_empleado
                  AND h.dia_semana = :dia_semana
                  AND h.activo = 1
                  AND e.activo = 1
                  AND :hora >= h.hora_inicio
                  AND ADDTIME(:hora, SEC_TO_TIME(:duracion_segundos)) <= h.hora_fin";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":dia_semana", $diaSemana);
        $stmt->bindParam(":hora", $hora);
        $stmt->bindParam(":duracion_segundos", $duracionSegundos, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado["total"] > 0;
    }

    public function existeSolapamientoCita($id_empleado, $fecha, $hora, $duracionMinutos, $idExcluir = null) {
        $duracionSegundos = $duracionMinutos * 60;

        $sql = "SELECT COUNT(*) as total
                FROM citas c
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                WHERE c.id_empleado = :id_empleado
                  AND c.fecha = :fecha
                  AND c.estado NOT IN ('cancelada', 'eliminada')
                  AND (
                        :hora < ADDTIME(c.hora, SEC_TO_TIME(s.duracion * 60))
                        AND ADDTIME(:hora, SEC_TO_TIME(:duracion_segundos)) > c.hora
                      )";

        if ($idExcluir !== null) {
            $sql .= " AND c.id_cita != :id_excluir";
        }

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":fecha", $fecha);
        $stmt->bindParam(":hora", $hora);
        $stmt->bindParam(":duracion_segundos", $duracionSegundos, PDO::PARAM_INT);

        if ($idExcluir !== null) {
            $stmt->bindParam(":id_excluir", $idExcluir, PDO::PARAM_INT);
        }

        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado["total"] > 0;
    }

    public function crear($id_cliente, $id_empleado, $id_servicio, $fecha, $hora, $estado = "pendiente") {
        $sql = "INSERT INTO " . $this->tabla . "
                (id_cliente, id_empleado, id_servicio, fecha, hora, estado)
                VALUES
                (:id_cliente, :id_empleado, :id_servicio, :fecha, :hora, :estado)";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":id_servicio", $id_servicio, PDO::PARAM_INT);
        $stmt->bindParam(":fecha", $fecha);
        $stmt->bindParam(":hora", $hora);
        $stmt->bindParam(":estado", $estado);

        return $stmt->execute();
    }

    public function actualizar($id_cita, $id_cliente, $id_empleado, $id_servicio, $fecha, $hora, $estado) {
        $sql = "UPDATE " . $this->tabla . "
                SET id_cliente = :id_cliente,
                    id_empleado = :id_empleado,
                    id_servicio = :id_servicio,
                    fecha = :fecha,
                    hora = :hora,
                    estado = :estado
                WHERE id_cita = :id_cita";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cita", $id_cita, PDO::PARAM_INT);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->bindParam(":id_empleado", $id_empleado, PDO::PARAM_INT);
        $stmt->bindParam(":id_servicio", $id_servicio, PDO::PARAM_INT);
        $stmt->bindParam(":fecha", $fecha);
        $stmt->bindParam(":hora", $hora);
        $stmt->bindParam(":estado", $estado);

        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "UPDATE " . $this->tabla . "
                SET estado = 'eliminada'
                WHERE id_cita = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
    private function construirWhereConsultaAdmin($filtros = [], &$params = []) {
    $where = [];
    $params = [];

    if (!empty($filtros["fecha"])) {
        $where[] = "c.fecha = :fecha";
        $params[":fecha"] = $filtros["fecha"];
    }

    if (!empty($filtros["id_empleado"])) {
        $where[] = "c.id_empleado = :id_empleado";
        $params[":id_empleado"] = (int)$filtros["id_empleado"];
    }

    if (!empty($filtros["estado"])) {
        $where[] = "c.estado = :estado";
        $params[":estado"] = $filtros["estado"];
    }

    if (!empty($filtros["cliente"])) {
        $where[] = "cl.nombre LIKE :cliente";
        $params[":cliente"] = "%" . trim($filtros["cliente"]) . "%";
    }

    $vista = $filtros["vista"] ?? "todas";

    if ($vista === "proximas") {
        $where[] = "c.estado NOT IN ('cancelada', 'eliminada')
                    AND (
                        c.fecha > CURDATE()
                        OR (c.fecha = CURDATE() AND c.hora >= CURTIME())
                    )";
    } elseif ($vista === "pasadas") {
        $where[] = "c.estado NOT IN ('cancelada', 'eliminada')
                    AND (
                        c.fecha < CURDATE()
                        OR (c.fecha = CURDATE() AND c.hora < CURTIME())
                    )";
    } elseif ($vista === "inactivas") {
        $where[] = "c.estado IN ('cancelada', 'eliminada')";
    }

    if (empty($where)) {
        return "";
    }

    return " WHERE " . implode(" AND ", $where);
}

public function contarConsultaAdmin($filtros = []) {
    $params = [];
    $where = $this->construirWhereConsultaAdmin($filtros, $params);

    $sql = "SELECT COUNT(*) AS total
            FROM citas c
            INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
            INNER JOIN empleados e ON c.id_empleado = e.id_empleado
            INNER JOIN servicios s ON c.id_servicio = s.id_servicio
            $where";

    $stmt = $this->conexion->prepare($sql);

    foreach ($params as $clave => $valor) {
        $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($clave, $valor, $tipo);
    }

    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    return $resultado ? (int)$resultado["total"] : 0;
}

public function obtenerConsultaAdmin($filtros = [], $limit = 10, $offset = 0) {
    $params = [];
    $where = $this->construirWhereConsultaAdmin($filtros, $params);

    $orden = (isset($filtros["orden"]) && strtolower($filtros["orden"]) === "asc") ? "ASC" : "DESC";

    $sql = "SELECT
                c.id_cita,
                c.id_cliente,
                c.id_empleado,
                c.id_servicio,
                c.fecha,
                c.hora,
                c.estado,
                cl.nombre AS cliente_nombre,
                e.nombre AS empleado_nombre,
                s.nombre AS servicio_nombre,
                s.precio AS servicio_precio,
                s.duracion AS servicio_duracion
            FROM citas c
            INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
            INNER JOIN empleados e ON c.id_empleado = e.id_empleado
            INNER JOIN servicios s ON c.id_servicio = s.id_servicio
            $where
            ORDER BY c.fecha $orden, c.hora $orden
            LIMIT :limit OFFSET :offset";

    $stmt = $this->conexion->prepare($sql);

    foreach ($params as $clave => $valor) {
        $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($clave, $valor, $tipo);
    }

    $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", (int)$offset, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}
?>