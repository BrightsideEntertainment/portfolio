<?php
/** Anmeldung zum Admin-Bereich. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$error = '';
try {
    if (current_user()) {
        header('Location: index.php');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (!csrf_valid()) {
            $error = 'Die Seite war zu lange offen. Bitte noch einmal versuchen.';
        } elseif (login_throttled()) {
            $error = 'Zu viele Versuche. Bitte warten Sie zehn Minuten.';
        } else {
            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $row = $stmt->fetch();
            // Immer einen Hash prüfen, damit die Antwortzeit nichts über vorhandene Benutzer verrät
            $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsalt.usesomesillystringfors.uQnW1uWYkQ4O';
            if (password_verify($password, $hash) && $row) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$row['id'];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }
            login_failed();
            $error = 'Benutzername oder Passwort stimmt nicht.';
        }
    }
} catch (Throwable $e) {
    error_log('admin/login: ' . $e->getMessage());
    $error = 'Die Datenbank ist gerade nicht erreichbar.';
}

admin_head('Anmelden');
?>
<div class="login-box">
  <h1>Anmelden</h1>
  <?php if ($error): ?><p class="flash bad" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form class="form admin-form" method="post" action="login.php" style="padding:0">
    <?= csrf_field() ?>
    <div class="field">
      <label for="username">Benutzername</label>
      <input id="username" name="username" type="text" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">Passwort</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <div><button class="btn btn-wine" type="submit">Anmelden</button></div>
  </form>
</div>
<?php admin_foot();
