<?php
include 'inc/init.php';
requireRole('kassamedewerker');

if (!isset($_SESSION['kassa'])) {
    // De kassabon staat tijdelijk in de sessie totdat er betaald wordt.
    $_SESSION['kassa'] = array();
}

$oProduct = new Product($dbconn);

function maakKassaBon($oProduct)
{
    // Maakt van de sessie een leesbare bon met btw-bedragen.
    $bon = array();
    $totaal = 0;

    foreach ($_SESSION['kassa'] as $productId => $aantal) {
        $product = $oProduct->findOneById($productId);

        if (!$product) {
            continue;
        }

        $subtotaal = (float) $product['prijs'] * (int) $aantal;
        $product['bon_aantal'] = (int) $aantal;
        $product['subtotaal'] = $subtotaal;
        $product['subtotaal_ex_btw'] = prijsExBtw($subtotaal);
        $product['subtotaal_btw'] = btwBedrag($subtotaal);
        $bon[] = $product;
        $totaal += $subtotaal;
    }

    $totaal = roundToFiveCents($totaal);

    return array(
        'bon' => $bon,
        'totaal' => $totaal,
        'totaal_ex_btw' => prijsExBtw($totaal),
        'totaal_btw' => btwBedrag($totaal)
    );
}

function renderKassaBon($data)
{
    // Dit stukje HTML wordt ook gebruikt bij AJAX, daarom staat het in een functie.
    $bon = $data['bon'];
    $totaal = $data['totaal'];
    $totaalExBtw = $data['totaal_ex_btw'];
    $totaalBtw = $data['totaal_btw'];

    ob_start();
    ?>
    <aside class="receipt kassa-receipt" id="kassaReceipt">
        <div class="receipt-title">Kassabon</div>

        <div class="receipt-summary">
            <div><span>Subtotaal excl btw</span><strong>EUR <?php echo prijs($totaalExBtw); ?></strong></div>
            <div><span>BTW <?php echo e(btwPercentage()); ?>%</span><strong>EUR <?php echo prijs($totaalBtw); ?></strong></div>
            <div class="receipt-total"><span>Totaal incl btw</span><strong>EUR <?php echo prijs($totaal); ?></strong></div>
        </div>

        <form method="POST" class="pay-buttons">
            <input type="hidden" name="actie" value="betalen">
            <button class="btn primary" type="submit" name="betaalmethode" value="pin">Pin</button>
            <button class="btn primary" type="submit" name="betaalmethode" value="contant">Contant</button>
        </form>

        <?php if (!empty($bon)): ?>
            <form method="POST" class="receipt-clear-form" data-kassa-ajax="1">
                <input type="hidden" name="actie" value="legen">
                <button class="btn" type="submit">Bon legen</button>
            </form>
        <?php endif; ?>

        <?php if (empty($bon)): ?>
            <p class="muted empty-receipt">Nog geen producten op de bon.</p>
        <?php else: ?>
            <div class="receipt-lines" id="receiptLines">
                <?php foreach ($bon as $regel): ?>
                    <div class="receipt-line">
                        <div>
                            <strong><?php echo e($regel['omschrijving']); ?></strong>
                            <span><?php echo e($regel['bon_aantal']); ?> x incl EUR <?php echo prijs($regel['prijs']); ?></span>
                            <div class="qty-buttons">
                                <form method="POST" data-kassa-ajax="1">
                                    <input type="hidden" name="actie" value="min">
                                    <input type="hidden" name="product_id" value="<?php echo e($regel['id']); ?>">
                                    <button class="btn small" type="submit">-1</button>
                                </form>
                                <form method="POST" data-kassa-ajax="1">
                                    <input type="hidden" name="actie" value="plus">
                                    <input type="hidden" name="product_id" value="<?php echo e($regel['id']); ?>">
                                    <button class="btn small" type="submit">+1</button>
                                </form>
                            </div>
                        </div>
                        <div class="receipt-line-actions">
                            <div class="price-stack right">
                                <span class="price-ex">excl EUR <?php echo prijs($regel['subtotaal_ex_btw']); ?></span>
                                <span class="price-btw">btw EUR <?php echo prijs($regel['subtotaal_btw']); ?></span>
                                <span class="price-incl">incl EUR <?php echo prijs($regel['subtotaal']); ?></span>
                            </div>
                            <form method="POST" data-kassa-ajax="1">
                                <input type="hidden" name="actie" value="verwijderen">
                                <input type="hidden" name="product_id" value="<?php echo e($regel['id']); ?>">
                                <button class="btn small danger" type="submit">X</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>
    <?php
    return ob_get_clean();
}

