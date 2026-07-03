<?php
class Gebruiker
{
    private $db;
    public $id;
    public $inlognaam;
    public $rol;

    public function __construct($dbconn)
    {
        // Databaseverbinding bewaren voor alle queries in deze class.
        $this->db = $dbconn;
    }

    public function getAuthorisation($user, $pw)
    {
        // Gebruiker en rol ophalen voor het inloggen.
        $query = "SELECT m.id, m.inlognaam, m.wachtwoord, r.naam AS rol
                  FROM medewerker m
                  INNER JOIN rol r ON m.rol_id = r.id
                  WHERE m.inlognaam = :inlognaam";

        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute(array(':inlognaam' => $user));
            $row = $stmt->fetch();

            if (!$row) {
                return false;
            }

            $wachtwoordDatabase = $row['wachtwoord'];

            // Oude schoolaccounts kunnen plain text zijn. Nieuwe accounts gebruiken password_hash.
            $wachtwoordGoed = password_verify($pw, $wachtwoordDatabase) || hash_equals($wachtwoordDatabase, $pw);

            if (!$wachtwoordGoed) {
                return false;
            }

            $this->id = (int) $row['id'];
            $this->inlognaam = $row['inlognaam'];
            $this->rol = strtolower(trim($row['rol']));

            // In sommige oude SQL heet kassamedewerker nog kassiere.
            if ($this->rol === 'kassiere') {
                $this->rol = 'kassamedewerker';
            }

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getAll()
    {
        // Lijst voor de gebruikerspagina.
        $query = "SELECT m.id, m.inlognaam, r.naam AS rol, m.create_time
                  FROM medewerker m
                  INNER JOIN rol r ON m.rol_id = r.id
                  ORDER BY m.inlognaam";
        return $this->db->query($query)->fetchAll();
    }

    public function getRollen()
    {
        // Rollen voor de dropdown bij gebruiker toevoegen.
        return $this->db->query("SELECT id, naam FROM rol ORDER BY naam")->fetchAll();
    }

    public function create($inlognaam, $wachtwoord, $rolId)
    {
        // Nieuwe wachtwoorden worden gehasht opgeslagen.
        $query = "INSERT INTO medewerker (inlognaam, wachtwoord, rol_id)
                  VALUES (:inlognaam, :wachtwoord, :rol_id)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute(array(
            ':inlognaam' => $inlognaam,
            ':wachtwoord' => password_hash($wachtwoord, PASSWORD_DEFAULT),
            ':rol_id' => $rolId
        ));
    }
}
