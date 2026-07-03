<?php
include 'inc/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$inlognaam = isset($_POST['inlognaam']) ? trim($_POST['inlognaam']) : '';
$wachtwoord = isset($_POST['wachtwoord']) ? $_POST['wachtwoord'] : '';

if ($dbconn === null) {
    $_SESSION['error_inlog'] = 'Databaseverbinding is niet gelukt.';
    redirect('login.php');
}

$oUser = new Gebruiker($dbconn);
$result = $oUser->getAuthorisation($inlognaam, $wachtwoord);

if ($result) {
    // De gegevens uit de database worden in de sessie gezet.
    $_SESSION['gebruiker_id'] = $oUser->id;
    $_SESSION['inlognaam'] = $oUser->inlognaam;
    $_SESSION['rol'] = $oUser->rol;
    $_SESSION['ingelogd'] = true;

    // Voor de opdracht loggen we wie er inlogt in log_import.
    $oLog = new Logging($dbconn);
    $oLog->LoginLog($oUser->inlognaam);

    redirect('dashboard.php');
}

$_SESSION['error_inlog'] = 'Gebruikersnaam of wachtwoord is niet juist.';
redirect('login.php');
