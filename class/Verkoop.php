<?php
class Verkoop
{
    private $db;
    private $kolommen = array();

    public function __construct($dbconn)
    {
        // Databaseverbinding bewaren voor de verkoopqueries.
        $this->db = $dbconn;
    }

    private function heeftKolom($tabel, $kolom)
    {
        // Kleine check zodat de code ook werkt met een oudere schooldatabase.
        $key = $tabel . '.' . $kolom;

        if (isset($this->kolommen[$key])) {
            return $this->kolommen[$key];
        }

        $stmt = $this->db->prepare("SHOW COLUMNS FROM `$tabel` LIKE :kolom");
        $stmt->execute(array(':kolom' => $kolom));
        $this->kolommen[$key] = $stmt->rowCount() > 0;

        return $this->kolommen[$key];
    }

    private function maakPrijsKolomRuimer()
    {
        try {
            // De originele SQL had decimal(2,2), daardoor past 6.15 niet.
            $stmt = $this->db->query("SHOW COLUMNS FROM bestelling LIKE 'prijs'");
            $row = $stmt->fetch();

            if ($row && strtolower($row['Type']) === 'decimal(2,2)') {
                $this->db->exec("ALTER TABLE bestelling MODIFY COLUMN prijs DECIMAL(8,2) NOT NULL");
            }
        } catch (PDOException $e) {
            // Als aanpassen niet mag, geeft de normale insert straks een nette foutmelding.
        }
    }

    public function maakVerkoop($regels, $betaalmethode, $medewerkerId)
    {
        try {
            $this->maakPrijsKolomRuimer();
            // Alles hoort bij elkaar: transactie, regels en voorraad.
            $this->db->beginTransaction();

            $bonRegels = array();
            $totaal = 0;

            foreach ($regels as $regel) {
                // FOR UPDATE voorkomt dat voorraad tegelijk dubbel verkocht wordt.
                $stmt = $this->db->prepare("SELECT id, omschrijving, prijs, aantal FROM product WHERE id = :id FOR UPDATE");
                $stmt->execute(array(':id' => $regel['product_id']));
                $product = $stmt->fetch();

                if (!$product) {
                    throw new Exception('Product niet gevonden.');
                }

                $aantal = (int) $regel['aantal'];

                if ($aantal < 1 || $aantal > (int) $product['aantal']) {
                    throw new Exception('Te weinig voorraad voor ' . $product['omschrijving']);
                }

                $subtotaal = (float) $product['prijs'] * $aantal;
                $subtotaalExBtw = prijsExBtw($subtotaal);
                $subtotaalBtw = btwBedrag($subtotaal);
                $totaal += $subtotaal;

                $bonRegels[] = array(
                    'product_id' => (int) $product['id'],
                    'omschrijving' => $product['omschrijving'],
                    'prijs' => (float) $product['prijs'],
                    'prijs_ex_btw' => prijsExBtw($product['prijs']),
                    'prijs_btw' => btwBedrag($product['prijs']),
                    'aantal' => $aantal,
                    'subtotaal' => $subtotaal,
                    'subtotaal_ex_btw' => $subtotaalExBtw,
                    'subtotaal_btw' => $subtotaalBtw,
                    'nieuwe_voorraad' => (int) $product['aantal'] - $aantal
                );
            }

            $totaal = roundToFiveCents($totaal);
            $totaalExBtw = prijsExBtw($totaal);
            $totaalBtw = btwBedrag($totaal);

            // Nieuwe database heeft meer velden, oude database soms niet.
            if (
                $this->heeftKolom('transactie', 'medewerker_id')
                && $this->heeftKolom('transactie', 'betaalmethode')
                && $this->heeftKolom('transactie', 'totaalbedrag')
            ) {
                $stmt = $this->db->prepare(
                    "INSERT INTO transactie (datum, medewerker_id, betaalmethode, totaalbedrag)
                     VALUES (NOW(), :medewerker_id, :betaalmethode, :totaalbedrag)"
                );
                $stmt->execute(array(
                    ':medewerker_id' => $medewerkerId,
                    ':betaalmethode' => $betaalmethode,
                    ':totaalbedrag' => $totaal
                ));
            } else {
                // Oude schooldatabase heeft alleen datum in transactie.
                $stmt = $this->db->prepare("INSERT INTO transactie (datum) VALUES (NOW())");
                $stmt->execute();
            }

            $transactieId = (int) $this->db->lastInsertId();

            foreach ($bonRegels as $bonRegel) {
                // Verkoopregel opslaan en daarna voorraad verlagen.
                $stmt = $this->db->prepare(
                    "INSERT INTO bestelling (transactie_id, product_id, omschrijving, prijs, aantal)
                     VALUES (:transactie_id, :product_id, :omschrijving, :prijs, :aantal)"
                );
                $stmt->execute(array(
                    ':transactie_id' => $transactieId,
                    ':product_id' => $bonRegel['product_id'],
                    ':omschrijving' => $bonRegel['omschrijving'],
                    ':prijs' => $bonRegel['prijs'],
                    ':aantal' => $bonRegel['aantal']
                ));

                $stmt = $this->db->prepare("UPDATE product SET aantal = :aantal WHERE id = :id");
                $stmt->execute(array(
                    ':aantal' => $bonRegel['nieuwe_voorraad'],
                    ':id' => $bonRegel['product_id']
                ));
            }

            $this->db->commit();

            // Deze array wordt gebruikt voor het bonnetje.
            return array(
                'transactie_id' => $transactieId,
                'datum' => date('Y-m-d H:i:s'),
                'betaalmethode' => $betaalmethode,
                'totaal' => $totaal,
                'totaal_ex_btw' => $totaalExBtw,
                'totaal_btw' => $totaalBtw,
                'regels' => $bonRegels
            );
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                // Bij een fout niks half opslaan.
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
