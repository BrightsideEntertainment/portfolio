<?php
/**
 * JSON-Schnittstelle für die Projekt-Übersicht.
 *
 *   GET api/projects.php                  → alle veröffentlichten Projekte + Kategorien mit Anzahl
 *   GET api/projects.php?category=podcast → nur eine Kategorie (Kategorien-Liste bleibt vollständig)
 *
 * Antwort: { "ok": true, "categories": [{slug,name,count}], "projects": [{id,title,slug,category,…}] }
 * Fehler:  { "ok": false, "error": "…" } mit passendem HTTP-Status.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Cache-Control: no-cache');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_out(['ok' => false, 'error' => 'Nur GET ist erlaubt.'], 405);
}

$category = isset($_GET['category']) ? (string)$_GET['category'] : null;
if ($category !== null && $category !== '' && !preg_match('/^[a-z0-9-]{1,60}$/', $category)) {
    json_out(['ok' => false, 'error' => 'Ungültige Kategorie.'], 400);
}

try {
    $all = published_projects();
    $counts = [];
    foreach ($all as $p) {
        $counts[$p['category_slug']] = ($counts[$p['category_slug']] ?? 0) + 1;
    }
    $categories = [];
    foreach (all_categories() as $c) {
        if (!empty($counts[$c['slug']])) {          // nur Kategorien mit Projekten anzeigen
            $categories[] = ['slug' => $c['slug'], 'name' => $c['name'], 'count' => $counts[$c['slug']]];
        }
    }
    if ($category !== null && $category !== '' && !isset($counts[$category])) {
        json_out(['ok' => false, 'error' => 'Kategorie nicht gefunden.'], 404);
    }
    $rows = ($category !== null && $category !== '')
        ? array_values(array_filter($all, static fn(array $p): bool => $p['category_slug'] === $category))
        : $all;

    $fetchBudget = 2; // höchstens zwei neue oEmbed-Abfragen pro Aufruf, der Rest kommt aus dem Zwischenspeicher
    $projects = array_map(static function (array $p) use (&$fetchBudget): array {
        $media = media_info($p['media_url']);
        $thumb = null;
        if ($media !== null && empty($p['cover_image'])) {
            $thumb = media_thumb($p['media_url'], false);
            if ($thumb === null && $fetchBudget > 0) {
                $fetchBudget--;
                $thumb = media_thumb($p['media_url'], true);
            }
        }
        return [
            'id'       => (int)$p['id'],
            'title'    => $p['title'],
            'slug'     => $p['slug'],
            'category' => ['slug' => $p['category_slug'], 'name' => $p['category_name']],
            'client'   => $p['client'],
            'year'     => $p['year'] !== null ? (int)$p['year'] : null,
            'summary'  => $p['summary'],
            'cover'    => $p['cover_image'],
            'thumb'    => $thumb,
            'media'    => $media['provider'] ?? null,
            'featured' => (bool)$p['featured'],
            'url'      => 'projekt.php?slug=' . rawurlencode($p['slug']),
        ];
    }, $rows);

    json_out(['ok' => true, 'categories' => $categories, 'projects' => $projects]);
} catch (Throwable $e) {
    error_log('api/projects: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Die Projekte sind gerade nicht verfügbar.'], 503);
}
