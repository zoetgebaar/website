<?php
// Checks the storage behind the team portal (admin/) and the public feed (api/agenda.php).
// Runs in the deploy workflow with `php tests/portaal.test.php`; a failure stops the deploy.
declare(strict_types=1);

$dir = sys_get_temp_dir() . '/zg-portaal-test-' . bin2hex(random_bytes(4));
putenv('ZG_PORTAAL_DATA=' . $dir);
require __DIR__ . '/../api/agenda-store.php';
require __DIR__ . '/../api/foto-store.php';

$failures = 0;
function check(bool $ok, string $what): void
{
    global $failures;
    echo ($ok ? 'ok   ' : 'FOUT ') . $what . "\n";
    if (!$ok) {
        $failures++;
    }
}

[$m, $errors] = validateMoment(['datum' => '2026-12-14', 'einddatum' => '', 'uur' => " 10 tot\n17 uur ", 'wat' => '<b>Kerstmarkt</b>', 'waar' => 'Wintercircus, Gent']);
check($errors === [], 'a complete moment is accepted');
check($m['uur'] === '10 tot 17 uur', 'line breaks and spaces are cleaned');
check($m['wat'] === '<b>Kerstmarkt</b>', 'text is stored as typed; the pages escape it');
check(validateMoment(['datum' => '2027-02-31', 'wat' => 'Markt'])[1] !== [], 'an impossible date is refused');
check(validateMoment(['datum' => '14/12/2026', 'wat' => 'Markt'])[1] !== [], 'only the date field format is accepted');
check(validateMoment(['datum' => '2026-12-14', 'einddatum' => '2026-12-13', 'wat' => 'Markt'])[1] !== [], 'an end date before the start is refused');
check(validateMoment(['datum' => '2026-12-14', 'wat' => '   '])[1] !== [], 'a moment without "wat" is refused');
check(validateMoment(['datum' => '2026-12-14', 'einddatum' => '2026-12-14', 'wat' => 'Markt'])[0]['einddatum'] === '', 'an end date equal to the start is dropped');
check(mb_strlen(validateMoment(['datum' => '2026-12-14', 'wat' => str_repeat('é', 500)])[0]['wat']) === AGENDA_LIMITS['wat'], 'long text is cut off');

$today = new DateTimeImmutable('today');
$day = static fn(int $offset) => $today->modify("$offset days")->format('Y-m-d');
check(saveMoments([
    ['id' => 'a', 'datum' => $day(5), 'einddatum' => '', 'uur' => '', 'wat' => 'Later', 'waar' => '', 'door' => 'Aylien'],
    ['id' => 'b', 'datum' => $day(-3), 'einddatum' => $day(1), 'uur' => '', 'wat' => 'Loopt nog', 'waar' => '', 'door' => 'Aelis'],
    ['id' => 'c', 'datum' => $day(-2), 'einddatum' => '', 'uur' => '', 'wat' => 'Net voorbij', 'waar' => '', 'door' => 'Shaunie'],
    ['id' => 'd', 'datum' => $day(-60), 'einddatum' => '', 'uur' => '', 'wat' => 'Lang voorbij', 'waar' => '', 'door' => 'Shaunie'],
]), 'moments are saved');
check(array_column(loadMoments(), 'id') === ['b', 'c', 'a'], 'moments are sorted and old ones are cleaned up');
$public = upcomingMoments();
check(array_column($public, 'wat') === ['Loopt nog', 'Later'], 'the public feed shows only moments that have not ended');
check(!array_key_exists('door', $public[0]) && !array_key_exists('id', $public[0]), 'the public feed leaves out who entered it');
check(is_file($dir . '/.htaccess'), 'the data folder is closed to the web');

foreach (FOTOS as $name => $foto) {
    $size = @getimagesize(__DIR__ . '/../assets/' . $name . '.jpg');
    check($size && $size[0] === $foto['breed'] && $size[1] === $foto['hoog'], "the original of $name has the size the portal uses");
}
$pages = implode('', array_map('file_get_contents', glob(__DIR__ . '/../*.html')));
preg_match_all('/foto\.php\?f=([a-z-]+)/', $pages, $used);
check(array_diff(array_keys(FOTOS), $used[1]) === [] && array_diff($used[1], array_keys(FOTOS)) === [], 'every photo in the portal is used on the site, and the other way round');
check(saveFoto('../config', __FILE__) !== null, 'an unknown photo name is refused');
check(saveFoto('team', __FILE__) !== null, 'a file that is not a photo is refused');
check(saveFoto('team', __DIR__ . '/../assets/team-aelis.jpg') !== null, 'a photo of the wrong size is refused');
check(saveFoto('doosje-kerst', __DIR__ . '/../assets/doosje-zwart.jpg') === null && fotoFile('doosje-kerst') === fotoOverride('doosje-kerst'), 'a replacement is saved and shown');
check(restoreFoto('doosje-kerst') && fotoFile('doosje-kerst') !== fotoOverride('doosje-kerst'), 'the original comes back');
@rmdir($dir . '/fotos');

array_map('unlink', array_filter(glob($dir . '/{,.}*', GLOB_BRACE) ?: [], 'is_file'));
@rmdir($dir);
echo $failures ? "$failures test(s) mislukt\n" : "Alle portaaltests geslaagd\n";
exit($failures ? 1 : 0);
