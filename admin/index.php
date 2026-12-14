<?php
// Team portal at zoetgebaar.be/admin: Aylien, Shaunie and Aelis log in and manage the sales
// moments shown in the agenda on the home page. Accounts live in api/portaal-accounts.php,
// which the deploy workflow writes (with hashed passwords) from the secret PORTAAL_ACCOUNTS.
declare(strict_types=1);

require dirname(__DIR__) . '/api/agenda-store.php';

const SESSION_HOURS = 12;
const LOGIN_TRIES = 8;          // failed logins per IP address
const LOGIN_WINDOW = 900;       // seconds

$https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off'
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

session_name('zg_portaal');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

/** @return array<string, array{naam: string, hash: string}> */
function accounts(): array
{
    $file = dirname(__DIR__) . '/api/portaal-accounts.php';
    $list = is_file($file) ? require $file : [];
    return is_array($list) ? $list : [];
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message];
}

function back(string $query = ''): void
{
    header('Location: ./' . $query, true, 303);
    exit;
}

function loginFile(): string
{
    return portaalDataDir() . '/pogingen.json';
}

function ipKey(): string
{
    return hash('sha256', 'zg-portaal|' . ($_SERVER['REMOTE_ADDR'] ?? 'onbekend'));
}

/** @return list<int> recent failed attempts of this address */
function failedLogins(): array
{
    $all = readJson(loginFile(), []);
    return array_values(array_filter($all[ipKey()] ?? [], static fn($t) => is_int($t) && $t > time() - LOGIN_WINDOW));
}

function recordFailedLogin(): void
{
    $all = readJson(loginFile(), []);
    foreach ($all as $key => $times) {
        $all[$key] = array_values(array_filter((array) $times, static fn($t) => is_int($t) && $t > time() - LOGIN_WINDOW));
        if (!$all[$key]) {
            unset($all[$key]);
        }
    }
    $all[ipKey()][] = time();
    writeJson(loginFile(), $all);
}

function clearFailedLogins(): void
{
    $all = readJson(loginFile(), []);
    unset($all[ipKey()]);
    writeJson(loginFile(), $all);
}