function klaarMetKassaActie($oProduct, $bericht, $type)
{
    // Bij AJAX verversen we alleen de kassabon rechts, niet de hele pagina.
    if (isset($_POST['ajax']) && $_POST['ajax'] === '1') {
        header('Content-Type: application/json');
        echo json_encode(array(
            'receipt' => renderKassaBon(maakKassaBon($oProduct)),
            'message' => $bericht,
            'type' => $type
        ));
        exit;
    }

    if ($bericht !== '') {
        $_SESSION[$type === 'error' ? 'error_kassa' : 'msg_kassa'] = $bericht;
    }

    redirect('kassa.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Alle knoppen in de kassa sturen een simpele actie mee.
    $actie = isset($_POST['actie']) ? $_POST['actie'] : '';

    if ($actie === 'toevoegen') {
        // Product toevoegen aan de kassabon.
        $productId = (int) $_POST['product_id'];
        $aantal = max(1, (int) $_POST['aantal']);
        $product = $oProduct->findOneById($productId);
        $huidig = isset($_SESSION['kassa'][$productId]) ? (int) $_SESSION['kassa'][$productId] : 0;

        if (!$product) {
            klaarMetKassaActie($oProduct, 'Product is niet gevonden.', 'error');
        }

        if ($huidig + $aantal > (int) $product['aantal']) {
            klaarMetKassaActie($oProduct, 'Te weinig voorraad voor ' . $product['omschrijving'] . '.', 'error');
        }

        $_SESSION['kassa'][$productId] = $huidig + $aantal;
        klaarMetKassaActie($oProduct, 'Product toegevoegd aan de bon.', 'success');
    }

    if ($actie === 'verwijderen') {
        unset($_SESSION['kassa'][(int) $_POST['product_id']]);
        klaarMetKassaActie($oProduct, 'Product verwijderd van de bon.', 'success');
    }

    if ($actie === 'plus') {
        $productId = (int) $_POST['product_id'];
        $product = $oProduct->findOneById($productId);
        $huidig = isset($_SESSION['kassa'][$productId]) ? (int) $_SESSION['kassa'][$productId] : 0;

        if ($product && $huidig + 1 <= (int) $product['aantal']) {
            $_SESSION['kassa'][$productId] = $huidig + 1;
            klaarMetKassaActie($oProduct, 'Aantal verhoogd.', 'success');
        }

        klaarMetKassaActie($oProduct, 'Te weinig voorraad.', 'error');
    }

    if ($actie === 'min') {
        $productId = (int) $_POST['product_id'];

        if (isset($_SESSION['kassa'][$productId])) {
            $_SESSION['kassa'][$productId]--;

            if ($_SESSION['kassa'][$productId] <= 0) {
                unset($_SESSION['kassa'][$productId]);
            }
        }

        klaarMetKassaActie($oProduct, 'Aantal verlaagd.', 'success');
    }

    if ($actie === 'legen') {
        $_SESSION['kassa'] = array();
        klaarMetKassaActie($oProduct, 'Bon is leeggemaakt.', 'success');
    }

    if ($actie === 'betalen') {
        // Bij betalen wordt de verkoop opgeslagen en gaat voorraad omlaag.
        $betaalmethode = isset($_POST['betaalmethode']) ? $_POST['betaalmethode'] : 'pin';
        $betaalmethode = in_array($betaalmethode, array('pin', 'contant')) ? $betaalmethode : 'pin';

        if (empty($_SESSION['kassa'])) {
            $_SESSION['error_kassa'] = 'De kassabon is leeg.';
            redirect('kassa.php');
        }

        $regels = array();
        foreach ($_SESSION['kassa'] as $productId => $aantal) {
            $regels[] = array('product_id' => (int) $productId, 'aantal' => (int) $aantal);
        }

        try {
            $verkoop = new Verkoop($dbconn);
            $_SESSION['laatste_bon'] = $verkoop->maakVerkoop($regels, $betaalmethode, huidigeGebruikerId());
            $_SESSION['laatste_bon']['verkoper'] = isset($_SESSION['inlognaam']) ? $_SESSION['inlognaam'] : '';
            $_SESSION['bon_openen'] = true;
            $_SESSION['kassa'] = array();
            $_SESSION['msg_kassa'] = 'Betaling is opgeslagen.';
        } catch (Exception $e) {
            $_SESSION['error_kassa'] = $e->getMessage();
        }

        redirect('kassa.php');
    }
}

$zoek = isset($_GET['zoek']) ? trim($_GET['zoek']) : '';
// Producten links en kassabon rechts klaarzetten.
$producten = $oProduct->getAll($zoek, 30);
$bonData = maakKassaBon($oProduct);
$laatsteBon = isset($_SESSION['laatste_bon']) ? $_SESSION['laatste_bon'] : null;
$bonOpenen = isset($_SESSION['bon_openen']) && $_SESSION['bon_openen'] === true;
unset($_SESSION['bon_openen']);

include 'inc/header.php';
?>
<main class="main-content kassa-page">
    <?php $msg = flash('msg_kassa'); ?>
    <?php $error = flash('error_kassa'); ?>
    <p id="kassaAjaxMessage" class="message" hidden></p>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <?php if ($laatsteBon && $msg !== ''): ?>
        <p class="message success">Bon is gemaakt. <a href="bon.php" target="_blank">Open bonnetje</a></p>
    <?php endif; ?>

    <section class="kassa-layout">
        <div class="kassa-products">
            <section class="kassa-stats">
                <article class="stat-card">
                    <span class="stat-label">Producten</span>
                    <strong><?php echo e(count($producten)); ?></strong>
                </article>
                <article class="stat-card">
                    <span class="stat-label">BTW</span>
                    <strong><?php echo e(btwPercentage()); ?>%</strong>
                </article>
                <article class="stat-card">
                    <span class="stat-label">Status</span>
                    <strong>Open</strong>
                </article>
            </section>

            <form method="GET" class="toolbar">
                <label for="zoek">Zoeken</label>
                <input type="text" id="zoek" name="zoek" value="<?php echo e($zoek); ?>" placeholder="Naam of artikelnummer">
                <button class="btn primary" type="submit">Zoeken</button>
                <?php if ($zoek !== ''): ?><a class="btn" href="kassa.php">Wissen</a><?php endif; ?>
            </form>

            <section class="product-card-grid">
                <?php foreach ($producten as $product): ?>
                    <article class="product-card">
                        <h2><?php echo e($product['omschrijving']); ?></h2>
                        <p class="muted"><?php echo e($product['eenheid']); ?> - voorraad <?php echo e($product['aantal']); ?></p>
                        <div class="price-stack">
                            <span class="price-ex">excl EUR <?php echo prijs(prijsExBtw($product['prijs'])); ?></span>
                            <span class="price-btw">btw EUR <?php echo prijs(btwBedrag($product['prijs'])); ?></span>
                            <span class="price-incl">incl EUR <?php echo prijs($product['prijs']); ?></span>
                        </div>
                        <form method="POST" class="product-add-form" data-kassa-ajax="1">
                            <input type="hidden" name="actie" value="toevoegen">
                            <input type="hidden" name="product_id" value="<?php echo e($product['id']); ?>">
                            <input type="number" name="aantal" min="1" value="1" class="small-input">
                            <button class="btn small primary" type="submit">Toevoegen</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>

        <?php echo renderKassaBon($bonData); ?>
    </section>
<script>
function setupReceiptScroll() {
    var receiptLines = document.getElementById('receiptLines');

    function updateReceiptScrollColor() {
        if (!receiptLines) {
            return;
        }

        var maxScroll = receiptLines.scrollHeight - receiptLines.clientHeight;
        var progress = maxScroll > 0 ? receiptLines.scrollTop / maxScroll : 0;

        receiptLines.style.setProperty('--scroll-orange-top', (progress * 0.35).toFixed(2));
        receiptLines.style.setProperty('--scroll-orange-bottom', progress.toFixed(2));
    }

    if (receiptLines) {
        receiptLines.addEventListener('scroll', updateReceiptScrollColor);
        updateReceiptScrollColor();
    }
}

function showKassaMessage(text, type) {
    var message = document.getElementById('kassaAjaxMessage');

    if (!message) {
        return;
    }

    message.hidden = text === '';
    message.className = 'message ' + (type === 'error' ? 'error' : 'success');
    message.textContent = text;
}

document.addEventListener('submit', function (event) {
    // Alleen formulieren met data-kassa-ajax verversen via fetch.
    var form = event.target.closest('form[data-kassa-ajax="1"]');

    if (!form) {
        return;
    }

    event.preventDefault();

    var data = new FormData(form);
    data.append('ajax', '1');

    fetch('kassa.php', {
        method: 'POST',
        body: data
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            var receipt = document.getElementById('kassaReceipt');
            receipt.outerHTML = data.receipt;
            showKassaMessage(data.message, data.type);
            setupReceiptScroll();
        });
});

setupReceiptScroll();
</script>
<?php if ($bonOpenen): ?>
<script>
window.open('bon.php', '_blank');
</script>
<?php endif; ?>
</main>
<?php include 'inc/footer.php'; ?>
