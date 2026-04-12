<?php

class Cliente {
    private $conexion;
    private $tabla = "clientes";

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodos() {
        $sql = "SELECT * FROM " . $this->tabla . " ORDER BY id_cliente DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_cliente = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorUsuario($id_usuario) {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_usuario = :id_usuario LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $telefono = "", $email = "", $id_usuario = null) {
        $sql = "INSERT INTO " . $this->tabla . " (nombre, telefono, email, id_usuario)
                VALUES (:nombre, :telefono, :email, :id_usuario)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":telefono", $telefono);
        $stmt->bindParam(":email", $email);

        if ($id_usuario === null) {
            $stmt->bindValue(":id_usuario", null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    public function actualizar($id, $nombre, $telefono, $email) {
        $sql = "UPDATE " . $this->tabla . "
                SET nombre = :nombre,
                    telefono = :telefono,
                    email = :email
                WHERE id_cliente = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":telefono", $telefono);
        $stmt->bindParam(":email", $email);
        return $stmt->execute();
    }

    public function vincularUsuario($id_cliente, $id_usuario) {
        $sql = "UPDATE " . $this->tabla . "
                SET id_usuario = :id_usuario
                WHERE id_cliente = :id_cliente";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function eliminar($id) {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_cliente = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function buscarCoincidenciasPorNombre($texto) {
        $texto = trim($texto);

        if ($texto === "") {
            return [];
        }

        $sql = "SELECT *
                FROM " . $this->tabla . "
                WHERE nombre LIKE :texto
                ORDER BY nombre ASC
                LIMIT 10";

        $stmt = $this->conexion->prepare($sql);
        $like = "%" . $texto . "%";
        $stmt->bindParam(":texto", $like);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarCoincidenciaExacta($nombreCompleto, $telefono = "", $email = "") {
        $nombreCompleto = trim($nombreCompleto);
        $telefono = trim($telefono);
        $email = trim($email);

        $sql = "SELECT *
                FROM " . $this->tabla . "
                WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre))
                LIMIT 1";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":nombre", $nombreCompleto);
        $stmt->execute();

        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cliente) {
            return $cliente;
        }

        if ($telefono !== "") {
            $sql = "SELECT *
                    FROM " . $this->tabla . "
                    WHERE telefono = :telefono
                    LIMIT 1";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(":telefono", $telefono);
            $stmt->execute();

            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cliente) {
                return $cliente;
            }
        }

        if ($email !== "") {
            $sql = "SELECT *
                    FROM " . $this->tabla . "
                    WHERE email = :email
                    LIMIT 1";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cliente) {
                return $cliente;
            }
        }

        return null;
    }

    public function obtenerOCrearPorDatos($nombreCompleto, $telefono = "", $email = "") {
        $clienteExistente = $this->buscarCoincidenciaExacta($nombreCompleto, $telefono, $email);

        if ($clienteExistente) {
            return $clienteExistente;
        }

        $creado = $this->crear($nombreCompleto, $telefono, $email);

        if (!$creado) {
            return null;
        }

        $sql = "SELECT * FROM " . $this->tabla . " ORDER BY id_cliente DESC LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerHistorialCitas($id_cliente) {
        $sql = "SELECT
                    c.id_cita,
                    c.fecha,
                    c.hora,
                    c.estado,
                    e.nombre AS empleado_nombre,
                    s.nombre AS servicio_nombre,
                    s.precio AS servicio_precio,
                    s.duracion AS servicio_duracion
                FROM citas c
                INNER JOIN empleados e ON c.id_empleado = e.id_empleado
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio
                WHERE c.id_cliente = :id_cliente
                ORDER BY c.fecha DESC, c.hora DESC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarCitas($id_cliente) {
        $sql = "SELECT COUNT(*) AS total FROM citas WHERE id_cliente = :id_cliente";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(":id_cliente", $id_cliente, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ? (int)$resultado["total"] : 0;
    }

    public function contarFiltrados($busqueda = "")
{
    $sql = "SELECT COUNT(*) AS total FROM " . $this->tabla;
    $params = [];

    if (!empty($busqueda)) {
        $sql .= " WHERE nombre LIKE :busqueda
                  OR telefono LIKE :busqueda
                  OR email LIKE :busqueda";
        $params[":busqueda"] = "%" . trim($busqueda) . "%";
    }

    $stmt = $this->conexion->prepare($sql);

    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor, PDO::PARAM_STR);
    }

    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    return $resultado ? (int)$resultado["total"] : 0;
}

public function obtenerPaginados($busqueda = "", $limit = 10, $offset = 0)
{
    $sql = "SELECT * FROM " . $this->tabla;
    $params = [];

    if (!empty($busqueda)) {
        $sql .= " WHERE nombre LIKE :busqueda
                  OR telefono LIKE :busqueda
                  OR email LIKE :busqueda";
        $params[":busqueda"] = "%" . trim($busqueda) . "%";
    }

    $sql .= " ORDER BY id_cliente DESC
              LIMIT :limit OFFSET :offset";

    $stmt = $this->conexion->prepare($sql);

    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor, PDO::PARAM_STR);
    }

    $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", (int)$offset, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}
?>