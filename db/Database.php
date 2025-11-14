<?php
// db/Database.php
require_once __DIR__ . '/../config/Config.php';

class Database extends Config {
    protected ?PDO $conn = null;

    public function getConnection(): PDO {
        if ($this->conn === null) {
            $this->conn = new PDO(
                $this->getDsn(),
                $this->dbUser,
                $this->dbPass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return $this->conn;
    }
}
