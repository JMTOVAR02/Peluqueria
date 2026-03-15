<?php

class Agenda {
    private $conexion;

    public function __construct($db) {
        $this->conexion = $db;
    }

    private function obtenerDiaSemana($fecha) {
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
        return $dias[$numeroDia] ?? "lunes";
    }

    private function horaAMinutos($hora) {
        return ((int)substr($hora, 0, 2) * 60) + (int)substr($hora, 3, 2);
    }

    private function minutosAHora($minutos) {
        $horas = floor($minutos / 60);
        $mins = $minutos % 60;
        return sprintf("%02d:%02d", $horas, $mins);
    }

    private function construirTextoHorario($horarios) {
        if (empty($horarios)) {
            return "Sin horario";
        }

        usort($horarios, function ($a, $b) {
            return strcmp($a["hora_inicio"], $b["hora_inicio"]);
        });

        $partes = [];

        foreach ($horarios as $horario) {
            $partes[] = substr($horario["hora_inicio"], 0, 5) . " - " . substr($horario["hora_fin"], 0, 5);
        }

        return implode(" / ", $partes);
    }

    private function calcularMinutosTotalesHorario($horarios) {
        $total = 0;

        foreach ($horarios as $horario) {
            $inicio = $this->horaAMinutos($horario["hora_inicio"]);
            $fin = $this->horaAMinutos($horario["hora_fin"]);

            if ($fin > $inicio) {
                $total += ($fin - $inicio);
            }
        }

        return $total;
    }

    private function calcularMinutosOcupados($citas) {
        $total = 0;

        foreach ($citas as $cita) {
            $total += max(0, (int)$cita["servicio_duracion"]);
        }

        return $total;
    }

    private function calcularHuecosDisponibles($horarios, $citas, $duracionMinima) {
        $huecos = [];

        if (empty($horarios)) {
            return $huecos;
        }

        foreach ($horarios as $horario) {
            $inicio = $this->horaAMinutos($horario["hora_inicio"]);
            $fin = $this->horaAMinutos($horario["hora_fin"]);

            for ($actual = $inicio; $actual + $duracionMinima <= $fin; $actual += 15) {
                $ocupado = false;

                foreach ($citas as $cita) {
                    $inicioCita = $this->horaAMinutos(substr($cita["hora"], 0, 5));
                    $duracionCita = (int)$cita["servicio_duracion"];
                    $finCita = $inicioCita + $duracionCita;

                    if ($actual < $finCita && ($actual + $duracionMinima) > $inicioCita) {
                        $ocupado = true;
                        break;
                    }
                }

                if (!$ocupado) {
                    $huecos[] = $this->minutosAHora($actual);
                }
            }
        }

        return array_values(array_unique($huecos));
    }

    public function obtenerAgendaPorDia($fecha) {
        $diaSemana = $this->obtenerDiaSemana($fecha);

        $sqlEmpleados = "SELECT id_empleado, nombre
                         FROM empleados
                         WHERE activo = 1
                         ORDER BY nombre ASC";
        $stmtEmpleados = $this->conexion->prepare($sqlEmpleados);
        $stmtEmpleados->execute();
        $empleados = $stmtEmpleados->fetchAll(PDO::FETCH_ASSOC);

        $sqlHorarios = "SELECT
                            h.id_empleado,
                            h.hora_inicio,
                            h.hora_fin
                        FROM horarios_empleados h
                        INNER JOIN empleados e ON h.id_empleado = e.id_empleado
                        WHERE h.dia_semana = :dia_semana
                          AND h.activo = 1
                          AND e.activo = 1
                        ORDER BY h.id_empleado ASC, h.hora_inicio ASC";
        $stmtHorarios = $this->conexion->prepare($sqlHorarios);
        $stmtHorarios->bindParam(":dia_semana", $diaSemana);
        $stmtHorarios->execute();
        $horarios = $stmtHorarios->fetchAll(PDO::FETCH_ASSOC);

        $horariosPorEmpleado = [];
        foreach ($horarios as $horario) {
            $horariosPorEmpleado[$horario["id_empleado"]][] = $horario;
        }

        $sqlCitas = "SELECT
                        c.id_cita,
                        c.id_cliente,
                        c.id_empleado,
                        c.id_servicio,
                        c.fecha,
                        c.hora,
                        c.estado,
                        cl.nombre AS cliente_nombre,
                        cl.telefono AS cliente_telefono,
                        cl.email AS cliente_email,
                        s.nombre AS servicio_nombre,
                        s.duracion AS servicio_duracion
                    FROM citas c
                    INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
                    INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                    WHERE c.fecha = :fecha
                      AND c.estado NOT IN ('cancelada', 'eliminada')
                    ORDER BY c.id_empleado ASC, c.hora ASC";
        $stmtCitas = $this->conexion->prepare($sqlCitas);
        $stmtCitas->bindParam(":fecha", $fecha);
        $stmtCitas->execute();
        $citas = $stmtCitas->fetchAll(PDO::FETCH_ASSOC);

        $citasPorEmpleado = [];
        foreach ($citas as $cita) {
            $citasPorEmpleado[$cita["id_empleado"]][] = $cita;
        }

        $sqlDuracionMinima = "SELECT MIN(duracion) AS duracion_minima
                              FROM servicios
                              WHERE duracion IS NOT NULL
                                AND duracion > 0";
        $stmtDuracion = $this->conexion->prepare($sqlDuracionMinima);
        $stmtDuracion->execute();
        $filaDuracion = $stmtDuracion->fetch(PDO::FETCH_ASSOC);

        $duracionMinima = !empty($filaDuracion["duracion_minima"]) ? (int)$filaDuracion["duracion_minima"] : 30;

        $agenda = [];

        foreach ($empleados as $empleado) {
            $idEmpleado = (int)$empleado["id_empleado"];
            $horariosEmpleado = $horariosPorEmpleado[$idEmpleado] ?? [];
            $citasEmpleado = $citasPorEmpleado[$idEmpleado] ?? [];

            $huecos = $this->calcularHuecosDisponibles($horariosEmpleado, $citasEmpleado, $duracionMinima);

            $minutosTotales = $this->calcularMinutosTotalesHorario($horariosEmpleado);
            $minutosOcupados = $this->calcularMinutosOcupados($citasEmpleado);
            $minutosLibres = max(0, $minutosTotales - min($minutosOcupados, $minutosTotales));

            $disponibilidad = $minutosTotales > 0
                ? round(($minutosLibres / $minutosTotales) * 100)
                : 0;

            $agenda[] = [
                "id_empleado" => $idEmpleado,
                "empleado_nombre" => $empleado["nombre"],
                "horario_texto" => $this->construirTextoHorario($horariosEmpleado),
                "total_citas" => count($citasEmpleado),
                "disponibilidad_porcentaje" => $disponibilidad,
                "huecos_disponibles" => $huecos,
                "citas" => $citasEmpleado
            ];
        }

        return $agenda;
    }

    public function obtenerResumenDia($fecha) {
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
                WHERE c.fecha = :fecha
                  AND c.estado NOT IN ('cancelada', 'eliminada')
                ORDER BY c.hora ASC, e.nombre ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":fecha", $fecha);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>