<?php
include 'inc/init.php';
requireRole('filiaalmanager');

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$oProduct = new Product($dbconn);
// Eerst product ophalen, daarna pas verwijderen bevestigen.
$product = $oProduct->findOneById($productId);

if (!$product) {
    $_SESSION['error_voorraad'] = 'Product is niet gevonden.';
    redirect('voorraad.php');
}

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Product verwijderen</h1>
            <p class="muted"><?php echo e($product['artikelnummer']); ?> - <?php echo e($product['omschrijving']); ?></p>
        </div>
        <a class="btn" href="voorraad.php">Terug naar voorraad</a>
    </header>

    <section class="form-card">
        <p class="message error">
            Weet u zeker dat u dit product wilt verwijderen?
            <?php if ((int) $product['aantal'] > 0): ?>
                De huidige voorraad is <?php echo e($product['aantal']); ?> <?php echo e($product['eenheid']); ?>.
            <?php endif; ?>
        </p>

        <form action="dataverwerken.php" method="POST" class="inline-form">
            <input type="hidden" name="action" value="DeleteProduct">
            <input type="hidden" name="id" value="<?php echo e($product['id']); ?>">
            <button class="btn danger" type="submit" name="verwijderen" value="1">Verwijderen</button>
            <a class="btn" href="voorraad.php">Terug</a>
        </form>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