$accounts = accounts();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$user = null;
if (isset($_SESSION['user'], $_SESSION['since'], $accounts[$_SESSION['user']]) && $_SESSION['since'] > time() - SESSION_HOURS * 3600) {
    $user = $_SESSION['user'];
} elseif (isset($_SESSION['user'])) {
    unset($_SESSION['user'], $_SESSION['since']);
    flash('info', 'Je sessie is verlopen. Log opnieuw in.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        flash('fout', 'Je formulier was verlopen. Probeer het opnieuw.');
        back();
    }
    $action = (string) ($_POST['actie'] ?? '');

    if ($action === 'login') {
        if (count(failedLogins()) >= LOGIN_TRIES) {
            flash('fout', 'Te veel mislukte pogingen. Probeer het binnen een kwartier opnieuw.');
            back();
        }
        $name = mb_strtolower(trim((string) ($_POST['naam'] ?? '')));
        $password = (string) ($_POST['wachtwoord'] ?? '');
        // Always run password_verify once, so a wrong name takes as long as a wrong password.
        $hash = $accounts[$name]['hash'] ?? '$2y$10$MtIq33ahhsvinPQFzZG8t.e/Ygrmcl1ogM9J3CkqK41hpZjEcGfxy';
        $valid = password_verify($password, $hash);
        if ($valid && isset($accounts[$name])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $name;
            $_SESSION['since'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            clearFailedLogins();
            back();
        }
        recordFailedLogin();
        flash('fout', 'Die naam of dat wachtwoord klopt niet.');
        back();
    }

    if ($user === null) {
        back();
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('info', 'Je bent uitgelogd.');
        back();
    }

    $moments = loadMoments();
    $id = (string) ($_POST['id'] ?? '');
    $index = null;
    foreach ($moments as $i => $m) {
        if (($m['id'] ?? '') === $id) {
            $index = $i;
        }
    }

    if ($action === 'verwijder') {
        if ($index === null) {
            flash('fout', 'Dat moment bestaat niet meer.');
            back();
        }
        $title = $moments[$index]['wat'];
        array_splice($moments, $index, 1);
        if (!saveMoments($moments)) {
            flash('fout', 'Opslaan lukte niet. Probeer het opnieuw of verwittig Rune.');
            back();
        }
        flash('ok', '"' . $title . '" is verwijderd.');
        back();
    }

    if ($action === 'bewaar') {
        [$moment, $errors] = validateMoment($_POST);
        if ($index === null && $id !== '') {
            $errors[] = 'Dat moment bestaat niet meer.';
        }
        if ($index === null && count($moments) >= AGENDA_MAX_MOMENTS) {
            $errors[] = 'De agenda is vol. Verwijder eerst oude momenten.';
        }
        if ($errors) {
            $_SESSION['form'] = $moment + ['id' => $id];
            flash('fout', implode(' ', $errors));
            back($id !== '' ? '?bewerk=' . rawurlencode($id) : '');
        }
        $moment['door'] = $accounts[$user]['naam'];
        $moment['bijgewerkt'] = date('c');
        if ($index === null) {
            $moment = ['id' => bin2hex(random_bytes(6))] + $moment;
            $moments[] = $moment;
        } else {
            $moments[$index] = ['id' => $id] + $moment;
        }
        if (!saveMoments($moments)) {
            $_SESSION['form'] = $moment + ['id' => $id];
            flash('fout', 'Opslaan lukte niet. Probeer het opnieuw of verwittig Rune.');
            back();
        }
        flash('ok', '"' . $moment['wat'] . '" staat in de agenda.');
        back();
    }

    back();
}

$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$form = $_SESSION['form'] ?? null;
unset($_SESSION['form']);

$moments = $user !== null ? loadMoments() : [];
$editing = null;
if ($user !== null && isset($_GET['bewerk'])) {
    foreach ($moments as $m) {
        if (($m['id'] ?? '') === $_GET['bewerk']) {
            $editing = $m;
        }
    }
}
$form ??= $editing ?? ['id' => '', 'datum' => '', 'einddatum' => '', 'uur' => '', 'wat' => '', 'waar' => ''];
$today = date('Y-m-d');

function nlDate(string $ymd): string
{
    static $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    static $days = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    $d = new DateTimeImmutable($ymd);
    return $days[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Teamportaal | Zoet Gebaar</title>
<link rel="icon" href="../favicon.png" type="image/png">
<link rel="stylesheet" href="portaal.css?v=1">
<script src="portaal.js?v=1" defer></script>
</head>
<body>
<header class="top">
  <a class="brand" href="../index.html#agenda"><img src="../assets/logo.jpg" alt="" width="40" height="40"><span>Zoet Gebaar <small>Teamportaal</small></span></a>
  <?php if ($user !== null): ?>
  <form method="post" class="logout">
    <span>Ingelogd als <strong><?= e($accounts[$user]['naam']) ?></strong></span>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <button class="btn btn-ghost" name="actie" value="logout">Uitloggen</button>
  </form>
  <?php endif; ?>
</header>

<main class="page">
<?php if ($message): ?>
  <p class="melding melding-<?= e($message[0]) ?>" role="<?= $message[0] === 'fout' ? 'alert' : 'status' ?>"><?= e($message[1]) ?></p>
<?php endif; ?>

<?php if (!$accounts): ?>
  <section class="kaart">
    <h1>Het portaal is nog niet ingesteld</h1>
    <p>Er zijn nog geen accounts. Rune zet ze klaar via het secret <code>PORTAAL_ACCOUNTS</code> op GitHub.</p>
  </section>
<?php elseif ($user === null): ?>
  <section class="kaart login">
    <h1>Inloggen</h1>
    <p>Hier zetten jullie de verkoopmomenten in de agenda van de website.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <label for="naam">Naam</label>
      <input id="naam" name="naam" autocomplete="username" autocapitalize="none" required autofocus>
      <label for="wachtwoord">Wachtwoord</label>
      <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="current-password" required>
      <button class="btn" name="actie" value="login">Inloggen</button>
    </form>
  </section>
<?php else: ?>
  <section class="kaart" id="formulier">
    <h1><?= $form['id'] !== '' ? 'Moment aanpassen' : 'Nieuw verkoopmoment' ?></h1>
    <form method="post" class="moment-form">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <div class="veld">
        <label for="datum">Datum</label>
        <input id="datum" name="datum" type="date" value="<?= e($form['datum']) ?>" required>
      </div>
      <div class="veld">
        <label for="einddatum">Tot en met <span class="optioneel">(als het meerdere dagen duurt)</span></label>
        <input id="einddatum" name="einddatum" type="date" value="<?= e($form['einddatum']) ?>">
      </div>
      <div class="veld breed">
        <label for="wat">Wat</label>
        <input id="wat" name="wat" maxlength="<?= AGENDA_LIMITS['wat'] ?>" value="<?= e($form['wat']) ?>" placeholder="Kerstmarkt" required>
      </div>
      <div class="veld breed">
        <label for="waar">Waar <span class="optioneel">(optioneel)</span></label>
        <input id="waar" name="waar" maxlength="<?= AGENDA_LIMITS['waar'] ?>" value="<?= e($form['waar']) ?>" placeholder="Wintercircus, Gent">
      </div>
      <div class="veld breed">
        <label for="uur">Uur <span class="optioneel">(optioneel)</span></label>
        <input id="uur" name="uur" maxlength="<?= AGENDA_LIMITS['uur'] ?>" value="<?= e($form['uur']) ?>" placeholder="10 tot 17 uur">
      </div>
      <div class="acties breed">
        <button class="btn" name="actie" value="bewaar"><?= $form['id'] !== '' ? 'Wijziging bewaren' : 'In de agenda zetten' ?></button>
        <?php if ($form['id'] !== ''): ?><a class="btn btn-ghost" href="./">Annuleren</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="kaart">
    <h2>In de agenda</h2>
    <?php if (!$moments): ?>
      <p>Er staan nog geen momenten in. Wat je hierboven toevoegt, verschijnt meteen op de startpagina.</p>
    <?php else: ?>
      <p>Wat hier staat, zie je meteen op de startpagina. Voorbije momenten verdwijnen daar vanzelf.</p>
      <ul class="momenten">
        <?php foreach ($moments as $m): $past = momentEnd($m) < $today; ?>
        <li class="<?= $past ? 'voorbij' : '' ?>">
          <div>
            <p class="wanneer"><?= e(nlDate($m['datum'])) ?><?= ($m['einddatum'] ?? '') !== '' ? ' tot en met ' . e(nlDate($m['einddatum'])) : '' ?><?= ($m['uur'] ?? '') !== '' ? ', ' . e($m['uur']) : '' ?><?= $past ? ' <span class="label">voorbij</span>' : '' ?></p>
            <h3><?= e($m['wat']) ?></h3>
            <?php if (($m['waar'] ?? '') !== ''): ?><p class="waar"><?= e($m['waar']) ?></p><?php endif; ?>
            <p class="door">Laatst aangepast door <?= e($m['door'] ?? 'onbekend') ?></p>
          </div>
          <div class="knoppen">
            <a class="btn btn-ghost" href="?bewerk=<?= e(rawurlencode($m['id'])) ?>#formulier">Aanpassen</a>
            <form method="post" data-bevestig="<?= e('"' . $m['wat'] . '" verwijderen?') ?>">
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="id" value="<?= e($m['id']) ?>">
              <button class="btn btn-ghost btn-gevaar" name="actie" value="verwijder">Verwijderen</button>
            </form>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>
</main>
</body>
</html>
