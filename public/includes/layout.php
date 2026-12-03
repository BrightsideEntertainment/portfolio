<?php
/**
 * Gemeinsamer Seitenrahmen für die PHP-Seiten (Detailseite, Admin).
 * Die statischen Seiten (index, über mich, kontakt) haben denselben Kopf und Fuss direkt im HTML.
 */
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * @param array{base?:string, header?:string, noindex?:bool, current?:string} $opts
 *   base: Pfad zur Site-Wurzel («» oder «../»), header: «light» | «dark», noindex: Suchmaschinen aussperren
 */
function page_head(string $title, string $description = '', array $opts = []): void
{
    $base = $opts['base'] ?? '';
    $dark = ($opts['header'] ?? 'light') === 'dark';
    $headClass = $dark ? 'site-head on-dark band-ink' : 'site-head on-light';
    echo "<!doctype html>\n<html lang=\"de-CH\">\n<head>\n<meta charset=\"utf-8\">\n"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1, viewport-fit=cover\">\n"
        . '<title>' . e($title) . "</title>\n";
    if ($description !== '') {
        echo '<meta name="description" content="' . e($description) . "\">\n";
    }
    if (!empty($opts['noindex'])) {
        echo "<meta name=\"robots\" content=\"noindex, nofollow\">\n";
    }
    echo "<meta name=\"theme-color\" content=\"#f1ece4\">\n"
        . "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n"
        . "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n"
        . "<link rel=\"stylesheet\" href=\"https://fonts.googleapis.com/css2?family=Geist:wght@400;500&family=Geist+Mono:wght@400;500&family=Instrument+Serif:ital@0;1&display=swap\">\n"
        . '<link rel="stylesheet" href="' . e($base) . "assets/css/style.css?v=20261204\">\n"
        . "<script>document.documentElement.classList.add('js');</script>\n</head>\n<body>\n"
        . "<a class=\"skip\" href=\"#inhalt\">Zum Inhalt springen</a>\n"
        . '<header class="' . $headClass . "\"><div class=\"wrap\">\n"
        . '<a class="wordmark" href="' . e($base) . './">Thomas <em>Häder</em></a>' . "\n"
        . "<nav class=\"nav\" aria-label=\"Hauptnavigation\">\n"
        . '<a href="' . e($base) . './#zu-sehen">Zu sehen</a>' . "\n"
        . '<a href="' . e($base) . './#zu-hoeren">Zu hören</a>' . "\n"
        . '<a href="' . e($base) . 'ueber-mich.html">Über mich</a>' . "\n"
        . '<a href="' . e($base) . 'kontakt.html">Kontakt</a>' . "\n"
        . "</nav></div></header>\n";
}

function page_foot(string $base = ''): void
{
    echo "<footer class=\"site-foot\"><div class=\"wrap\">\n"
        . "<span class=\"mono\">© 2026 Thomas Häder</span><span class=\"mono\">Chur · Graubünden</span>\n"
        . "</div></footer>\n</body>\n</html>\n";
}
