<?php
// Shared by the pages of the team portal: security headers, session, accounts and helpers.
// After including this file, $user is the logged-in account (or null) and $accounts the list.
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/api/agenda-store.php';
require dirname(__DIR__) . '/api/foto-store.php';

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
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' blob:; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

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

/** The header with the tabs, for a logged-in or logged-out visitor. */
function portalHeader(?string $user, array $accounts, string $page): void
{
    ?>
<header class="top">
  <a class="brand" href="../index.html"><img src="../assets/logo.jpg" alt="" width="40" height="40"><span>Zoet Gebaar <small>Teamportaal</small></span></a>
  <?php if ($user !== null): ?>
  <nav class="tabs" aria-label="Teamportaal">
    <a href="./"<?= $page === 'agenda' ? ' aria-current="page"' : '' ?>>Agenda</a>
    <a href="fotos.php"<?= $page === 'fotos' ? ' aria-current="page"' : '' ?>>Foto's</a>
  </nav>
  <form method="post" action="./" class="logout">
    <span>Ingelogd als <strong><?= e($accounts[$user]['naam']) ?></strong></span>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <button class="btn btn-ghost" name="actie" value="logout">Uitloggen</button>
  </form>
  <?php endif; ?>
</header>
    <?php
}
