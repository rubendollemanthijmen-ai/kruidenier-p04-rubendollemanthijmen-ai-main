<?php
class Product
{
    private $db;
    private $heeftMinimumvoorraad = null;

    public function __construct($dbconn)
    {
        $this->db = $dbconn;
    }

    private function heeftMinimumvoorraad()
    {
        if ($this->heeftMinimumvoorraad !== null) {
            return $this->heeftMinimumvoorraad;
        }

        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM product LIKE 'minimumvoorraad'");
            $this->heeftMinimumvoorraad = $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->heeftMinimumvoorraad = false;
        }

        return $this->heeftMinimumvoorraad;
    }

    private function minimumVoorraadSelect()
    {
        // Oude databases hebben geen minimumvoorraad. Dan gebruiken we standaard 6.
        return $this->heeftMinimumvoorraad() ? 'minimumvoorraad' : '6 AS minimumvoorraad';
    }

    private function zorgVoorAfschrijvingTabel()
    {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS afschrijving (
                id INT NOT NULL AUTO_INCREMENT,
                product_id INT NOT NULL,
                medewerker_id INT NULL,
                aantal INT NOT NULL,
                reden VARCHAR(50) NOT NULL,
                opmerking TEXT NULL,
                datum DATETIME NOT NULL,
                create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    private function zorgVoorVoorraadMutatieTabel()
    {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS voorraad_mutatie (
                id INT NOT NULL AUTO_INCREMENT,
                product_id INT NOT NULL,
                medewerker_id INT NULL,
                type VARCHAR(30) NOT NULL,
                aantal INT NOT NULL,
                oude_voorraad INT NOT NULL,
                nieuwe_voorraad INT NOT NULL,
                notitie VARCHAR(255) NULL,
                create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function getProductPerPage($start, $iRecords, $zoek = '')
    {
        // Voorraadlijst met zoeken en paginering.
        $where = '';
        $params = array();

        if ($zoek !== '') {
            $where = "WHERE omschrijving LIKE :zoek OR artikelnummer LIKE :zoek";
            $params[':zoek'] = '%' . $zoek . '%';
        }

        $minimumSelect = $this->minimumVoorraadSelect();
        $query = "SELECT id, artikelnummer, omschrijving, leverancier, artikelgroep,
                         eenheid, prijs, aantal, $minimumSelect
                  FROM product
                  $where
                  ORDER BY omschrijving, artikelgroep, artikelnummer
                  LIMIT :start, :aantal";

        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':start', (int) $start, PDO::PARAM_INT);
        $stmt->bindValue(':aantal', (int) $iRecords, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    public function getAll($zoek = '', $limit = 100)
    {
        // Kleine algemene productlijst voor formulieren en kassa.
        $where = '';
        $params = array();

        if ($zoek !== '') {
            $where = "WHERE omschrijving LIKE :zoek OR artikelnummer LIKE :zoek";
            $params[':zoek'] = '%' . $zoek . '%';
        }

        $minimumSelect = $this->minimumVoorraadSelect();
        $query = "SELECT id, artikelnummer, omschrijving, leverancier, artikelgroep,
                         eenheid, prijs, aantal, $minimumSelect
                  FROM product
                  $where
                  ORDER BY omschrijving
                  LIMIT :limit";

        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getCountProduct($zoek = '')
    {
        $where = '';
        $params = array();

        if ($zoek !== '') {
            $where = "WHERE omschrijving LIKE :zoek OR artikelnummer LIKE :zoek";
            $params[':zoek'] = '%' . $zoek . '%';
        }

        $stmt = $this->db->prepare("SELECT COUNT(id) AS aantal FROM product $where");
        $stmt->execute($params);
        $result = $stmt->fetch();

        return (int) $result['aantal'];
    }

    public function findById($id)
    {
        $minimumSelect = $this->minimumVoorraadSelect();
        $query = "SELECT id, artikelnummer, omschrijving, leverancier, artikelgroep,
                         eenheid, prijs, aantal, $minimumSelect
                  FROM product
                  WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute(array(':id' => $id));
        return $stmt;
    }

    public function findOneById($id)
    {
        // Een product als array teruggeven.
        $stmt = $this->findById($id);
        return $stmt->fetch();
    }

    public function findByArtikelnummer($artikelnummer)
    {
        $minimumSelect = $this->minimumVoorraadSelect();
        $query = "SELECT id, artikelnummer, omschrijving, leverancier, artikelgroep,
                         eenheid, prijs, aantal, $minimumSelect
                  FROM product
                  WHERE artikelnummer = :artikelnummer";
        $stmt = $this->db->prepare($query);
        $stmt->execute(array(':artikelnummer' => $artikelnummer));
        return $stmt->fetch();
    }

    public function getProductGroups()
    {
        return $this->db->query("SELECT DISTINCT artikelgroep FROM product ORDER BY artikelgroep");
    }

    public function insertProduct($artikelnummer, $omschrijving, $leverancier, $artikelgroep, $eenheid, $prijs, $aantal, $minimumvoorraad = 6)
    {
        if (!$this->heeftMinimumvoorraad()) {
            $query = "INSERT INTO product
                      (artikelnummer, omschrijving, leverancier, artikelgroep, eenheid, prijs, aantal)
                      VALUES (:artikelnummer, :omschrijving, :leverancier, :artikelgroep, :eenheid, :prijs, :aantal)";
            $stmt = $this->db->prepare($query);

            return $stmt->execute(array(
                ':artikelnummer' => $artikelnummer,
                ':omschrijving' => $omschrijving,
                ':leverancier' => $leverancier,
                ':artikelgroep' => $artikelgroep,
                ':eenheid' => $eenheid,
                ':prijs' => $prijs,
                ':aantal' => $aantal
            ));
        }

        $query = "INSERT INTO product
                  (artikelnummer, omschrijving, leverancier, artikelgroep, eenheid, prijs, aantal, minimumvoorraad)
                  VALUES (:artikelnummer, :omschrijving, :leverancier, :artikelgroep, :eenheid, :prijs, :aantal, :minimumvoorraad)";
        $stmt = $this->db->prepare($query);

        return $stmt->execute(array(
            ':artikelnummer' => $artikelnummer,
            ':omschrijving' => $omschrijving,
            ':leverancier' => $leverancier,
            ':artikelgroep' => $artikelgroep,
            ':eenheid' => $eenheid,
            ':prijs' => $prijs,
            ':aantal' => $aantal,
            ':minimumvoorraad' => $minimumvoorraad
        ));
    }

    public function updateProduct($id, $prijs, $aantal, $omschrijving, $leverancier, $artikelgroep, $eenheid, $minimumvoorraad)
    {
        if (!$this->heeftMinimumvoorraad()) {
            $query = "UPDATE product
                      SET prijs = :prijs,
                          aantal = :aantal,
                          omschrijving = :omschrijving,
                          leverancier = :leverancier,
                          artikelgroep = :artikelgroep,
                          eenheid = :eenheid
                      WHERE id = :id";
            $stmt = $this->db->prepare($query);

            return $stmt->execute(array(
                ':prijs' => $prijs,
                ':aantal' => $aantal,
                ':omschrijving' => $omschrijving,
                ':leverancier' => $leverancier,
                ':artikelgroep' => $artikelgroep,
                ':eenheid' => $eenheid,
                ':id' => $id
            ));
        }

        $query = "UPDATE product
                  SET prijs = :prijs,
                      aantal = :aantal,
                      omschrijving = :omschrijving,
                      leverancier = :leverancier,
                      artikelgroep = :artikelgroep,
                      eenheid = :eenheid,
                      minimumvoorraad = :minimumvoorraad
                  WHERE id = :id";
        $stmt = $this->db->prepare($query);

        return $stmt->execute(array(
            ':prijs' => $prijs,
            ':aantal' => $aantal,
            ':omschrijving' => $omschrijving,
            ':leverancier' => $leverancier,
            ':artikelgroep' => $artikelgroep,
            ':eenheid' => $eenheid,
            ':minimumvoorraad' => $minimumvoorraad,
            ':id' => $id
        ));
    }

    public function updateProductVoorraad($artikelnummer, $prijs, $aantal, $minimumvoorraad = null)
    {
        if ($minimumvoorraad !== null && $this->heeftMinimumvoorraad()) {
            $query = "UPDATE product
                      SET prijs = :prijs, aantal = :aantal, minimumvoorraad = :minimumvoorraad
                      WHERE artikelnummer = :artikelnummer";
            $stmt = $this->db->prepare($query);

            return $stmt->execute(array(
                ':prijs' => $prijs,
                ':aantal' => $aantal,
                ':minimumvoorraad' => $minimumvoorraad,
                ':artikelnummer' => $artikelnummer
            ));
        }

        $query = "UPDATE product
                  SET prijs = :prijs, aantal = :aantal
                  WHERE artikelnummer = :artikelnummer";
        $stmt = $this->db->prepare($query);

        return $stmt->execute(array(
            ':prijs' => $prijs,
            ':aantal' => $aantal,
            ':artikelnummer' => $artikelnummer
        ));
    }

    public function deleteProduct($id)
    {
        $query = "DELETE FROM product WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute(array(':id' => $id));

        return "Product is verwijderd.";
    }

    public function getOnderMinimum()
    {
        // Producten die op de bestellijst moeten komen.
        $minimumSelect = $this->minimumVoorraadSelect();
        $where = $this->heeftMinimumvoorraad() ? 'aantal < minimumvoorraad' : 'aantal < 6';
        $query = "SELECT id, artikelnummer, omschrijving, leverancier, artikelgroep,
                         eenheid, prijs, aantal, $minimumSelect
                  FROM product
                  WHERE $where
                  ORDER BY artikelgroep, omschrijving";
        return $this->db->query($query)->fetchAll();
    }

    public function afboeken($id, $aantal, $reden, $opmerking, $medewerkerId)
    {
        try {
            // Afboeken verlaagt voorraad en schrijft een logregel weg.
            $this->zorgVoorAfschrijvingTabel();
            $this->zorgVoorVoorraadMutatieTabel();
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT id, aantal FROM product WHERE id = :id FOR UPDATE");
            $stmt->execute(array(':id' => $id));
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception('Product niet gevonden.');
            }

            if ($aantal < 1 || $aantal > (int) $product['aantal']) {
                throw new Exception('Aantal is niet geldig.');
            }

            $nieuwAantal = (int) $product['aantal'] - $aantal;
            $notitie = $reden;

            if ($opmerking !== '') {
                $notitie .= ' - ' . $opmerking;
            }

            $update = $this->db->prepare("UPDATE product SET aantal = :aantal WHERE id = :id");
            $update->execute(array(':aantal' => $nieuwAantal, ':id' => $id));

            $insert = $this->db->prepare(
                "INSERT INTO afschrijving (product_id, medewerker_id, aantal, reden, opmerking, datum)
                 VALUES (:product_id, :medewerker_id, :aantal, :reden, :opmerking, NOW())"
            );
            $insert->execute(array(
                ':product_id' => $id,
                ':medewerker_id' => $medewerkerId,
                ':aantal' => $aantal,
                ':reden' => $reden,
                ':opmerking' => $opmerking
            ));

            $mutatie = $this->db->prepare(
                "INSERT INTO voorraad_mutatie
                 (product_id, medewerker_id, type, aantal, oude_voorraad, nieuwe_voorraad, notitie)
                 VALUES (:product_id, :medewerker_id, 'afschrijving', :aantal, :oude_voorraad, :nieuwe_voorraad, :notitie)"
            );
            $mutatie->execute(array(
                ':product_id' => $id,
                ':medewerker_id' => $medewerkerId,
                ':aantal' => $aantal,
                ':oude_voorraad' => (int) $product['aantal'],
                ':nieuwe_voorraad' => $nieuwAantal,
                ':notitie' => $notitie
            ));

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }
}
