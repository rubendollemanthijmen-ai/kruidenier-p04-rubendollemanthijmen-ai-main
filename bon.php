<?php
include 'inc/init.php';
requireRole('kassamedewerker');

// Laatste bon komt uit de sessie nadat er is betaald.
$bon = isset($_SESSION['laatste_bon']) ? $_SESSION['laatste_bon'] : null;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kassabon</title>
    <link rel="stylesheet" type="text/css" href="css/style.css">
</head>
<body class="receipt-body">
    <main class="paper-receipt">
        <?php if (!$bon): ?>
            <h1>Geen bon gevonden</h1>
            <p>Er is nog geen betaling afgerond.</p>
        <?php else: ?>
            <header>
                <h1>Vaatje Buskruit</h1>
                <p>Kassabon #<?php echo e($bon['transactie_id']); ?></p>
                <p><?php echo e($bon['datum']); ?></p>
            </header>

            <section class="receipt-meta">
                <p><span>Betaalmethode</span><strong><?php echo e($bon['betaalmethode']); ?></strong></p>
                <p><span>Verkoper</span><strong><?php echo e($bon['verkoper']); ?></strong></p>
                <p><span>BTW</span><strong><?php echo e(btwPercentage()); ?>%</strong></p>
            </section>

            <section class="paper-lines">
                <?php foreach ($bon['regels'] as $regel): ?>
                    <div class="paper-line">
                        <div>
                            <strong><?php echo e($regel['omschrijving']); ?></strong>
                            <span><?php echo e($regel['aantal']); ?> x EUR <?php echo prijs($regel['prijs']); ?> incl</span>
                        </div>
                        <div class="right">
                            <span>excl EUR <?php echo prijs($regel['subtotaal_ex_btw']); ?></span>
                            <span>btw EUR <?php echo prijs($regel['subtotaal_btw']); ?></span>
                            <strong>EUR <?php echo prijs($regel['subtotaal']); ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="paper-total">
                <p><span>Subtotaal excl btw</span><strong>EUR <?php echo prijs($bon['totaal_ex_btw']); ?></strong></p>
                <p><span>BTW <?php echo e(btwPercentage()); ?>%</span><strong>EUR <?php echo prijs($bon['totaal_btw']); ?></strong></p>
                <p class="grand-total"><span>Totaal incl btw</span><strong>EUR <?php echo prijs($bon['totaal']); ?></strong></p>
            </section>

            <footer>
                <p>Bedankt voor uw aankoop.</p>
                <button class="btn primary" onclick="window.print()">Print bon</button>
                <button class="btn" onclick="window.close()">Sluiten</button>
            </footer>
        <?php endif; ?>
    </main>
</body>
</html>
