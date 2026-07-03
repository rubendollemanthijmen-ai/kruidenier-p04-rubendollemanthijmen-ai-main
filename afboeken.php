<?php
include 'inc/init.php';
requireRole(array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'));

$oProduct = new Product($dbconn);
// Alleen deze vaste redenen zijn toegestaan.
$redenen = array('Breuk', 'Over datum', 'Onverkoopbaar');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Afboeken verlaagt de voorraad en schrijft een afschrijving weg.
    $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $aantal = isset($_POST['aantal']) ? (int) $_POST['aantal'] : 0;
    $reden = isset($_POST['reden']) ? $_POST['reden'] : '';
    $opmerking = isset($_POST['opmerking']) ? trim($_POST['opmerking']) : '';

    if (!in_array($reden, $redenen)) {
        $_SESSION['error_afboeken'] = 'Kies een geldige reden.';
    } elseif ($oProduct->afboeken($productId, $aantal, $reden, $opmerking, huidigeGebruikerId())) {
        $_SESSION['msg_afboeken'] = 'Product is afgeboekt.';
    } else {
        $_SESSION['error_afboeken'] = 'Afboeken is niet gelukt. Controleer de voorraad.';
    }

    redirect('afboeken.php');
}

$producten = $oProduct->getAll('', 500);

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Afboeken</h1>
            <p class="muted">Boek producten af bij breuk, over datum of onverkoopbaar.</p>
        </div>
    </header>

    <?php $msg = flash('msg_afboeken'); ?>
    <?php $error = flash('error_afboeken'); ?>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <form method="POST" class="form-card">
        <label for="product_id">Product</label>
        <select name="product_id" id="product_id" required>
            <?php foreach ($producten as $product): ?>
                <option value="<?php echo e($product['id']); ?>">
                    <?php echo e($product['artikelnummer'] . ' - ' . $product['omschrijving'] . ' (voorraad: ' . $product['aantal'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="aantal">Aantal</label>
        <input type="number" name="aantal" id="aantal" min="1" required>

        <label for="reden">Reden</label>
        <select name="reden" id="reden" required>
            <?php foreach ($redenen as $reden): ?>
                <option value="<?php echo e($reden); ?>"><?php echo e($reden); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="opmerking">Opmerking</label>
        <textarea name="opmerking" id="opmerking" rows="4"></textarea>

        <button class="btn primary" type="submit">Afboeken</button>
    </form>
</main>
<?php include 'inc/footer.php'; ?>
