<?php
include 'inc/init.php';
requireRole(array('filiaalmanager', 'kassamedewerker', 'magazijnchef', 'magazijnmedewerker'));
include 'inc/header.php';

$zoek = isset($_GET['zoek']) ? trim($_GET['zoek']) : '';
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$start = ($page - 1) * RECORDS_PER_PAGE;
$oProduct = new Product($dbconn);

// Producten ophalen voor deze pagina en zoekterm.
$totalRows = $oProduct->getCountProduct($zoek);
$totalPages = max(1, (int) ceil($totalRows / RECORDS_PER_PAGE));
$result = $oProduct->getProductPerPage($start, RECORDS_PER_PAGE, $zoek);
$canEdit = heeftRol(array('filiaalmanager', 'magazijnchef'));
$canDelete = heeftRol('filiaalmanager');
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Voorraad</h1>
            <p class="muted">Producten zoeken, bekijken en beheren.</p>
        </div>
        <div class="actions">
            <?php if (heeftRol('filiaalmanager')): ?>
                <a class="btn primary" href="product_new.php">Product toevoegen</a>
            <?php endif; ?>
            <?php if (heeftRol('magazijnchef')): ?>
                <a class="btn" href="voorraad_import.php">CSV import</a>
            <?php endif; ?>
        </div>
    </header>

    <?php $msg = flash('msg_voorraad'); ?>
    <?php $error = flash('error_voorraad'); ?>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <form method="GET" class="toolbar">
        <label for="zoek">Zoeken</label>
        <input type="text" id="zoek" name="zoek" value="<?php echo e($zoek); ?>" placeholder="Naam of artikelnummer">
        <button class="btn primary" type="submit">Zoeken</button>
        <?php if ($zoek !== ''): ?><a class="btn" href="voorraad.php">Wissen</a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Artikelnummer</th>
                    <th>Omschrijving</th>
                    <th>Leverancier</th>
                    <th>Artikelgroep</th>
                    <th>Eenheid</th>
                    <th>Prijs</th>
                    <th>Voorraad</th>
                    <th>Minimum</th>
                    <th>Actie</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->rowCount() > 0): ?>
                <?php while ($row = $result->fetch()): ?>
                    <tr class="<?php echo ((int) $row['aantal'] <= (int) $row['minimumvoorraad']) ? 'low-stock' : ''; ?>">
                        <td><?php echo e($row['artikelnummer']); ?></td>
                        <td><?php echo e($row['omschrijving']); ?></td>
                        <td><?php echo e($row['leverancier']); ?></td>
                        <td><?php echo e($row['artikelgroep']); ?></td>
                        <td><?php echo e($row['eenheid']); ?></td>
                        <td>
                            <div class="price-stack">
                                <span class="price-ex">excl EUR <?php echo prijs(prijsExBtw($row['prijs'])); ?></span>
                                <span class="price-btw">btw EUR <?php echo prijs(btwBedrag($row['prijs'])); ?></span>
                                <span class="price-incl">incl EUR <?php echo prijs($row['prijs']); ?></span>
                            </div>
                        </td>
                        <td><?php echo e($row['aantal']); ?></td>
                        <td><?php echo e($row['minimumvoorraad']); ?></td>
                        <td class="table-actions">
                            <?php if ($canEdit): ?><a class="btn small" href="product_edit.php?id=<?php echo e($row['id']); ?>">Bewerken</a><?php endif; ?>
                            <?php if ($canDelete): ?><a class="btn small danger" href="product_delete.php?id=<?php echo e($row['id']); ?>">Verwijderen</a><?php endif; ?>
                            <?php if (!$canEdit && !$canDelete): ?>-<?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9">Geen producten gevonden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a class="<?php echo $i === $page ? 'curPage' : ''; ?>" href="voorraad.php?zoek=<?php echo urlencode($zoek); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</main>
<?php include 'inc/footer.php'; ?>
