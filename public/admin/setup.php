<?php
/**
 * Einmaliges Anlegen des ersten Admin-Benutzers.
 * Funktioniert nur, wenn in config.php SETUP_TOKEN gesetzt ist UND noch kein Benutzer existiert.
 * Danach SETUP_TOKEN aus config.php löschen.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$error = '';
$done = false;
$enabled = defined('SETUP_TOKEN') && strlen((string)SETUP_TOKEN) >= 16;

try {
    $hasUser = $enabled && (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    if ($enabled && !$hasUser && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string)($_POST['token'] ?? '');
        $username = trim((string)($_POST['username'] ?? ''));
        $pw = (string)($_POST['password'] ?? '');
        $pw2 = (string)($_POST['password2'] ?? '');
        if (!csrf_valid()) {
            $error = 'Die Seite war zu lange offen. Bitte noch einmal versuchen.';
        } elseif (!hash_equals((string)SETUP_TOKEN, $token)) {
            $error = 'Das Setup-Token stimmt nicht.';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
            $error = 'Der Benutzername braucht 3 bis 60 Zeichen (Buchstaben, Zahlen, . _ -).';
        } elseif (mb_strlen($pw) < 12) {
            $error = 'Das Passwort braucht mindestens 12 Zeichen.';
        } elseif ($pw !== $pw2) {
            $error = 'Die beiden Passwörter sind nicht gleich.';
        } else {
            $stmt = db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
            $stmt->execute([$username, password_hash($pw, PASSWORD_DEFAULT)]);
            $done = true;
            $hasUser = true;
        }
    }
} catch (Throwable $e) {
    error_log('admin/setup: ' . $e->getMessage());
    $error = 'Die Datenbank ist gerade nicht erreichbar oder noch nicht eingerichtet.';
    $hasUser = false;
}

admin_head('Einrichtung');
?>
<div class="login-box">
  <h1>Einrichtung</h1>
  <?php if (!$enabled): ?>
    <p>Die Einrichtung ist abgeschaltet. Sie wird aktiv, sobald in <code>config.php</code> ein <code>SETUP_TOKEN</code> mit mindestens 16 Zeichen steht.</p>
  <?php elseif ($done): ?>
    <p class="flash" role="status">Der Admin-Benutzer wurde angelegt. Bitte jetzt <code>SETUP_TOKEN</code> aus <code>config.php</code> löschen.</p>
    <p><a class="btn btn-wine" href="login.php">Zur Anmeldung</a></p>
  <?php elseif ($hasUser): ?>
    <p>Es gibt bereits einen Admin-Benutzer. Löschen Sie <code>SETUP_TOKEN</code> aus <code>config.php</code>.</p>
    <p><a class="btn btn-wine" href="login.php">Zur Anmeldung</a></p>
  <?php else: ?>
    <?php if ($error): ?><p class="flash bad" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form class="form admin-form" method="post" action="setup.php" style="padding:0">
      <?= csrf_field() ?>
      <div class="field"><label for="token">Setup-Token (aus config.php)</label><input id="token" name="token" type="password" autocomplete="off" required></div>
      <div class="field"><label for="username">Benutzername</label><input id="username" name="username" type="text" autocomplete="username" required></div>
      <div class="field"><label for="password">Passwort (mindestens 12 Zeichen)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required></div>
      <div class="field"><label for="password2">Passwort wiederholen</label><input id="password2" name="password2" type="password" autocomplete="new-password" minlength="12" required></div>
      <div><button class="btn btn-wine" type="submit">Benutzer anlegen</button></div>
    </form>
  <?php endif; ?>
</div>
<?php admin_foot();
