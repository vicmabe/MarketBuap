
<?php

class Database {

    private $host = "localhost";
    private $port = "3307";
    private $database = "marketbuap";
    private $username = "root";
    private $password = "";

    public function connect() {

        $connection = null;

        try {

            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4";

            $connection = new PDO(
                $dsn,
                $this->username,
                $this->password
            );

            $connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {

            die("Error de conexión: " . $e->getMessage());

        }

        return $connection;
    }
}
