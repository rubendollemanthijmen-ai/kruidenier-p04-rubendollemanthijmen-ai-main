<?php
include 'inc/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

switch ($action) {
    case 'UpdateProduct':
        updateProductDetail();
        break;
    case 'NewProduct':
        newProduct();
        break;
    case 'ImportVoorraad':
        importVoorraad();
        break;
    case 'DeleteProduct':
        deleteProductAction();
        break;
    default:
        $_SESSION['error_voorraad'] = 'Geen geldige actie.';
        redirect('voorraad.php');
}

function normPrijs($prijs)
{
    return (float) str_replace(',', '.', $prijs);
}

function normaliseerKop($kop)
{
    // Koppen uit CSV/Excel gelijk trekken, zodat hoofdletters en spaties niet uitmaken.
    $kop = strtolower(trim((string) $kop));
    $kop = preg_replace('/^\xEF\xBB\xBF/', '', $kop);
    $kop = str_replace(array(' ', '-'), '_', $kop);

    if ($kop === 'minimumvoorraad' || $kop === 'minimum_aantal') {
        return 'min_aantal';
    }

    return $kop;
}

function kolomIndex($cellRef)
{
    // Excel gebruikt kolommen zoals A, B, AA. Deze functie maakt daar een nummer van.
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef));
    $index = 0;

    for ($i = 0; $i < strlen($letters); $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - 64);
    }

    return $index - 1;
}

function leesExcelRegels($bestand)
{
    // Een xlsx is eigenlijk een zip-bestand. PharData kan de losse XML-bestanden lezen.
    $tijdelijkBestand = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'voorraad_import_' . uniqid() . '.xlsx';
    copy($bestand, $tijdelijkBestand);

    try {
        $phar = new PharData($tijdelijkBestand);
        $sheetNaam = isset($phar['xl/worksheets/sheet2.xml']) ? 'xl/worksheets/sheet2.xml' : 'xl/worksheets/sheet1.xml';
        $sheetXml = simplexml_load_string($phar[$sheetNaam]->getContent());
        $sheetXml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $sharedStrings = array();

        if (isset($phar['xl/sharedStrings.xml'])) {
            $sharedXml = simplexml_load_string($phar['xl/sharedStrings.xml']->getContent());
            $sharedXml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach ($sharedXml->xpath('//x:si') as $si) {
                $sharedStrings[] = trim((string) $si->t);
            }
        }

        $regels = array();
        $koppen = array();
        $rows = $sheetXml->xpath('//x:sheetData/x:row');

        foreach ($rows as $rowIndex => $row) {
            $velden = array();

            foreach ($row->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main')->c as $cell) {
                $attrs = $cell->attributes();
                $index = kolomIndex((string) $attrs['r']);
                $waarde = (string) $cell->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main')->v;

                if ((string) $attrs['t'] === 's' && isset($sharedStrings[(int) $waarde])) {
                    $waarde = $sharedStrings[(int) $waarde];
                }

                $velden[$index] = trim($waarde);
            }

            ksort($velden);

            if ($rowIndex === 0) {
                foreach ($velden as $kop) {
                    $koppen[] = normaliseerKop($kop);
                }
                continue;
            }

            $regel = array();
            foreach ($koppen as $index => $kop) {
                $regel[$kop] = isset($velden[$index]) ? $velden[$index] : '';
            }
            $regels[] = $regel;
        }

        return $regels;
    } finally {
        if (file_exists($tijdelijkBestand)) {
            unlink($tijdelijkBestand);
        }
    }
}

function leesCsvRegels($bestand)
{
    $testHandle = fopen($bestand, 'r');
    $eersteRegel = fgets($testHandle);
    fclose($testHandle);

    $scheidingsteken = substr_count($eersteRegel, ';') >= substr_count($eersteRegel, ',') ? ';' : ',';
    $handle = fopen($bestand, 'r');
    $koppen = fgetcsv($handle, 2000, $scheidingsteken);
    $regels = array();

    if ($koppen === false) {
        fclose($handle);
        return $regels;
    }

    $koppen = array_map('normaliseerKop', $koppen);

    while (($record = fgetcsv($handle, 2000, $scheidingsteken)) !== false) {
        $regel = array();

        foreach ($koppen as $index => $kop) {
            $regel[$kop] = isset($record[$index]) ? trim($record[$index]) : '';
        }

        $regels[] = $regel;
    }

    fclose($handle);
    return $regels;
}

function isExcelBestand($bestand)
{
    // Excel/zip-bestanden beginnen met PK.
    $handle = fopen($bestand, 'rb');
    $start = fread($handle, 2);
    fclose($handle);

    return $start === 'PK';
}

function updateProductDetail()
{
    global $dbconn;

    requireRole(array('filiaalmanager', 'magazijnchef'));

    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $oProduct = new Product($dbconn);
    $oudProduct = $oProduct->findOneById($id);

    if (!$oudProduct) {
        $_SESSION['error_voorraad'] = 'Product is niet gevonden.';
        redirect('voorraad.php');
    }

    $omschrijving = trim($_POST['omschrijving']);
    $leverancier = trim($_POST['leverancier']);
    $artikelgroep = trim($_POST['artikelgroep']);
    $eenheid = trim($_POST['eenheid']);
    $prijs = normPrijs($_POST['prijs']);
    $minimumvoorraad = max(0, (int) $_POST['minimumvoorraad']);
    $aantal = heeftRol('filiaalmanager') ? max(0, (int) $_POST['aantal']) : (int) $oudProduct['aantal'];

    $result = $oProduct->updateProduct($id, $prijs, $aantal, $omschrijving, $leverancier, $artikelgroep, $eenheid, $minimumvoorraad);

    $_SESSION[$result ? 'msg_voorraad' : 'error_voorraad'] = $result ? 'Product is bijgewerkt.' : 'Product is niet bijgewerkt.';
    redirect('voorraad.php');
}

