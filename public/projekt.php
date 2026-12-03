<?php
/**
 * Projekt-Detailseite: projekt.php?slug=mein-projekt
 * Lädt das Projekt aus der Datenbank und bettet das Medium (YouTube/Vimeo/Spotify) per oEmbed ein.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$slug = (string)($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9-]{1,150}$/', $slug)) {
    fail_page(404, 'Projekt nicht gefunden', 'Dieses Projekt gibt es nicht (mehr).');
}

try {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM projects p JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.published = 1'
    );
    $stmt->execute([$slug]);
    $p = $stmt->fetch();
} catch (Throwable $e) {
    error_log('projekt.php: ' . $e->getMessage());
    fail_page(503, 'Gerade nicht verfügbar', 'Die Projekte können im Moment nicht geladen werden. Bitte versuchen Sie es später noch einmal.');
}

if (!$p) {
    fail_page(404, 'Projekt nicht gefunden', 'Dieses Projekt gibt es nicht (mehr).');
}

$embed = media_embed_html($p['media_url'], $p['title']);
$hasCover = !empty($p['cover_image']) && preg_match('~^uploads/[a-f0-9]{20}\.(jpg|png|webp)$~', (string)$p['cover_image']);
$thumb = $hasCover ? null : media_thumb($p['media_url']);
$meta = array_filter([$p['client'], $p['year'] !== null ? (string)$p['year'] : null]);
$paragraphs = preg_split('/\R{2,}/', trim((string)$p['description'])) ?: [];

page_head($p['title'] . ' – Thomas Häder', (string)($p['summary'] ?: 'Projekt von Thomas Häder'));
?>
<main id="inhalt" class="section detail">
  <div class="wrap narrow">
    <p class="mono"><a class="back" href="./#zu-sehen">← Alle Projekte</a></p>
    <p class="mono"><?= e($p['category_name']) ?><?= $meta ? ' · ' . e(implode(' · ', $meta)) : '' ?></p>
    <h1><?= e($p['title']) ?></h1>
    <?php if (!empty($p['summary'])): ?>
      <p class="detail-lede"><?= e($p['summary']) ?></p>
    <?php endif; ?>

    <?php if (!empty($p['cover_image']) && preg_match('~^uploads/[a-f0-9]{20}\.(jpg|png|webp)$~', $p['cover_image'])): ?>
      <figure class="detail-cover"><img src="<?= e($p['cover_image']) ?>" alt="Titelbild: <?= e($p['title']) ?>"></figure>
    <?php endif; ?>

    <?php if ($thumb): ?>
      <figure class="detail-cover is-thumb"><img src="<?= e($thumb) ?>" alt="Titelbild: <?= e($p['title']) ?>" referrerpolicy="no-referrer" width="300" height="300"></figure>
    <?php endif; ?>

    <?php if ($embed): ?>
      <?= $embed ?>
    <?php elseif (!empty($p['media_url'])): ?>
      <p><a class="btn btn-line" href="<?= e($p['media_url']) ?>" target="_blank" rel="noopener">Zum Medium</a></p>
    <?php endif; ?>

    <?php foreach ($paragraphs as $para): if (trim($para) === '') continue; ?>
      <p><?= nl2br(e(trim($para))) ?></p>
    <?php endforeach; ?>

    <p class="detail-cta"><a class="btn btn-wine" href="kontakt.html">Ähnliches Projekt anfragen</a></p>
  </div>
</main>
<?php page_foot();
