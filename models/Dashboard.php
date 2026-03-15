<?php

class Dashboard {
    private $conexion;

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerResumenGeneral() {
        $sql = "SELECT
                    (SELECT COUNT(*) FROM clientes) AS total_clientes,
                    (SELECT COUNT(*) FROM empleados WHERE activo = 1) AS total_empleados_activos,
                    (SELECT COUNT(*) FROM servicios) AS total_servicios,
                    (SELECT COUNT(*) FROM citas) AS total_citas,
                    (SELECT COUNT(*) FROM citas WHERE fecha = CURDATE()) AS citas_hoy,
                    (
                        SELECT COALESCE(SUM(s.precio), 0)
                        FROM citas c
                        INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                        WHERE c.estado = 'confirmada'
                    ) AS ingresos_estimados
                ";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerProximasCitas($limite = 5) {
        $sql = "SELECT
                    c.id_cita,
                    c.fecha,
                    c.hora,
                    c.estado,
                    cl.nombre AS cliente_nombre,
                    e.nombre AS empleado_nombre,
                    s.nombre AS servicio_nombre
                FROM citas c
                INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
                INNER JOIN empleados e ON c.id_empleado = e.id_empleado
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                WHERE c.estado != 'cancelada'
                  AND (
                        c.fecha > CURDATE()
                        OR (c.fecha = CURDATE() AND c.hora >= CURTIME())
                      )
                ORDER BY c.fecha ASC, c.hora ASC
                LIMIT :limite";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(":limite", (int)$limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerServiciosMasSolicitados($limite = 5) {
        $sql = "SELECT
                    s.nombre,
                    COUNT(c.id_cita) AS total_reservas
                FROM servicios s
                LEFT JOIN citas c ON s.id_servicio = c.id_servicio
                WHERE c.estado IS NULL OR c.estado != 'cancelada'
                GROUP BY s.id_servicio, s.nombre
                ORDER BY total_reservas DESC, s.nombre ASC
                LIMIT :limite";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(":limite", (int)$limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>