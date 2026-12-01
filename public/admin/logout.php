<?php
/** Abmelden (nur per POST mit CSRF-Token). */
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $c['path'], 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}
header('Location: login.php');
exit;