function newProduct()
{
    global $dbconn;

    requireRole('filiaalmanager');

    $artikelnummer = isset($_POST['artikelnummer']) ? (int) $_POST['artikelnummer'] : 0;
    $omschrijving = trim($_POST['omschrijving']);
    $leverancier = trim($_POST['leverancier']);
    $artikelgroep = trim($_POST['artikelgroep']);
    $eenheid = trim($_POST['eenheid']);
    $prijs = normPrijs($_POST['prijs']);
    $aantal = max(0, (int) $_POST['aantal']);
    $minimumvoorraad = max(0, (int) $_POST['minimumvoorraad']);

    $oProduct = new Product($dbconn);
    $result = false;

    if ($artikelnummer > 0 && $omschrijving !== '') {
        $result = $oProduct->insertProduct($artikelnummer, $omschrijving, $leverancier, $artikelgroep, $eenheid, $prijs, $aantal, $minimumvoorraad);
    }

    $_SESSION[$result ? 'msg_voorraad' : 'error_voorraad'] = $result ? 'Nieuw product is toegevoegd.' : 'Nieuw product is niet toegevoegd.';
    redirect('voorraad.php');
}

function deleteProductAction()
{
    global $dbconn;

    requireRole('filiaalmanager');

    if (!isset($_POST['verwijderen'])) {
        redirect('voorraad.php');
    }

    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $oProduct = new Product($dbconn);

    try {
        $oProduct->deleteProduct($id);
        $_SESSION['msg_voorraad'] = 'Product is verwijderd.';
    } catch (PDOException $e) {
        $_SESSION['error_voorraad'] = 'Product is niet verwijderd.';
    }

    redirect('voorraad.php');
}

function importVoorraad()
{
    global $dbconn;

    requireRole('magazijnchef');

    if (!isset($_FILES['csvbestand']) || $_FILES['csvbestand']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error_import'] = 'Upload is niet gelukt.';
        redirect('voorraad_import.php');
    }

    $extensie = getFileExtension($_FILES['csvbestand']['name']);

    if (!in_array($extensie, array('csv', 'xlsx'))) {
        $_SESSION['error_import'] = 'Alleen CSV- of Excel-bestanden zijn toegestaan.';
        redirect('voorraad_import.php');
    }

    $bestand = $_FILES['csvbestand']['tmp_name'];

    if (!is_readable($bestand)) {
        $_SESSION['error_import'] = 'Bestand kan niet worden gelezen.';
        redirect('voorraad_import.php');
    }

    try {
        // Het geuploade bestand mag echte CSV zijn, of een Excel-bestand met verkeerde extensie.
        $regels = isExcelBestand($bestand) ? leesExcelRegels($bestand) : leesCsvRegels($bestand);
    } catch (Exception $e) {
        $_SESSION['error_import'] = 'Bestand kan niet worden ingelezen.';
        redirect('voorraad_import.php');
    }

    // Deze kolommen moeten in het bestand staan, anders weten we niet wat wat is.
    $verplicht = array('artikelnummer', 'omschrijving', 'leverancier', 'artikelgroep', 'eenheid', 'prijs', 'aantal');
    $eersteRegel = isset($regels[0]) ? $regels[0] : array();

    foreach ($verplicht as $kop) {
        if (!array_key_exists($kop, $eersteRegel)) {
            $_SESSION['error_import'] = 'Kop ontbreekt: ' . $kop . '.';
            redirect('voorraad_import.php');
        }
    }

    $oProduct = new Product($dbconn);
    $toegevoegd = 0;
    $bijgewerkt = 0;
    $overgeslagen = 0;

    foreach ($regels as $regel) {
        // Elke regel uit het bestand wordt omgezet naar een product of voorraadupdate.
        $artikelnummer = (int) $regel['artikelnummer'];
        $omschrijving = trim($regel['omschrijving']);
        $leverancier = trim($regel['leverancier']);
        $artikelgroep = trim($regel['artikelgroep']);
        $eenheid = trim($regel['eenheid']);
        $prijs = normPrijs($regel['prijs']);
        $aantal = (int) $regel['aantal'];
        $minimumvoorraad = isset($regel['min_aantal']) && $regel['min_aantal'] !== '' ? max(0, (int) $regel['min_aantal']) : 6;

        if ($artikelnummer <= 0 || $omschrijving === '' || $aantal < 0) {
            $overgeslagen++;
            continue;
        }

        $bestaand = $oProduct->findByArtikelnummer($artikelnummer);

        if ($bestaand) {
            $nieuweVoorraad = (int) $bestaand['aantal'] + $aantal;
            $oProduct->updateProductVoorraad($artikelnummer, $prijs, $nieuweVoorraad, $minimumvoorraad);
            $bijgewerkt++;
        } else {
            $oProduct->insertProduct($artikelnummer, $omschrijving, $leverancier, $artikelgroep, $eenheid, $prijs, $aantal, $minimumvoorraad);
            $toegevoegd++;
        }
    }

    $_SESSION['msg_import'] = 'Import klaar. Toegevoegd: ' . $toegevoegd . ', bijgewerkt: ' . $bijgewerkt . ', overgeslagen: ' . $overgeslagen . '.';
    redirect('voorraad_import.php');
}
