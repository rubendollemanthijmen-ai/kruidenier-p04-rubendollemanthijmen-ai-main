<?php
include 'inc/init.php';
requireRole(array('filiaalmanager', 'kassamedewerker', 'magazijnchef'));

// Deze tabel bewaart producten die besteld moeten gaan worden.
function zorgVoorBestellijstTabel($dbconn)
{
    $dbconn->exec(
        "CREATE TABLE IF NOT EXISTS bestellijst (
            id INT NOT NULL AUTO_INCREMENT,
            product_id INT NOT NULL,
            aantal_te_bestellen INT UNSIGNED NOT NULL DEFAULT 6,
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            aangemaakt_door INT NULL,
            opmerking VARCHAR(255) NULL,
            create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $stmt = $dbconn->query("SHOW COLUMNS FROM bestellijst LIKE 'opmerking'");
    if ($stmt->rowCount() === 0) {
        $dbconn->exec("ALTER TABLE bestellijst ADD COLUMN opmerking VARCHAR(255) NULL");
    }
}

function minimumVoorraadSelect($dbconn)
{
    $stmt = $dbconn->query("SHOW COLUMNS FROM product LIKE 'minimumvoorraad'");
    return $stmt->rowCount() > 0 ? 'p.minimumvoorraad' : '6 AS minimumvoorraad';
}

function staatAlOpen($dbconn, $productId)
{
    $stmt = $dbconn->prepare("SELECT id FROM bestellijst WHERE product_id = :product_id AND status = 'open' LIMIT 1");
    $stmt->execute(array(':product_id' => $productId));
    return $stmt->fetch() !== false;
}

function voegToeAanBestellijst($dbconn, $productId, $aantal, $opmerking)
{
    $stmt = $dbconn->prepare(
        "INSERT INTO bestellijst (product_id, aantal_te_bestellen, status, aangemaakt_door, opmerking)
         VALUES (:product_id, :aantal, 'open', :medewerker_id, :opmerking)"
    );

    return $stmt->execute(array(
        ':product_id' => $productId,
        ':aantal' => max(6, (int) $aantal),
        ':medewerker_id' => huidigeGebruikerId(),
        ':opmerking' => $opmerking
    ));
}

function zetLageVoorraadOpBestellijst($dbconn, $producten)
{
    foreach ($producten as $product) {
        if (staatAlOpen($dbconn, $product['id'])) {
            continue;
        }

        $aantal = max(6, (int) $product['minimumvoorraad'] - (int) $product['aantal'] + 6);
        voegToeAanBestellijst($dbconn, $product['id'], $aantal, 'Automatisch: voorraad onder minimum');
    }
}

function getOpenBestellijst($dbconn)
{
    $minimumSelect = minimumVoorraadSelect($dbconn);
    $query = "SELECT bl.id, bl.aantal_te_bestellen AS bestellen, bl.opmerking, bl.create_time,
                     p.artikelnummer, p.omschrijving, p.leverancier, p.eenheid,
                     p.aantal AS voorraad, $minimumSelect
              FROM bestellijst bl
              INNER JOIN product p ON bl.product_id = p.id
              WHERE bl.status = 'open'
              ORDER BY bl.create_time DESC";

    return $dbconn->query($query)->fetchAll();
}

function getKassaBestellingen($dbconn)
{
    $query = "SELECT b.transactie_id, b.omschrijving, b.prijs, b.aantal,
                    COALESCE(t.datum, b.create_time) AS datum
             FROM bestelling b
             LEFT JOIN transactie t ON b.transactie_id = t.id
             ORDER BY b.id DESC
             LIMIT 100";

    return $dbconn->query($query)->fetchAll();
}

zorgVoorBestellijstTabel($dbconn);

$oProduct = new Product($dbconn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $aantal = isset($_POST['aantal']) ? (int) $_POST['aantal'] : 6;
    $opmerking = isset($_POST['opmerking']) ? trim($_POST['opmerking']) : '';
    $product = $oProduct->findOneById($productId);

    if (!$product) {
        $_SESSION['error_bestellijst'] = 'Product is niet gevonden.';
    } else {
        voegToeAanBestellijst($dbconn, $productId, $aantal, $opmerking);
        $_SESSION['msg_bestellijst'] = 'Product is toegevoegd aan de bestellijst.';
    }

    redirect('bestellijst.php');
}

$productenOnderMinimum = $oProduct->getOnderMinimum();
zetLageVoorraadOpBestellijst($dbconn, $productenOnderMinimum);

$alleProducten = $oProduct->getAll('', 500);
$openBestellijst = getOpenBestellijst($dbconn);
$kassaBestellingen = getKassaBestellingen($dbconn);

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Bestellijst</h1>
            <p class="muted">Producten onder minimum komen automatisch op de bestellijst.</p>
        </div>
        <button class="btn" onclick="window.print()">Print / Opslaan als PDF</button>
    </header>

    <?php $msg = flash('msg_bestellijst'); ?>
    <?php $error = flash('error_bestellijst'); ?>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <section class="form-card">
        <h2>Zelf toevoegen</h2>
        <form method="POST" class="toolbar">
            <label for="product_id">Product</label>
            <select name="product_id" id="product_id" required>
                <?php foreach ($alleProducten as $product): ?>
                    <option value="<?php echo e($product['id']); ?>">
                        <?php echo e($product['artikelnummer'] . ' - ' . $product['omschrijving'] . ' (voorraad: ' . $product['aantal'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="aantal">Aantal</label>
            <input type="number" name="aantal" id="aantal" min="6" value="6" required>

            <label for="opmerking">Opmerking</label>
            <input type="text" name="opmerking" id="opmerking" maxlength="255">

            <button class="btn primary" type="submit">Toevoegen</button>
        </form>
    </section>

    <section>
        <h2>Automatisch onder minimum</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Artikelnummer</th>
                        <th>Product</th>
                        <th>Leverancier</th>
                        <th>Voorraad</th>
                        <th>Minimum</th>
                        <th>Bestellen</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($productenOnderMinimum)): ?>
                    <tr><td colspan="6">Er staan geen producten onder minimum.</td></tr>
                <?php endif; ?>
                <?php foreach ($productenOnderMinimum as $product): ?>
                    <?php $bestellen = max(6, (int) $product['minimumvoorraad'] - (int) $product['aantal'] + 6); ?>
                    <tr>
                        <td><?php echo e($product['artikelnummer']); ?></td>
                        <td><?php echo e($product['omschrijving']); ?></td>
                        <td><?php echo e($product['leverancier']); ?></td>
                        <td><?php echo e($product['aantal']); ?></td>
                        <td><?php echo e($product['minimumvoorraad']); ?></td>
                        <td><?php echo e($bestellen); ?> <?php echo e($product['eenheid']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Open bestellijst</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Artikelnummer</th>
                        <th>Product</th>
                        <th>Leverancier</th>
                        <th>Voorraad</th>
                        <th>Bestellen</th>
                        <th>Opmerking</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($openBestellijst)): ?>
                    <tr><td colspan="7">Er staan nog geen producten op de open bestellijst.</td></tr>
                <?php endif; ?>
                <?php foreach ($openBestellijst as $regel): ?>
                    <tr>
                        <td><?php echo e($regel['create_time']); ?></td>
                        <td><?php echo e($regel['artikelnummer']); ?></td>
                        <td><?php echo e($regel['omschrijving']); ?></td>
                        <td><?php echo e($regel['leverancier']); ?></td>
                        <td><?php echo e($regel['voorraad']); ?></td>
                        <td><?php echo e($regel['bestellen']); ?> <?php echo e($regel['eenheid']); ?></td>
                        <td><?php echo e($regel['opmerking']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Kassa-bestellingen uit database</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Transactie</th>
                        <th>Product</th>
                        <th>Aantal</th>
                        <th>Prijs</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($kassaBestellingen)): ?>
                    <tr><td colspan="5">Er staan nog geen bestellingen in de database.</td></tr>
                <?php endif; ?>
                <?php foreach ($kassaBestellingen as $bestelling): ?>
                    <tr>
                        <td><?php echo e($bestelling['datum']); ?></td>
                        <td><?php echo e($bestelling['transactie_id']); ?></td>
                        <td><?php echo e($bestelling['omschrijving']); ?></td>
                        <td><?php echo e($bestelling['aantal']); ?></td>
                        <td>EUR <?php echo prijs($bestelling['prijs']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
