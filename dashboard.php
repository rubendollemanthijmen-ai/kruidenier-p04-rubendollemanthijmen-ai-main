<?php
include 'inc/init.php';

function tableBestaat($dbconn, $tabel)
{
    // Sommige tabellen zijn later toegevoegd, dus eerst controleren we of ze bestaan.
    try {
        $stmt = $dbconn->prepare("SHOW TABLES LIKE :tabel");
        $stmt->execute(array(':tabel' => $tabel));
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

function getWaarde($dbconn, $sql, $standaard = 0)
{
    try {
        $stmt = $dbconn->query($sql);
        $row = $stmt->fetch();
        return $row ? reset($row) : $standaard;
    } catch (PDOException $e) {
        return $standaard;
    }
}

function getRijen($dbconn, $sql)
{
    try {
        return $dbconn->query($sql)->fetchAll();
    } catch (PDOException $e) {
        return array();
    }
}

$oProduct = new Product($dbconn);

// Bovenste statistieken op het dashboard.
$aantalProducten = getWaarde($dbconn, "SELECT COUNT(*) FROM product");
$totaleVoorraad = getWaarde($dbconn, "SELECT COALESCE(SUM(aantal), 0) FROM product");
$productenOnderMinimum = $oProduct->getOnderMinimum();
$aantalOnderMinimum = count($productenOnderMinimum);

$verkochtWeek = 0;
$omzetWeek = 0;
$topVerkoop = array();

if (tableBestaat($dbconn, 'bestelling') && tableBestaat($dbconn, 'transactie')) {
    // Verkoop van de afgelopen 7 dagen.
    $verkoopStats = getRijen($dbconn,
        "SELECT COALESCE(SUM(b.aantal), 0) AS aantal,
                COALESCE(SUM(b.aantal * b.prijs), 0) AS omzet
         FROM bestelling b
         INNER JOIN transactie t ON b.transactie_id = t.id
         WHERE t.datum >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );

    if (!empty($verkoopStats)) {
        $verkochtWeek = (int) $verkoopStats[0]['aantal'];
        $omzetWeek = (float) $verkoopStats[0]['omzet'];
    }

    $topVerkoop = getRijen($dbconn,
        "SELECT b.omschrijving, SUM(b.aantal) AS aantal
         FROM bestelling b
         INNER JOIN transactie t ON b.transactie_id = t.id
         WHERE t.datum >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY b.product_id, b.omschrijving
         ORDER BY aantal DESC
         LIMIT 5"
    );
}

$afschrijvingBestaat = tableBestaat($dbconn, 'afschrijving');
$breukWeek = 0;
$afgeschrevenWeek = 0;
$laatsteAfschrijvingen = array();

if ($afschrijvingBestaat) {
    // Afboekingen van de afgelopen 7 dagen.
    $breukWeek = getWaarde($dbconn,
        "SELECT COALESCE(SUM(aantal), 0)
         FROM afschrijving
         WHERE reden = 'Breuk'
         AND datum >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );

    $afgeschrevenWeek = getWaarde($dbconn,
        "SELECT COALESCE(SUM(aantal), 0)
         FROM afschrijving
         WHERE datum >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );

    $laatsteAfschrijvingen = getRijen($dbconn,
        "SELECT a.datum, p.omschrijving, a.aantal, a.reden
         FROM afschrijving a
         INNER JOIN product p ON a.product_id = p.id
         ORDER BY a.datum DESC
         LIMIT 5"
    );
}

$knoppen = array();
// Snelle acties worden alleen getoond als de rol erbij mag.
$knoppen[] = array('Voorraad bekijken', 'voorraad.php', 'Bekijk en zoek alle producten.', array('filiaalmanager', 'kassamedewerker', 'magazijnchef', 'magazijnmedewerker'));
$knoppen[] = array('Kassa openen', 'kassa.php', 'Verkoop producten en werk voorraad bij.', array('kassamedewerker'));
$knoppen[] = array('Product toevoegen', 'product_new.php', 'Maak handmatig een nieuw product aan.', array('filiaalmanager'));
$knoppen[] = array('CSV importeren', 'voorraad_import.php', 'Werk de voorraad bij met een CSV-bestand.', array('magazijnchef'));
$knoppen[] = array('Afboeken', 'afboeken.php', 'Boek breuk, over datum of onverkoopbaar af.', array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'));
$knoppen[] = array('Bestellijst', 'bestellijst.php', 'Bekijk producten onder minimumvoorraad.', array('filiaalmanager', 'kassamedewerker', 'magazijnchef'));
$knoppen[] = array('Rapportages', 'rapportages.php', 'Bekijk verkoop, afschrijving en voorraad.', array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'));
$knoppen[] = array('Gebruikers', 'gebruikers.php', 'Voeg simpele gebruikers toe.', array('filiaalmanager'));

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">Welkom, <?php echo e($_SESSION['inlognaam']); ?>. Uw rol is <?php echo e($_SESSION['rol']); ?>.</p>
        </div>
    </header>

    <?php $auth = flash('error_auth'); ?>
    <?php if ($auth !== ''): ?>
        <p class="message error"><?php echo e($auth); ?></p>
    <?php endif; ?>

    <section class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">Verkocht afgelopen week</span>
            <strong><?php echo e($verkochtWeek); ?></strong>
            <span class="muted">Omzet EUR <?php echo prijs($omzetWeek); ?></span>
        </article>

        <article class="stat-card">
            <span class="stat-label">Breuk afgelopen week</span>
            <strong><?php echo e($breukWeek); ?></strong>
            <span class="muted">Totaal afgeschreven: <?php echo e($afgeschrevenWeek); ?></span>
        </article>

        <article class="stat-card">
            <span class="stat-label">Producten onder minimum</span>
            <strong><?php echo e($aantalOnderMinimum); ?></strong>
            <span class="muted">Bestellijst controleren</span>
        </article>

        <article class="stat-card">
            <span class="stat-label">Voorraad totaal</span>
            <strong><?php echo e($totaleVoorraad); ?></strong>
            <span class="muted"><?php echo e($aantalProducten); ?> producten</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="card">
            <h2>Top verkocht</h2>
            <div class="table-wrap compact-table">
                <table>
                    <thead><tr><th>Product</th><th>Aantal</th></tr></thead>
                    <tbody>
                    <?php if (empty($topVerkoop)): ?>
                        <tr><td colspan="2">Geen verkopen in de afgelopen week.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($topVerkoop as $row): ?>
                        <tr>
                            <td><?php echo e($row['omschrijving']); ?></td>
                            <td><?php echo e($row['aantal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card">
            <h2>Onder minimum</h2>
            <div class="table-wrap compact-table">
                <table>
                    <thead><tr><th>Product</th><th>Voorraad</th><th>Minimum</th></tr></thead>
                    <tbody>
                    <?php if (empty($productenOnderMinimum)): ?>
                        <tr><td colspan="3">Geen producten onder minimum.</td></tr>
                    <?php endif; ?>
                    <?php foreach (array_slice($productenOnderMinimum, 0, 5) as $row): ?>
                        <tr>
                            <td><?php echo e($row['omschrijving']); ?></td>
                            <td><?php echo e($row['aantal']); ?></td>
                            <td><?php echo e($row['minimumvoorraad']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card">
            <h2>Laatste afschrijvingen</h2>
            <?php if (!$afschrijvingBestaat): ?>
                <p class="muted">De tabel afschrijving bestaat nog niet. Importeer de update-SQL als u dit wilt gebruiken.</p>
            <?php else: ?>
                <div class="table-wrap compact-table">
                    <table>
                        <thead><tr><th>Datum</th><th>Product</th><th>Aantal</th><th>Reden</th></tr></thead>
                        <tbody>
                        <?php if (empty($laatsteAfschrijvingen)): ?>
                            <tr><td colspan="4">Nog geen afschrijvingen.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($laatsteAfschrijvingen as $row): ?>
                            <tr>
                                <td><?php echo e($row['datum']); ?></td>
                                <td><?php echo e($row['omschrijving']); ?></td>
                                <td><?php echo e($row['aantal']); ?></td>
                                <td><?php echo e($row['reden']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <h2>Snelle acties</h2>
    <section class="card-grid">
        <?php foreach ($knoppen as $knop): ?>
            <?php if (heeftRol($knop[3])): ?>
                <article class="card">
                    <h2><?php echo e($knop[0]); ?></h2>
                    <p><?php echo e($knop[2]); ?></p>
                    <a class="btn" href="<?php echo e($knop[1]); ?>">Openen</a>
                </article>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
