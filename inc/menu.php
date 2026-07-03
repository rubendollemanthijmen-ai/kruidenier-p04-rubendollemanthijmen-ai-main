<?php
// Menu wordt alleen getoond als iemand is ingelogd.
if (!isIngelogd()) {
    return;
}

$current = basename($_SERVER['PHP_SELF']);

if (!function_exists('menuItem')) {
    function menuItem($bestand, $tekst)
    {
        // Active class zorgt dat je ziet op welke pagina je zit.
        global $current;
        $class = $current === $bestand ? ' class="active"' : '';
        return '<a' . $class . ' href="' . $bestand . '">' . e($tekst) . '</a>';
    }
}
?>
<nav class="topnav">
    <a class="brand" href="dashboard.php">
        <span class="brand-logo-wrap"><img src="img/Buiskruit.png" alt=""></span>
        <span>Vaatje Buskruit</span>
    </a>
    <div class="nav-links">
        <?php echo menuItem('dashboard.php', 'Dashboard'); ?>
        <?php if (heeftRol(array('filiaalmanager', 'kassamedewerker', 'magazijnchef', 'magazijnmedewerker'))) echo menuItem('voorraad.php', 'Voorraad'); ?>
        <?php if (heeftRol('kassamedewerker')) echo menuItem('kassa.php', 'Kassa'); ?>
        <?php if (heeftRol('filiaalmanager')) echo menuItem('product_new.php', 'Product toevoegen'); ?>
        <?php if (heeftRol('magazijnchef')) echo menuItem('voorraad_import.php', 'Import'); ?>
        <?php if (heeftRol(array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'))) echo menuItem('afboeken.php', 'Afboeken'); ?>
        <?php if (heeftRol(array('filiaalmanager', 'kassamedewerker', 'magazijnchef'))) echo menuItem('bestellijst.php', 'Bestellijst'); ?>
        <?php if (heeftRol(array('filiaalmanager', 'magazijnchef', 'magazijnmedewerker'))) echo menuItem('rapportages.php', 'Rapportages'); ?>
        <?php if (heeftRol('filiaalmanager')) echo menuItem('gebruikers.php', 'Gebruikers'); ?>
        <?php echo menuItem('contact.php', 'Contact'); ?>
    </div>
    <div class="nav-user">
        <span><?php echo e($_SESSION['inlognaam']); ?> (<?php echo e($_SESSION['rol']); ?>)</span>
        <a href="uitloggen.php">Uitloggen</a>
    </div>
</nav>
