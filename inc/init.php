<?php
// Dit bestand wordt bijna overal ingeladen.
// Hier starten we de sessie en laden we alle classes/helpers.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../conn/database.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../class/Gebruiker.php';
require_once __DIR__ . '/../class/Product.php';
require_once __DIR__ . '/../class/Logging.php';
require_once __DIR__ . '/../class/Verkoop.php';

$publicPages = array('login.php', 'authorisatie.php', 'index.php');
$currentPage = basename($_SERVER['PHP_SELF']);

// Alles behalve de publieke pagina's vereist een login.
if (!in_array($currentPage, $publicPages)) {
    requireLogin();
}
