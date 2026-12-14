<?php
// Shared code for the team portal (admin/index.php) and the public agenda feed (api/agenda.php).
// The moments are stored in portaal-data/agenda.json on the server. The deploy workflow excludes
// that folder from its mirror, so a deploy never overwrites or deletes what the team entered.
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Europe/Brussels');

const AGENDA_MAX_MOMENTS = 100;
const AGENDA_KEEP_PAST_DAYS = 30;
const AGENDA_LIMITS = ['wat' => 80, 'waar' => 120, 'uur' => 40];

function portaalDataDir(): string
{
    $dir = getenv('ZG_PORTAAL_DATA') ?: dirname(__DIR__) . '/portaal-data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    // The agenda is public anyway, but the login log does not belong on the web.
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($dir . '/index.html', '');
    }
    return $dir;
}

/** Reads a JSON file under a shared lock. Returns $default when it is missing or broken. */
function readJson(string $file, array $default): array
{
    if (!is_file($file)) {
        return $default;
    }
    $handle = fopen($file, 'rb');
    if ($handle === false) {
        return $default;
    }
    flock($handle, LOCK_SH);
    $text = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    $data = json_decode((string) $text, true);
    return is_array($data) ? $data : $default;
}

/** Writes JSON atomically: a temporary file first, then a rename. */
function writeJson(string $file, array $data): bool
{
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    return rename($tmp, $file);
}

function agendaFile(): string
{
    return portaalDataDir() . '/agenda.json';
}

/** @return list<array<string, string>> */
function loadMoments(): array
{
    $data = readJson(agendaFile(), ['momenten' => []]);
    $moments = array_values(array_filter($data['momenten'] ?? [], 'is_array'));
    usort($moments, static fn($a, $b) => [$a['datum'] ?? '', $a['uur'] ?? ''] <=> [$b['datum'] ?? '', $b['uur'] ?? '']);
    return $moments;
}

/** Saves the moments and drops those that ended more than AGENDA_KEEP_PAST_DAYS ago. */
function saveMoments(array $moments): bool
{
    $cutoff = (new DateTimeImmutable('today'))->modify('-' . AGENDA_KEEP_PAST_DAYS . ' days')->format('Y-m-d');
    $moments = array_values(array_filter($moments, static fn($m) => momentEnd($m) >= $cutoff));
    return writeJson(agendaFile(), ['momenten' => $moments]);
}

function momentEnd(array $moment): string
{
    return ($moment['einddatum'] ?? '') !== '' ? $moment['einddatum'] : (string) ($moment['datum'] ?? '');
}

/** @return list<array<string, string>> moments that have not ended yet, in the public format. */
function upcomingMoments(?string $today = null): array
{
    $today ??= (new DateTimeImmutable('today'))->format('Y-m-d');
    $out = [];
    foreach (loadMoments() as $m) {
        if (momentEnd($m) < $today) {
            continue;
        }
        $out[] = ['datum' => $m['datum'], 'einddatum' => $m['einddatum'] ?? '', 'uur' => $m['uur'] ?? '', 'wat' => $m['wat'], 'waar' => $m['waar'] ?? ''];
    }
    return $out;
}

function validDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function cleanText(mixed $value, int $max): string
{
    $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $value) ?? '';
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    return mb_substr($text, 0, $max);
}

/**
 * Checks a moment from the form.
 * @return array{0: array<string, string>, 1: list<string>} the cleaned moment and the errors
 */
function validateMoment(array $input): array
{
    $m = [
        'datum' => trim((string) ($input['datum'] ?? '')),
        'einddatum' => trim((string) ($input['einddatum'] ?? '')),
        'uur' => cleanText($input['uur'] ?? '', AGENDA_LIMITS['uur']),
        'wat' => cleanText($input['wat'] ?? '', AGENDA_LIMITS['wat']),
        'waar' => cleanText($input['waar'] ?? '', AGENDA_LIMITS['waar']),
    ];
    $errors = [];
    if (!validDate($m['datum'])) {
        $errors[] = 'Kies een geldige datum.';
    }
    if ($m['einddatum'] !== '' && !validDate($m['einddatum'])) {
        $errors[] = 'De einddatum is ongeldig.';
    } elseif ($m['einddatum'] !== '' && $m['einddatum'] < $m['datum']) {
        $errors[] = 'De einddatum ligt voor de startdatum.';
    }
    if ($m['einddatum'] === $m['datum']) {
        $m['einddatum'] = '';
    }
    if ($m['wat'] === '') {
        $errors[] = 'Vul in wat er te doen is, bijvoorbeeld "Kerstmarkt".';
    }
    return [$m, $errors];
}
