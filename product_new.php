<?php
include 'inc/init.php';
requireRole('filiaalmanager');

$oProduct = new Product($dbconn);
// Bestaande groepen worden gebruikt als invulhulp.
$groepen = $oProduct->getProductGroups();

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Product toevoegen</h1>
            <p class="muted">Maak een nieuw product aan.</p>
        </div>
        <a class="btn" href="voorraad.php">Terug naar voorraad</a>
    </header>

    <form action="dataverwerken.php" method="POST" class="form-card">
        <input type="hidden" name="action" value="NewProduct">

        <label for="artikelnummer">Artikelnummer</label>
        <input type="number" name="artikelnummer" id="artikelnummer" required>

        <label for="omschrijving">Omschrijving</label>
        <input type="text" name="omschrijving" id="omschrijving" maxlength="50" required>

        <label for="leverancier">Leverancier</label>
        <input type="text" name="leverancier" id="leverancier" maxlength="50" required>

        <label for="artikelgroep">Artikelgroep</label>
        <input list="groepen" type="text" name="artikelgroep" id="artikelgroep" maxlength="50" required>
        <datalist id="groepen">
            <?php while ($groep = $groepen->fetch()): ?>
                <option value="<?php echo e($groep['artikelgroep']); ?>">
            <?php endwhile; ?>
        </datalist>

        <label for="eenheid">Eenheid</label>
        <input type="text" name="eenheid" id="eenheid" maxlength="10" required>

        <label for="prijs">Prijs</label>
        <input type="text" name="prijs" id="prijs" placeholder="1,99" required>

        <label for="aantal">Voorraad</label>
        <input type="number" name="aantal" id="aantal" min="0" required>

        <label for="minimumvoorraad">Minimumvoorraad</label>
        <input type="number" name="minimumvoorraad" id="minimumvoorraad" min="0" value="6" required>

        <button class="btn primary" type="submit">Bewaren</button>
    </form>
</main>
<?php include 'inc/footer.php'; ?>
