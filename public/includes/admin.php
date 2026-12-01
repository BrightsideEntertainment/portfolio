<?php
/**
 * Gemeinsamer Rahmen für den Admin-Bereich: Sicherheits-Header, Kopf mit Navigation, Statusmeldungen.
 */
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

function admin_head(string $title, ?array $user = null): void
{
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    page_head($title . ' – Admin', '', ['base' => '../', 'noindex' => true]);
    echo '<div class="admin">';
    if ($user) {
        echo '<div class="admin-bar"><div class="wrap"><strong>Admin</strong><nav aria-label="Admin-Navigation">'
            . '<a href="index.php">Projekte</a><a href="edit.php">Neues Projekt</a><a href="index.php#nachrichten">Nachrichten</a>'
            . '<a href="../" target="_blank" rel="noopener">Website ansehen</a>'
            . '<form class="inline" method="post" action="logout.php">' . csrf_field()
            . '<button class="linkbtn" type="submit" style="color:inherit">Abmelden (' . e($user['username']) . ')</button></form>'
            . '</nav></div></div>';
    }
    $f = flash();
    echo '<main id="inhalt" class="section"><div class="wrap">';
    if ($f) {
        echo '<p class="flash ' . ($f['type'] === 'ok' ? '' : 'bad') . '" role="status">' . e($f['msg']) . '</p>';
    }
}

function admin_foot(): void
{
    echo '</div></main></div></body></html>';
}
