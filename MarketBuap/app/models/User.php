
<?php

class User {

    private $db;

    public function __construct($connection) {
        $this->db = $connection;
    }

    public function findByEmail($correo) {

        $sql = "SELECT
                    id_usuario,
                    nombre,
                    correo,
                    password,
                    tipo_usuario,
                    rol,
                    activo,
                    eliminado
                FROM usuarios
                WHERE correo = :correo
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['correo' => $correo]);

        return $stmt->fetch();
    }

    public function create($nombre, $correo, $password, $tipo) {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios
                    (nombre, correo, password, tipo_usuario)
                VALUES
                    (:nombre, :correo, :password, :tipo)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $hash,
            'tipo' => $tipo
        ]);
    }
}
