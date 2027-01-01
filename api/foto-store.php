<?php
// The photos the team can replace in the portal (admin/fotos.php), shown by api/foto.php.
// A replacement is stored in portaal-data/fotos/ on the server, which the deploy leaves alone.
// Without a replacement the website shows the original in assets/.
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

const FOTO_MAX_BYTES = 3 * 1024 * 1024;

/** Name in assets/ => what the team sees, and the exact size the portal uploads. */
const FOTOS = [
    'doosje-kerst' => ['titel' => 'Klein doosje', 'waar' => 'Startpagina, webshop en bestelpagina', 'breed' => 900, 'hoog' => 1200],
    'doosje-zwart' => ['titel' => 'Middelgroot doosje', 'waar' => 'Startpagina (ook bovenaan), webshop en bestelpagina', 'breed' => 900, 'hoog' => 1200],
    'doosje-roze' => ['titel' => 'Groot doosje', 'waar' => 'Startpagina (ook bovenaan), webshop en bestelpagina', 'breed' => 900, 'hoog' => 1200],
    'doosje-met-logo' => ['titel' => 'Doosje met bedrijfslogo', 'waar' => 'Startpagina en Voor bedrijven', 'breed' => 900, 'hoog' => 1200],
    'team' => ['titel' => 'Groepsfoto', 'waar' => 'Startpagina', 'breed' => 1200, 'hoog' => 900],
    'team-aelis' => ['titel' => 'Portret Aelis', 'waar' => 'Ons verhaal', 'breed' => 640, 'hoog' => 800],
    'team-aylien' => ['titel' => 'Portret Aylien', 'waar' => 'Ons verhaal', 'breed' => 640, 'hoog' => 800],
    'team-shaunie' => ['titel' => 'Portret Shaunie', 'waar' => 'Ons verhaal', 'breed' => 640, 'hoog' => 800],
];

function fotoOverride(string $name): string
{
    return portaalDataDir() . '/fotos/' . $name . '.jpg';
}

/** The file to show for a known photo: the replacement if there is one, else the original. */
function fotoFile(string $name): string
{
    $own = fotoOverride($name);
    return is_file($own) ? $own : dirname(__DIR__) . '/assets/' . $name . '.jpg';
}

/** Checks an uploaded file and stores it as the replacement. Returns an error, or null when saved. */
function saveFoto(string $name, string $tmpFile): ?string
{
    if (!isset(FOTOS[$name])) {
        return 'Die foto bestaat niet.';
    }
    $size = @filesize($tmpFile);
    if (!$size || $size > FOTO_MAX_BYTES) {
        return 'De foto is te groot of leeg.';
    }
    $info = @getimagesize($tmpFile);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] !== FOTOS[$name]['breed'] || $info[1] !== FOTOS[$name]['hoog']) {
        return 'Dat bestand is geen geldige foto.';
    }
    $target = fotoOverride($name);
    if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0750, true)) {
        return 'Opslaan lukte niet. Probeer het opnieuw of verwittig Rune.';
    }
    $part = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (!@copy($tmpFile, $part) || !@rename($part, $target)) {
        @unlink($part);
        return 'Opslaan lukte niet. Probeer het opnieuw of verwittig Rune.';
    }
    return null;
}

/** Removes the replacement, so the original shows again. */
function restoreFoto(string $name): bool
{
    return isset(FOTOS[$name]) && (!is_file(fotoOverride($name)) || @unlink(fotoOverride($name)));
}
