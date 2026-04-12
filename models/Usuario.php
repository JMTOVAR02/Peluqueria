<?php
class Usuario
{
    private $conexion;
    private $tabla = "usuarios";

    public function __construct($conexion)
    {
        $this->conexion = $conexion;
    }

    public function obtenerTodos()
    {
        $sql = "SELECT * FROM " . $this->tabla . " ORDER BY id_usuario DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id)
    {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE id_usuario = :id_usuario LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(":id_usuario", (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorEmail($email)
    {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE email = :email LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(":email", $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $email, $password, $rol = "cliente")
    {
        $sql = "INSERT INTO " . $this->tabla . " (nombre, email, password, rol, fecha_creacion)
                VALUES (:nombre, :email, :password, :rol, NOW())";

        $stmt = $this->conexion->prepare($sql);

        return $stmt->execute([
            ":nombre" => $nombre,
            ":email" => $email,
            ":password" => $password,
            ":rol" => $rol
        ]);
    }

    public function eliminar($id)
    {
        $sql = "DELETE FROM " . $this->tabla . " WHERE id_usuario = :id_usuario";
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([
            ":id_usuario" => (int)$id
        ]);
    }

    public function contarFiltrados($busqueda = "", $rol = "")
    {
        $sql = "SELECT COUNT(*) AS total FROM " . $this->tabla . " WHERE 1=1";
        $params = [];

        if (!empty($busqueda)) {
            $sql .= " AND (nombre LIKE :busqueda OR email LIKE :busqueda)";
            $params[":busqueda"] = "%" . trim($busqueda) . "%";
        }

        if (!empty($rol)) {
            $sql .= " AND rol = :rol";
            $params[":rol"] = $rol;
        }

        $stmt = $this->conexion->prepare($sql);

        foreach ($params as $clave => $valor) {
            $stmt->bindValue($clave, $valor, PDO::PARAM_STR);
        }

        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ? (int)$resultado["total"] : 0;
    }

    public function obtenerPaginados($busqueda = "", $rol = "", $limit = 10, $offset = 0)
    {
        $sql = "SELECT * FROM " . $this->tabla . " WHERE 1=1";
        $params = [];

        if (!empty($busqueda)) {
            $sql .= " AND (nombre LIKE :busqueda OR email LIKE :busqueda)";
            $params[":busqueda"] = "%" . trim($busqueda) . "%";
        }

        if (!empty($rol)) {
            $sql .= " AND rol = :rol";
            $params[":rol"] = $rol;
        }

        $sql .= " ORDER BY id_usuario DESC LIMIT :limit OFFSET :offset";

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