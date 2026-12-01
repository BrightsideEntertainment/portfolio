<?php
/** Admin-Übersicht: Projekte (löschen, veröffentlichen) und Kontaktanfragen. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (!csrf_valid()) {
            flash('Die Seite war zu lange offen. Bitte noch einmal versuchen.', 'bad');
        } elseif ($action === 'delete_project' && $id > 0) {
            $stmt = db()->prepare('SELECT cover_image FROM projects WHERE id = ?');
            $stmt->execute([$id]);
            $cover = $stmt->fetchColumn();
            $del = db()->prepare('DELETE FROM projects WHERE id = ?');
            $del->execute([$id]);
            if ($del->rowCount() > 0) {
                delete_cover_file($cover ?: null);
                flash('Das Projekt wurde gelöscht.');
            } else {
                flash('Das Projekt gibt es nicht mehr.', 'bad');
            }
        } elseif ($action === 'toggle_publish' && $id > 0) {
            $stmt = db()->prepare('UPDATE projects SET published = 1 - published WHERE id = ?');
            $stmt->execute([$id]);
            flash('Der Status wurde geändert.');
        } elseif ($action === 'message_read' && $id > 0) {
            $stmt = db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?');
            $stmt->execute([$id]);
            flash('Die Nachricht ist als gelesen markiert.');
        } elseif ($action === 'message_delete' && $id > 0) {
            $stmt = db()->prepare('DELETE FROM messages WHERE id = ?');
            $stmt->execute([$id]);
            flash('Die Nachricht wurde gelöscht.');
        }
    } catch (Throwable $e) {
        error_log('admin/index: ' . $e->getMessage());
        flash('Das hat nicht geklappt. Bitte noch einmal versuchen.', 'bad');
    }
    header('Location: index.php');
    exit;
}

$projects = [];
$messages = [];
$loadError = '';
try {
    $projects = db()->query(
        'SELECT p.id, p.title, p.slug, p.year, p.featured, p.published, c.name AS category
         FROM projects p JOIN categories c ON c.id = p.category_id
         ORDER BY p.created_at DESC, p.id DESC'
    )->fetchAll();
    $messages = db()->query('SELECT id, name, email, subject, body, is_read, created_at FROM messages ORDER BY id DESC LIMIT 100')->fetchAll();
} catch (Throwable $e) {
    error_log('admin/index: ' . $e->getMessage());
    $loadError = 'Die Daten konnten nicht geladen werden.';
}

admin_head('Übersicht', $user);
?>
<h1>Projekte</h1>
<?php if ($loadError): ?><p class="flash bad" role="alert"><?= e($loadError) ?></p><?php endif; ?>
<p><a class="btn btn-wine" href="edit.php">Neues Projekt</a></p>

<div class="table-wrap">
<table>
  <caption class="mono" style="text-align:left;padding:1rem 0 .5rem"><?= count($projects) ?> Projekte</caption>
  <thead><tr><th>Titel</th><th>Kategorie</th><th>Jahr</th><th>Status</th><th>Aktionen</th></tr></thead>
  <tbody>
  <?php foreach ($projects as $p): ?>
    <tr>
      <td><?= e($p['title']) ?><?= $p['featured'] ? ' <span class="badge">Hervorgehoben</span>' : '' ?></td>
      <td><?= e($p['category']) ?></td>
      <td><?= e($p['year'] !== null ? (string)$p['year'] : '–') ?></td>
      <td><span class="badge <?= $p['published'] ? 'live' : '' ?>"><?= $p['published'] ? 'Online' : 'Entwurf' ?></span></td>
      <td class="actions">
        <a href="edit.php?id=<?= (int)$p['id'] ?>">Bearbeiten</a> ·
        <?php if ($p['published']): ?><a href="../projekt.php?slug=<?= e(rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener">Ansehen</a> · <?php endif; ?>
        <form class="inline" method="post" action="index.php"><?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle_publish"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="linkbtn" style="color:var(--wine)" type="submit"><?= $p['published'] ? 'Offline nehmen' : 'Veröffentlichen' ?></button>
        </form> ·
        <form class="inline" method="post" action="index.php" onsubmit="return confirm('Projekt «<?= e(addslashes($p['title'])) ?>» wirklich löschen? Das lässt sich nicht rückgängig machen.');"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_project"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="linkbtn" type="submit">Löschen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$projects && !$loadError): ?>
    <tr><td colspan="5">Noch keine Projekte. Lege das erste mit «Neues Projekt» an.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>

<h2 id="nachrichten" style="margin-top:4rem">Nachrichten</h2>
<?php if (!$messages): ?>
  <p>Noch keine Anfragen über das Kontaktformular.</p>
<?php endif; ?>
<?php foreach ($messages as $m): ?>
  <article style="border-top:1px solid var(--line);padding:1.25rem 0">
    <p class="mono" style="margin:0 0 .25rem">
      <?= e($m['created_at']) ?> · <?= e($m['subject']) ?> <?= $m['is_read'] ? '' : '<span class="badge live">Neu</span>' ?>
    </p>
    <p style="margin:0"><strong><?= e($m['name']) ?></strong> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></p>
    <p style="white-space:pre-line;max-width:70ch"><?= e($m['body']) ?></p>
    <form class="inline" method="post" action="index.php"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
      <?php if (!$m['is_read']): ?><button class="linkbtn" style="color:var(--wine)" name="action" value="message_read" type="submit">Als gelesen markieren</button> · <?php endif; ?>
      <button class="linkbtn" name="action" value="message_delete" type="submit" onclick="return confirm('Nachricht wirklich löschen?');">Löschen</button>
    </form>
  </article>
<?php endforeach; ?>
<?php admin_foot();
