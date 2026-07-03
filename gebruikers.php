<?php
include 'inc/init.php';
requireRole('filiaalmanager');

$oGebruiker = new Gebruiker($dbconn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nieuwe gebruiker aanmaken met simpel wachtwoordbeleid.
    $inlognaam = isset($_POST['inlognaam']) ? trim($_POST['inlognaam']) : '';
    $wachtwoord = isset($_POST['wachtwoord']) ? $_POST['wachtwoord'] : '';
    $rolId = isset($_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;

    $sterkGenoeg = strlen($wachtwoord) >= 8
        && preg_match('/[A-Z]/', $wachtwoord)
        && preg_match('/[^a-zA-Z0-9]/', $wachtwoord);

    if ($inlognaam === '' || !$sterkGenoeg || $rolId < 1) {
        $_SESSION['error_gebruiker'] = 'Vul een gebruikersnaam, geldige rol en sterk wachtwoord in.';
    } else {
        try {
            $oGebruiker->create($inlognaam, $wachtwoord, $rolId);
            $_SESSION['msg_gebruiker'] = 'Gebruiker is toegevoegd.';
        } catch (PDOException $e) {
            $_SESSION['error_gebruiker'] = 'Gebruiker is niet toegevoegd. Mogelijk bestaat de naam al.';
        }
    }

    redirect('gebruikers.php');
}

$gebruikers = $oGebruiker->getAll();
// Rollen komen uit de database, zodat de lijst gelijk blijft met de SQL.
$rollen = $oGebruiker->getRollen();

include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Gebruikers</h1>
            <p class="muted">Simpel gebruikersbeheer voor bedrijfsleider en filiaalmanager.</p>
        </div>
    </header>

    <?php $msg = flash('msg_gebruiker'); ?>
    <?php $error = flash('error_gebruiker'); ?>
    <?php if ($msg !== ''): ?><p class="message success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="message error"><?php echo e($error); ?></p><?php endif; ?>

    <section class="report-grid">
        <article>
            <h2>Nieuwe gebruiker</h2>
            <form method="POST" class="form-card flat">
                <label for="inlognaam">Gebruikersnaam</label>
                <input type="text" name="inlognaam" id="inlognaam" required>

                <label for="wachtwoord">Wachtwoord</label>
                <input type="password" name="wachtwoord" id="wachtwoord" required>
                <p class="muted">Minimaal 8 tekens, 1 hoofdletter en 1 speciaal teken.</p>

                <label for="rol_id">Rol</label>
                <select name="rol_id" id="rol_id" required>
                    <?php foreach ($rollen as $rol): ?>
                        <option value="<?php echo e($rol['id']); ?>"><?php echo e($rol['naam']); ?></option>
                    <?php endforeach; ?>
                </select>

                <button class="btn primary" type="submit">Toevoegen</button>
            </form>
        </article>

        <article>
            <h2>Bestaande gebruikers</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Naam</th><th>Rol</th><th>Aangemaakt</th></tr></thead>
                    <tbody>
                    <?php foreach ($gebruikers as $gebruiker): ?>
                        <tr>
                            <td><?php echo e($gebruiker['inlognaam']); ?></td>
                            <td><?php echo e($gebruiker['rol']); ?></td>
                            <td><?php echo e($gebruiker['create_time']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
