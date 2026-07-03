<?php
include 'inc/init.php';
requireRole('magazijnchef');
include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Voorraad importeren</h1>
            <p class="muted">Gebruik een CSV- of Excel-bestand met de juiste voorraadkolommen.</p>
        </div>
        <a class="btn" href="voorraad.php">Terug naar voorraad</a>
    </header>

    <?php $msg = flash('msg_import'); ?>
    <?php $error = flash('error_import'); ?>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <form action="dataverwerken.php" method="POST" class="form-card" enctype="multipart/form-data">
        <input type="hidden" name="action" value="ImportVoorraad">
        <label for="csvbestand">CSV- of Excel-bestand</label>
        <input type="file" name="csvbestand" id="csvbestand" accept=".csv,.xlsx" required>
        <button class="btn primary" type="submit" name="submit">Importeren</button>
    </form>
</main>
<?php include 'inc/footer.php'; ?>
