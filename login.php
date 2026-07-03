<?php
include 'inc/init.php';

if (isIngelogd()) {
    redirect('dashboard.php');
}

include 'inc/header.php';
?>
<main class="main-content login-page">
    <div class="login-shell">
        <section class="login-card">
            <h1>Inloggen</h1>
            <p class="muted">Voorraad- en kassasysteem</p>

            <?php $error = flash('error_inlog'); ?>
            <?php if ($error !== ''): ?>
                <p class="message error"><?php echo e($error); ?></p>
            <?php endif; ?>

            <form action="authorisatie.php" method="POST">
                <label for="fInlog">Gebruikersnaam</label>
                <input type="text" name="inlognaam" id="fInlog" autocomplete="username" required>

                <label for="fWachtwoord">Wachtwoord</label>
                <input type="password" id="fWachtwoord" name="wachtwoord" autocomplete="current-password" required>

                <button type="submit" name="submit" class="btn primary">Inloggen</button>
            </form>
        </section>

        <aside class="quick-panel">
            <div id="quickCode">
                <h2>Snelle toegang</h2>
                <p class="muted">Vul de code in en druk op Enter.</p>
                <label for="snelCode">Code</label>
                <input type="password" id="snelCode" placeholder="Code">
            </div>

            <div id="quickUsers" hidden>
                <h2>Gebruikers</h2>
                <p class="muted">Klik op een naam om die in te vullen.</p>
                <div class="quick-user-head">
                    <span>id</span>
                    <span>naam</span>
                    <span>rol</span>
                </div>
                <button type="button" class="quick-user" data-username="bob">
                    <span>1</span><span>bob</span><span>bedrijfsleider</span>
                </button>
                <button type="button" class="quick-user" data-username="toos">
                    <span>2</span><span>toos</span><span>kassamedewerker</span>
                </button>
                <button type="button" class="quick-user" data-username="filiaal">
                    <span>3</span><span>filiaal</span><span>filiaalmanager</span>
                </button>
                <button type="button" class="quick-user" data-username="magazijn">
                    <span>4</span><span>magazijn</span><span>magazijnchef</span>
                </button>
                <button type="button" class="quick-user" data-username="medewerker">
                    <span>5</span><span>medewerker</span><span>magazijnmedewerker</span>
                </button>
                <button type="button" class="btn small" id="quickBack">Terug</button>
            </div>
        </aside>
    </div>
</main>
<script>
var snelCode = document.getElementById('snelCode');
var quickCode = document.getElementById('quickCode');
var quickUsers = document.getElementById('quickUsers');
var quickBack = document.getElementById('quickBack');
var inlognaam = document.getElementById('fInlog');
var wachtwoord = document.getElementById('fWachtwoord');

snelCode.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter') {
        return;
    }

    event.preventDefault();
    if (snelCode.value === '123456') {
        quickCode.hidden = true;
        quickUsers.hidden = false;
    }
});

snelCode.addEventListener('input', function () {
    quickCode.hidden = false;
    quickUsers.hidden = true;
});

quickBack.addEventListener('click', function () {
    snelCode.value = '';
    quickCode.hidden = false;
    quickUsers.hidden = true;
    snelCode.focus();
});

quickUsers.addEventListener('click', function (event) {
    var knop = event.target.closest('.quick-user');

    if (!knop) {
        return;
    }

    inlognaam.value = knop.dataset.username;
    wachtwoord.value = '';
    wachtwoord.focus();
});
</script>
<?php include 'inc/footer.php'; ?>
