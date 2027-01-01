<?php
// Team portal, photos: replace a photo on the website or put the original back.
// The browser crops and shrinks the chosen photo (fotos.js); the server only accepts that result.
declare(strict_types=1);

require __DIR__ . '/start.php';

if ($user === null) {
    back();
}

function backToPhoto(string $name): void
{
    header('Location: fotos.php' . (isset(FOTOS[$name]) ? '#' . $name : ''), true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $name = is_string($_POST['foto'] ?? null) ? $_POST['foto'] : '';
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        flash('fout', 'Je formulier was verlopen. Probeer het opnieuw.');
        backToPhoto($name);
    }
    if (($_POST['actie'] ?? '') === 'herstel') {
        restoreFoto($name)
            ? flash('ok', 'De oorspronkelijke foto staat terug: ' . FOTOS[$name]['titel'] . '.')
            : flash('fout', 'Terugzetten lukte niet. Probeer het opnieuw of verwittig Rune.');
        backToPhoto($name);
    }
    $file = $_FILES['bestand'] ?? null;
    $ok = is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']);
    $error = $ok ? saveFoto($name, $file['tmp_name']) : 'De foto kwam niet goed toe. Probeer het opnieuw.';
    $error === null
        ? flash('ok', 'De nieuwe foto staat op de website: ' . FOTOS[$name]['titel'] . '.')
        : flash('fout', $error);
    backToPhoto($name);
}

$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Foto's | Teamportaal Zoet Gebaar</title>
<link rel="icon" href="../favicon.png" type="image/png">
<link rel="stylesheet" href="portaal.css?v=2">
<script src="portaal.js?v=2" defer></script>
<script src="fotos.js?v=1" defer></script>
</head>
<body>
<?php portalHeader($user, $accounts, 'fotos'); ?>

<main class="page">
<?php if ($message): ?>
  <p class="melding melding-<?= e($message[0]) ?>" role="<?= $message[0] === 'fout' ? 'alert' : 'status' ?>"><?= e($message[1]) ?></p>
<?php endif; ?>
  <section class="intro">
    <h1>Foto's op de website</h1>
    <p>Kies een nieuwe foto, schuif ze goed en zet ze online. Ze staat meteen op de website.</p>
    <noscript><p class="melding melding-fout">Zet JavaScript aan om foto's te vervangen.</p></noscript>
  </section>
  <ul class="fotos">
    <?php foreach (FOTOS as $name => $foto): $own = is_file(fotoOverride($name)); ?>
    <li class="kaart foto" id="<?= e($name) ?>">
      <img class="huidig" src="../api/foto.php?f=<?= e($name) ?>" alt="Huidige foto: <?= e($foto['titel']) ?>" width="<?= $foto['breed'] ?>" height="<?= $foto['hoog'] ?>" loading="lazy">
      <div class="foto-info">
        <h2><?= e($foto['titel']) ?></h2>
        <p><?= e($foto['waar']) ?></p>
        <form method="post" enctype="multipart/form-data" data-foto data-breed="<?= $foto['breed'] ?>" data-hoog="<?= $foto['hoog'] ?>">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="foto" value="<?= e($name) ?>">
          <label class="btn btn-ghost kies">Andere foto kiezen<input type="file" accept="image/*" aria-label="Andere foto kiezen voor <?= e($foto['titel']) ?>"></label>
          <p class="melding melding-fout fout" role="alert" hidden></p>
          <div class="bijsnijden" hidden>
            <canvas width="<?= $foto['breed'] ?>" height="<?= $foto['hoog'] ?>" tabindex="0" role="img" aria-label="Nieuwe foto. Verschuif ze met de pijltjestoetsen."></canvas>
            <p class="hint">Sleep de foto op haar plaats.</p>
            <label>Inzoomen<input type="range" min="1" max="3" step="0.01" value="1"></label>
            <div class="acties">
              <button class="btn" type="submit">Op de website zetten</button>
              <button class="btn btn-ghost" type="button" data-annuleer>Annuleren</button>
            </div>
          </div>
        </form>
        <?php if ($own): ?>
        <form method="post" data-bevestig="De oorspronkelijke foto terugzetten? Jullie eigen foto verdwijnt dan.">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="foto" value="<?= e($name) ?>">
          <button class="tekstknop" name="actie" value="herstel">Oorspronkelijke foto terugzetten</button>
        </form>
        <?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
</main>
</body>
</html>
