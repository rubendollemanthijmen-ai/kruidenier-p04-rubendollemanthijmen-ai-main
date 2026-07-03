<?php
include 'inc/init.php';
requireRole(array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'));

function getRapportRijen($dbconn, $sql, $params)
{
    try {
        $stmt = $dbconn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return array();
    }
}

function sorteerRijen($rijen, $sort, $richting)
{
    // Simpel sorteren op de aangeklikte tabelkop.
    if ($sort === '' || empty($rijen) || !array_key_exists($sort, $rijen[0])) {
        return $rijen;
    }

    usort($rijen, function ($a, $b) use ($sort, $richting) {
        $links = $a[$sort];
        $rechts = $b[$sort];

        if (is_numeric($links) && is_numeric($rechts)) {
            $vergelijking = (float) $links <=> (float) $rechts;
        } else {
            $vergelijking = strcasecmp((string) $links, (string) $rechts);
        }

        return $richting === 'desc' ? -$vergelijking : $vergelijking;
    });

    return $rijen;
}

function sortLink($tekst, $kolom)
{
    $params = $_GET;
    $huidigeSort = isset($_GET['sort']) ? $_GET['sort'] : '';
    $huidigeRichting = isset($_GET['dir']) ? $_GET['dir'] : 'asc';

    $params['sort'] = $kolom;
    $params['dir'] = ($huidigeSort === $kolom && $huidigeRichting === 'asc') ? 'desc' : 'asc';
    unset($params['export']);

    return '<a href="rapportages.php?' . e(http_build_query($params)) . '">' . e($tekst) . '</a>';
}

function getPeriodeRapport($dbconn, $whereVerkoop, $params, $soort, $periodeSql)
{
    return getRapportRijen($dbconn,
        "SELECT :soort AS soort,
                $periodeSql AS periode,
                COALESCE(p.artikelgroep, 'Onbekend') AS artikelgroep,
                SUM(b.aantal) AS aantal,
                SUM(b.aantal * b.prijs) AS omzet
         FROM bestelling b
         INNER JOIN transactie t ON b.transactie_id = t.id
         LEFT JOIN product p ON b.product_id = p.id
         WHERE 1 = 1 $whereVerkoop
         GROUP BY periode, p.artikelgroep",
        array_merge(array(':soort' => $soort), $params)
    );
}

function exportRapportageCsv($verkocht, $periodeRapport, $afgeschreven, $afschrijvingDetails, $onderMinimum, $voorraad)
{
    // Download maken als CSV, zodat Excel/LibreOffice het kan openen.
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=rapportage_' . date('Ymd_His') . '.csv');

    $out = fopen('php://output', 'w');

    fputcsv($out, array('Verkochte producten'), ';');
    fputcsv($out, array('Product', 'Groep', 'Aantal', 'Omzet'), ';');
    foreach ($verkocht as $row) {
        fputcsv($out, array($row['omschrijving'], $row['artikelgroep'], $row['verkocht'], prijs($row['omzet'])), ';');
    }

    fputcsv($out, array(), ';');
    fputcsv($out, array('Verkoop per periode en productgroep'), ';');
    fputcsv($out, array('Soort', 'Periode', 'Productgroep', 'Aantal', 'Omzet'), ';');
    foreach ($periodeRapport as $row) {
        fputcsv($out, array($row['soort'], $row['periode'], $row['artikelgroep'], $row['aantal'], prijs($row['omzet'])), ';');
    }

    fputcsv($out, array(), ';');
    fputcsv($out, array('Afgeschreven producten'), ';');
    fputcsv($out, array('Product', 'Groep', 'Reden', 'Aantal'), ';');
    foreach ($afgeschreven as $row) {
        fputcsv($out, array($row['omschrijving'], $row['artikelgroep'], $row['reden'], $row['aantal']), ';');
    }

    fputcsv($out, array(), ';');
    fputcsv($out, array('Afschrijving details'), ';');
    fputcsv($out, array('Datum', 'Product', 'Reden', 'Aantal', 'Medewerker'), ';');
    foreach ($afschrijvingDetails as $row) {
        fputcsv($out, array($row['datum'], $row['omschrijving'], $row['reden'], $row['aantal'], $row['medewerker']), ';');
    }

    fputcsv($out, array(), ';');
    fputcsv($out, array('Producten onder minimum'), ';');
    fputcsv($out, array('Product', 'Voorraad', 'Minimum'), ';');
    foreach ($onderMinimum as $row) {
        fputcsv($out, array($row['omschrijving'], $row['aantal'], $row['minimumvoorraad']), ';');
    }

    fputcsv($out, array(), ';');
    fputcsv($out, array('Huidige voorraad'), ';');
    fputcsv($out, array('Product', 'Groep', 'Voorraad', 'Minimum'), ';');
    foreach ($voorraad as $row) {
        fputcsv($out, array($row['omschrijving'], $row['artikelgroep'], $row['aantal'], $row['minimumvoorraad']), ';');
    }

    fclose($out);
    exit;
}

$vanaf = isset($_GET['vanaf']) ? $_GET['vanaf'] : '';
$tot = isset($_GET['tot']) ? $_GET['tot'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
$richting = isset($_GET['dir']) && $_GET['dir'] === 'desc' ? 'desc' : 'asc';

// Periodefilter wordt op verkoop en afschrijving gebruikt.
$params = array();
$whereVerkoop = '';
$whereAfschrijving = '';

if ($vanaf !== '') {
    $whereVerkoop .= ' AND t.datum >= :vanaf';
    $whereAfschrijving .= ' AND a.datum >= :vanaf';
    $params[':vanaf'] = $vanaf . ' 00:00:00';
}

if ($tot !== '') {
    $whereVerkoop .= ' AND t.datum <= :tot';
    $whereAfschrijving .= ' AND a.datum <= :tot';
    $params[':tot'] = $tot . ' 23:59:59';
}

$verkocht = getRapportRijen($dbconn,
    // Verkoop per product.
    "SELECT b.omschrijving, p.artikelgroep, SUM(b.aantal) AS verkocht, SUM(b.aantal * b.prijs) AS omzet
     FROM bestelling b
     INNER JOIN transactie t ON b.transactie_id = t.id
     LEFT JOIN product p ON b.product_id = p.id
     WHERE 1 = 1 $whereVerkoop
     GROUP BY b.product_id, b.omschrijving, p.artikelgroep
     ORDER BY verkocht DESC",
    $params
);

$periodeRapport = array_merge(
    // Dezelfde verkoop, maar dan per dag/week/maand/jaar.
    getPeriodeRapport($dbconn, $whereVerkoop, $params, 'dag', 'DATE(t.datum)'),
    getPeriodeRapport($dbconn, $whereVerkoop, $params, 'week', "CONCAT(YEAR(t.datum), '-W', LPAD(WEEK(t.datum, 3), 2, '0'))"),
    getPeriodeRapport($dbconn, $whereVerkoop, $params, 'maand', "DATE_FORMAT(t.datum, '%Y-%m')"),
    getPeriodeRapport($dbconn, $whereVerkoop, $params, 'jaar', 'YEAR(t.datum)')
);

$afgeschreven = getRapportRijen($dbconn,
    // Afschrijvingen samengevat per product en reden.
    "SELECT p.omschrijving, p.artikelgroep, a.reden, SUM(a.aantal) AS aantal
     FROM afschrijving a
     INNER JOIN product p ON a.product_id = p.id
     WHERE 1 = 1 $whereAfschrijving
     GROUP BY p.id, p.omschrijving, p.artikelgroep, a.reden
     ORDER BY aantal DESC",
    $params
);

$afschrijvingDetails = getRapportRijen($dbconn,
    // Details zodat je ook ziet wie het heeft afgeboekt.
    "SELECT a.datum, p.omschrijving, p.artikelgroep, a.reden, a.aantal,
            COALESCE(m.inlognaam, 'onbekend') AS medewerker
     FROM afschrijving a
     INNER JOIN product p ON a.product_id = p.id
     LEFT JOIN medewerker m ON a.medewerker_id = m.id
     WHERE 1 = 1 $whereAfschrijving
     ORDER BY a.datum DESC",
    $params
);

$oProduct = new Product($dbconn);
$voorraad = $oProduct->getAll('', 200);
$onderMinimum = $oProduct->getOnderMinimum();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Alleen filiaalmanager mag exporteren.
    if (!heeftRol('filiaalmanager')) {
        $_SESSION['error_auth'] = 'Alleen de filiaalmanager mag rapportages exporteren.';
        redirect('rapportages.php');
    }

    exportRapportageCsv($verkocht, $periodeRapport, $afgeschreven, $afschrijvingDetails, $onderMinimum, $voorraad);
}

$exportParams = array('export' => 'csv');
// De export gebruikt dezelfde datumfilters als de pagina.
if ($vanaf !== '') {
    $exportParams['vanaf'] = $vanaf;
}
if ($tot !== '') {
    $exportParams['tot'] = $tot;
}
$exportUrl = 'rapportages.php?' . http_build_query($exportParams);

$verkocht = sorteerRijen($verkocht, $sort, $richting);
$periodeRapport = sorteerRijen($periodeRapport, $sort, $richting);
$afgeschreven = sorteerRijen($afgeschreven, $sort, $richting);
$afschrijvingDetails = sorteerRijen($afschrijvingDetails, $sort, $richting);
$onderMinimum = sorteerRijen($onderMinimum, $sort, $richting);
$voorraad = sorteerRijen($voorraad, $sort, $richting);

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Rapportages</h1>
            <p class="muted">Simpele overzichten van verkoop, afschrijving en voorraad.</p>
        </div>
    </header>

    <form method="GET" class="toolbar">
        <label for="vanaf">Vanaf</label>
        <input type="date" name="vanaf" id="vanaf" value="<?php echo e($vanaf); ?>">
        <label for="tot">Tot</label>
        <input type="date" name="tot" id="tot" value="<?php echo e($tot); ?>">
        <button class="btn primary" type="submit">Filteren</button>
        <a class="btn" href="rapportages.php">Wissen</a>
        <?php if (heeftRol('filiaalmanager')): ?>
            <a class="btn" href="<?php echo e($exportUrl); ?>">Export CSV</a>
        <?php endif; ?>
    </form>

    <section class="report-grid">
        <article>
            <h2>Verkochte producten</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo sortLink('Product', 'omschrijving'); ?></th>
                            <th><?php echo sortLink('Groep', 'artikelgroep'); ?></th>
                            <th><?php echo sortLink('Aantal', 'verkocht'); ?></th>
                            <th><?php echo sortLink('Omzet', 'omzet'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($verkocht)): ?><tr><td colspan="4">Geen verkoop gevonden.</td></tr><?php endif; ?>
                    <?php foreach ($verkocht as $row): ?>
                        <tr>
                            <td><?php echo e($row['omschrijving']); ?></td>
                            <td><?php echo e($row['artikelgroep']); ?></td>
                            <td><?php echo e($row['verkocht']); ?></td>
                            <td>EUR <?php echo prijs($row['omzet']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article>
            <h2>Afgeschreven producten</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo sortLink('Product', 'omschrijving'); ?></th>
                            <th><?php echo sortLink('Groep', 'artikelgroep'); ?></th>
                            <th><?php echo sortLink('Reden', 'reden'); ?></th>
                            <th><?php echo sortLink('Aantal', 'aantal'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($afgeschreven)): ?><tr><td colspan="4">Geen afschrijvingen gevonden.</td></tr><?php endif; ?>
                    <?php foreach ($afgeschreven as $row): ?>
                        <tr>
                            <td><?php echo e($row['omschrijving']); ?></td>
                            <td><?php echo e($row['artikelgroep']); ?></td>
                            <td><?php echo e($row['reden']); ?></td>
                            <td><?php echo e($row['aantal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section>
        <h2>Verkoop per periode en productgroep</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo sortLink('Soort', 'soort'); ?></th>
                        <th><?php echo sortLink('Periode', 'periode'); ?></th>
                        <th><?php echo sortLink('Productgroep', 'artikelgroep'); ?></th>
                        <th><?php echo sortLink('Aantal', 'aantal'); ?></th>
                        <th><?php echo sortLink('Omzet', 'omzet'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($periodeRapport)): ?><tr><td colspan="5">Geen verkoop gevonden.</td></tr><?php endif; ?>
                <?php foreach ($periodeRapport as $row): ?>
                    <tr>
                        <td><?php echo e($row['soort']); ?></td>
                        <td><?php echo e($row['periode']); ?></td>
                        <td><?php echo e($row['artikelgroep']); ?></td>
                        <td><?php echo e($row['aantal']); ?></td>
                        <td>EUR <?php echo prijs($row['omzet']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Afschrijving details</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo sortLink('Datum', 'datum'); ?></th>
                        <th><?php echo sortLink('Product', 'omschrijving'); ?></th>
                        <th><?php echo sortLink('Reden', 'reden'); ?></th>
                        <th><?php echo sortLink('Aantal', 'aantal'); ?></th>
                        <th><?php echo sortLink('Medewerker', 'medewerker'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($afschrijvingDetails)): ?><tr><td colspan="5">Geen afschrijvingen gevonden.</td></tr><?php endif; ?>
                <?php foreach ($afschrijvingDetails as $row): ?>
                    <tr>
                        <td><?php echo e($row['datum']); ?></td>
                        <td><?php echo e($row['omschrijving']); ?></td>
                        <td><?php echo e($row['reden']); ?></td>
                        <td><?php echo e($row['aantal']); ?></td>
                        <td><?php echo e($row['medewerker']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Producten onder minimum</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo sortLink('Product', 'omschrijving'); ?></th>
                        <th><?php echo sortLink('Voorraad', 'aantal'); ?></th>
                        <th><?php echo sortLink('Minimum', 'minimumvoorraad'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($onderMinimum)): ?><tr><td colspan="3">Geen producten onder minimum.</td></tr><?php endif; ?>
                <?php foreach ($onderMinimum as $row): ?>
                    <tr>
                        <td><?php echo e($row['omschrijving']); ?></td>
                        <td><?php echo e($row['aantal']); ?></td>
                        <td><?php echo e($row['minimumvoorraad']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Huidige voorraad</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo sortLink('Product', 'omschrijving'); ?></th>
                        <th><?php echo sortLink('Groep', 'artikelgroep'); ?></th>
                        <th><?php echo sortLink('Voorraad', 'aantal'); ?></th>
                        <th><?php echo sortLink('Minimum', 'minimumvoorraad'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($voorraad as $row): ?>
                    <tr>
                        <td><?php echo e($row['omschrijving']); ?></td>
                        <td><?php echo e($row['artikelgroep']); ?></td>
                        <td><?php echo e($row['aantal']); ?></td>
                        <td><?php echo e($row['minimumvoorraad']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
