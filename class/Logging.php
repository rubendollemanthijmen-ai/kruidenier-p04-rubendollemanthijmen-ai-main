<?php
class Logging
{
    private $db;

    public function __construct($dbconn)
    {
        $this->db = $dbconn;
    }

    private function zorgVoorLogTabel()
    {
        // log_import bestond al in de opdracht; hiermee maken we hem aan als hij mist.
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS log_import (
                id INT NOT NULL AUTO_INCREMENT,
                bestand VARCHAR(255) NULL,
                medewerker VARCHAR(45) NULL,
                datum_import TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `update` INT NULL,
                `new` INT NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function LoginLog($user)
    {
        // Simpele loginregel: wie is er ingelogd en wanneer.
        $this->zorgVoorLogTabel();

        $query = "INSERT INTO log_import (bestand, medewerker, `update`, `new`)
                  VALUES ('inloggen', :user, 0, 0)";

        try {
            $stmt = $this->db->prepare($query);
            return $stmt->execute(array(':user' => $user));
        } catch (PDOException $e) {
            return false;
        }
    }
}
