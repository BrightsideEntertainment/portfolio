<?php
/**
 * Gemeinsame Hilfsfunktionen: Ausgabe, JSON, Sessions/CSRF, Login, Slugs, Bild-Upload, oEmbed.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const UPLOAD_DIR = __DIR__ . '/../uploads';
const UPLOAD_URL = 'uploads';

/* ---------- Ausgabe ---------- */

/** HTML-Escape für jede Ausgabe von Datenbankwerten. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** «Fehlerseite» ohne technische Details. */
function fail_page(int $code, string $title, string $text): void
{
    http_response_code($code);
    require_once __DIR__ . '/layout.php';
    page_head($title . ' – Thomas Häder', $text);
    echo '<main id="inhalt" class="section"><div class="wrap narrow"><h1>' . e($title) . '</h1><p>' . e($text)
        . '</p><p><a class="btn btn-wine" href="./">Zur Startseite</a></p></div></main>';
    page_foot();
    exit;
}

/* ---------- Slugs ---------- */

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'œ' => 'oe',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ý' => 'y', 'ÿ' => 'y',
    ]);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'projekt';
}

/** Macht einen Slug eindeutig (hängt -2, -3 … an). $ignoreId: beim Bearbeiten das eigene Projekt ausnehmen. */
function unique_slug(string $slug, ?int $ignoreId = null): string
{
    $candidate = $slug;
    $n = 2;
    $stmt = db()->prepare('SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?');
    while (true) {
        $stmt->execute([$candidate, $ignoreId ?? 0]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $slug . '-' . $n++;
    }
}

/* ---------- Sessions, CSRF, Login ---------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
    session_name('portfolio_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    start_session();
    $sent = (string)($_POST['csrf'] ?? '');
    return $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, username FROM users WHERE id = ?');
    $stmt->execute([(int)$_SESSION['uid']]);
    return $stmt->fetch() ?: null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/** Einfache Bremse gegen Passwort-Raten: max. 5 Fehlversuche pro Session in 10 Minuten. */
function login_throttled(): bool
{
    start_session();
    $fails = array_filter($_SESSION['login_fails'] ?? [], static fn(int $t): bool => $t > time() - 600);
    $_SESSION['login_fails'] = $fails;
    return count($fails) >= 5;
}

function login_failed(): void
{
    start_session();
    $_SESSION['login_fails'][] = time();
}

function flash(?string $message = null, string $type = 'ok'): ?array
{
    start_session();
    if ($message !== null) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Kategorien und Projekte ---------- */

function all_categories(): array
{
    return db()->query('SELECT id, name, slug FROM categories ORDER BY id')->fetchAll();
}

/** Veröffentlichte Projekte, optional nach Kategorie-Slug gefiltert. */
function published_projects(?string $categorySlug = null): array
{
    $sql = 'SELECT p.id, p.title, p.slug, p.client, p.year, p.summary, p.cover_image, p.media_url, p.featured,
                   c.name AS category_name, c.slug AS category_slug
            FROM projects p JOIN categories c ON c.id = p.category_id
            WHERE p.published = 1';
    $params = [];
    if ($categorySlug !== null && $categorySlug !== '') {
        $sql .= ' AND c.slug = ?';
        $params[] = $categorySlug;
    }
    $sql .= ' ORDER BY p.featured DESC, p.year DESC, p.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/* ---------- Bild-Upload ---------- */

/**
 * Speichert ein hochgeladenes Titelbild. Gibt den relativen Pfad (z. B. «uploads/ab12.jpg») zurück.
 * Wirft eine RuntimeException mit verständlicher Meldung bei Fehlern.
 */
function save_cover_upload(array $file): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Das Bild ist zu gross (maximal 5 MB).');
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Das Bild konnte nicht hochgeladen werden.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Das Bild ist zu gross (maximal 5 MB).');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($types[$info[2]])) {
        throw new RuntimeException('Erlaubt sind nur JPG-, PNG- und WebP-Bilder.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Der Upload-Ordner konnte nicht angelegt werden.');
    }
    // Keine Skriptausführung im Upload-Ordner
    $ht = UPLOAD_DIR . '/.htaccess';
    if (!is_file($ht)) {
        // Nur portable Direktiven: php_flag/RemoveHandler führen unter PHP-FPM (Hostpoint) zu HTTP 500.
        file_put_contents($ht, "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar)$\">\n    Require all denied\n</FilesMatch>\n");
    }
    $name = bin2hex(random_bytes(10)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
    }
    return UPLOAD_URL . '/' . $name;
}

function delete_cover_file(?string $path): void
{
    if ($path && preg_match('~^uploads/[a-f0-9]{20}\.(jpg|png|webp)$~', $path)) {
        $full = UPLOAD_DIR . '/' . basename($path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

/* ---------- Medien: YouTube / Vimeo / Spotify (oEmbed) ---------- */

/**
 * Erkennt Anbieter und ID aus einer Medien-URL. null = nicht unterstützt.
 * Zurück: provider, embed_src (eigene, feste Einbettungs-URL), oembed (Endpunkt), height.
 */
function media_info(?string $url): ?array
{
    $url = trim((string)$url);
    $p = parse_url($url);
    if ($url === '' || !$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) {
        return null;
    }
    $host = strtolower(preg_replace('/^www\./', '', $p['host']));
    $path = $p['path'] ?? '';
    parse_str($p['query'] ?? '', $q);
    $enc = rawurlencode($url);

    $ytId = null;
    if ($host === 'youtu.be' && preg_match('~^/([\w-]{11})~', $path, $m)) {
        $ytId = $m[1];
    } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
        if ($path === '/watch' && isset($q['v']) && preg_match('~^[\w-]{11}$~', (string)$q['v'])) {
            $ytId = (string)$q['v'];
        } elseif (preg_match('~^/(?:embed|shorts|live)/([\w-]{11})~', $path, $m)) {
            $ytId = $m[1];
        }
    }
    if ($ytId !== null) {
        return [
            'provider' => 'youtube',
            'embed_src' => 'https://www.youtube-nocookie.com/embed/' . $ytId,
            'oembed' => 'https://www.youtube.com/oembed?format=json&url=' . $enc,
            'height' => null,
        ];
    }
    if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('~/(?:video/)?(\d{5,})~', $path, $m)) {
        return [
            'provider' => 'vimeo',
            'embed_src' => 'https://player.vimeo.com/video/' . $m[1],
            'oembed' => 'https://vimeo.com/api/oembed.json?url=' . $enc,
            'height' => null,
        ];
    }
    if ($host === 'open.spotify.com'
        && preg_match('~^/(?:intl-[a-z-]+/)?(show|episode|track|playlist|album)/([A-Za-z0-9]{10,30})~', $path, $m)) {
        $compact = in_array($m[1], ['episode', 'track'], true);
        return [
            'provider' => 'spotify',
            'embed_src' => 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2],
            'oembed' => 'https://open.spotify.com/oembed?url=' . $enc,
            'height' => $compact ? 152 : 352,
        ];
    }
    return null;
}

/** Ob die Medien-URL von einem unterstützten Anbieter stammt (für die Validierung im Admin). */
function media_url_supported(?string $url): bool
{
    return media_info($url) !== null;
}

/** Holt (und cacht 7 Tage) die oEmbed-Antwort. Gibt [] zurück, wenn der Anbieter nicht antwortet. */
function oembed_data(array $info, string $url, bool $network = true): array
{
    $key = hash('sha256', $url);
    try {
        $stmt = db()->prepare('SELECT payload, fetched_at FROM oembed_cache WHERE url_hash = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if ($row && strtotime((string)$row['fetched_at']) > time() - 7 * 86400) {
            return json_decode((string)$row['payload'], true) ?: [];
        }
    } catch (Throwable $e) {
        // Cache-Tabelle fehlt noch: ohne Cache weiterarbeiten
    }

    $data = [];
    if (!$network) {
        return $data;
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($info['oembed']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'PortfolioThomasHaeder/1.0',
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (is_string($body) && $status === 200) {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
    }

    if ($data) {
        try {
            $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
            $del = db()->prepare('DELETE FROM oembed_cache WHERE url_hash = ?');
            $del->execute([$key]);
            $ins = db()->prepare('INSERT INTO oembed_cache (url_hash, payload) VALUES (?, ?)');
            $ins->execute([$key, $payload]);
        } catch (Throwable $e) {
            // Cache ist optional
        }
    }
    return $data;
}

/**
 * Vorschaubild des Mediums (Spotify-Cover, YouTube-/Vimeo-Standbild) aus der oEmbed-Antwort, oder null.
 * Nur https-Adressen bekannter Bild-Hosts werden akzeptiert. Mit $network = false wird nur der Zwischenspeicher gelesen.
 */
function media_thumb(?string $url, bool $network = true): ?string
{
    $info = media_info($url);
    if ($info === null) {
        return null;
    }
    $data = oembed_data($info, (string)$url, $network);
    $thumb = (string)($data['thumbnail_url'] ?? '');
    if ($thumb === '' || !str_starts_with($thumb, 'https://')) {
        return null;
    }
    $host = strtolower((string)parse_url($thumb, PHP_URL_HOST));
    if (!preg_match('~(^|\.)(scdn\.co|spotifycdn\.com|ytimg\.com|vimeocdn\.com)$~', $host)) {
        return null;
    }
    return $thumb;
}

/**
 * Fertiges, sicheres iframe-HTML für eine Medien-URL, oder null.
 * Die Einbettungs-Adresse kommt aus der oEmbed-Antwort, wird aber nur verwendet, wenn der Host bekannt ist;
 * sonst gilt die feste eigene Adresse. So landet nie fremdes HTML auf der Seite.
 */
function media_embed_html(?string $url, string $fallbackTitle = 'Medium'): ?string
{
    $info = media_info($url);
    if ($info === null) {
        return null;
    }
    $oembed = oembed_data($info, (string)$url);
    $src = $info['embed_src'];
    if (!empty($oembed['html']) && preg_match('~<iframe[^>]+src="([^"]+)"~i', (string)$oembed['html'], $m)) {
        $candidate = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        $host = strtolower((string)parse_url($candidate, PHP_URL_HOST));
        $allowed = ['www.youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'open.spotify.com'];
        if (str_starts_with($candidate, 'https://') && in_array($host, $allowed, true)) {
            // YouTube: die datenschutzfreundlichere Domain ohne Tracking-Cookies verwenden
            $src = $host === 'www.youtube.com'
                ? str_replace('//www.youtube.com/', '//www.youtube-nocookie.com/', $candidate)
                : $candidate;
        }
    }
    $title = trim((string)($oembed['title'] ?? '')) ?: $fallbackTitle;
    $isAudio = $info['provider'] === 'spotify';
    $class = 'embed ' . ($isAudio ? 'embed-audio' : 'embed-video');
    $style = $isAudio ? ' style="height:' . (int)$info['height'] . 'px"' : '';
    return '<div class="' . $class . '"' . $style . '><iframe src="' . e($src) . '" title="' . e($title)
        . '" loading="lazy" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"'
        . ' allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
}
