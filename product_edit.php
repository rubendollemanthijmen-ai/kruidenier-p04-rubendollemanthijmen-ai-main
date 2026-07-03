<?php
include 'inc/init.php';
requireRole(array('filiaalmanager', 'magazijnchef'));

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$oProduct = new Product($dbconn);
// Product ophalen dat bewerkt moet worden.
$product = $oProduct->findOneById($productId);

if (!$product) {
    $_SESSION['error_voorraad'] = 'Product is niet gevonden.';
    redirect('voorraad.php');
}

$groepen = $oProduct->getProductGroups();
// Alleen filiaalmanager mag voorraad handmatig aanpassen.
$canEditVoorraad = heeftRol('filiaalmanager');

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Product bewerken</h1>
            <p class="muted"><?php echo e($product['artikelnummer']); ?> - <?php echo e($product['omschrijving']); ?></p>
        </div>
        <a class="btn" href="voorraad.php">Terug naar voorraad</a>
    </header>

    <form action="dataverwerken.php" method="POST" class="form-card">
        <input type="hidden" name="action" value="UpdateProduct">
        <input type="hidden" name="id" value="<?php echo e($product['id']); ?>">

        <label for="artikelnummer">Artikelnummer</label>
        <input type="text" name="artikelnummer" id="artikelnummer" value="<?php echo e($product['artikelnummer']); ?>" readonly>

        <label for="omschrijving">Omschrijving</label>
        <input type="text" name="omschrijving" id="omschrijving" value="<?php echo e($product['omschrijving']); ?>" maxlength="50" required>

        <label for="leverancier">Leverancier</label>
        <input type="text" name="leverancier" id="leverancier" value="<?php echo e($product['leverancier']); ?>" maxlength="50" required>

        <label for="artikelgroep">Artikelgroep</label>
        <input list="groepen" type="text" name="artikelgroep" id="artikelgroep" value="<?php echo e($product['artikelgroep']); ?>" maxlength="50" required>
        <datalist id="groepen">
            <?php while ($groep = $groepen->fetch()): ?>
                <option value="<?php echo e($groep['artikelgroep']); ?>">
            <?php endwhile; ?>
        </datalist>

        <label for="eenheid">Eenheid</label>
        <input type="text" name="eenheid" id="eenheid" value="<?php echo e($product['eenheid']); ?>" maxlength="10" required>

        <label for="prijs">Prijs</label>
        <input type="text" name="prijs" id="prijs" value="<?php echo e(str_replace('.', ',', $product['prijs'])); ?>" required>

        <label for="aantal">Voorraad</label>
        <input type="number" name="aantal" id="aantal" min="0" value="<?php echo e($product['aantal']); ?>" <?php echo $canEditVoorraad ? '' : 'readonly'; ?> required>
        <?php if (!$canEditVoorraad): ?>
            <p class="muted">Alleen bedrijfsleider of filiaalmanager mag voorraad handmatig aanpassen.</p>
        <?php endif; ?>

        <label for="minimumvoorraad">Minimumvoorraad</label>
        <input type="number" name="minimumvoorraad" id="minimumvoorraad" min="0" value="<?php echo e($product['minimumvoorraad']); ?>" required>

        <button class="btn primary" type="submit">Bewaren</button>
    </form>
</main>
<?php include 'inc/footer.php'; ?>
