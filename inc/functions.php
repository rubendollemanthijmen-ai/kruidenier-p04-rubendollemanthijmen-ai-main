<?php
function e($waarde)
{
    // Veilig tekst tonen in HTML.
    return htmlspecialchars((string) $waarde, ENT_QUOTES, 'UTF-8');
}

function getFileExtension($name)
{
    // Haal alleen de extensie op, bijvoorbeeld csv of xlsx.
    $n = strrpos($name, '.');
    return ($n === false) ? '' : strtolower(substr($name, $n + 1));
}

function prijs($bedrag)
{
    // Nederlandse prijsnotatie.
    return number_format((float) $bedrag, 2, ',', '.');
}

function btwPercentage()
{
    // Voor dit project gebruiken we overal 21 procent btw.
    return 21;
}

function prijsExBtw($prijsInclBtw)
{
    // Reken een prijs inclusief btw terug naar exclusief btw.
    return (float) $prijsInclBtw / (1 + (btwPercentage() / 100));
}

function btwBedrag($prijsInclBtw)
{
    // Het btw-bedrag is het verschil tussen incl en excl btw.
    return (float) $prijsInclBtw - prijsExBtw($prijsInclBtw);
}

function roundToFiveCents($bedrag)
{
    // Contant afrekenen rondt netjes af op 5 cent.
    return round($bedrag * 20) / 20;
}

function redirect($url)
{
    // Doorsturen naar een andere pagina en daarna stoppen.
    header('location: ' . $url);
    exit;
}

function flash($key)
{
    // Een melding wordt een keer getoond en daarna weggehaald.
    if (!isset($_SESSION[$key])) {
        return '';
    }

    $bericht = $_SESSION[$key];
    unset($_SESSION[$key]);

    return $bericht;
}
