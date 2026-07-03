<?php
function isIngelogd()
{
    // Deze sessiewaarde wordt gezet na een goede login.
    return isset($_SESSION['ingelogd']) && $_SESSION['ingelogd'] === true;
}

function huidigeRol()
{
    // Rol altijd klein maken zodat vergelijken makkelijker is.
    return isset($_SESSION['rol']) ? strtolower(trim($_SESSION['rol'])) : '';
}

function huidigeGebruikerId()
{
    // Nodig voor logs, afboeken en verkopen.
    return isset($_SESSION['gebruiker_id']) ? (int) $_SESSION['gebruiker_id'] : null;
}

function heeftRol($rollen)
{
    // Je mag een losse rol of een lijst met rollen meegeven.
    if (!is_array($rollen)) {
        $rollen = array($rollen);
    }

    $rol = huidigeRol();

    // De bedrijfsleider mag overal bij.
    if ($rol === 'bedrijfsleider') {
        return true;
    }

    return in_array($rol, array_map('strtolower', $rollen));
}

function requireLogin()
{
    // Niet ingelogd betekent terug naar het inlogscherm.
    if (!isIngelogd()) {
        header('location: login.php');
        exit;
    }
}

function requireRole($rollen)
{
    // Eerst controleren of iemand is ingelogd, daarna de rol.
    requireLogin();

    if (!heeftRol($rollen)) {
        $_SESSION['error_auth'] = 'U heeft geen rechten voor deze pagina.';
        header('location: dashboard.php');
        exit;
    }
}
