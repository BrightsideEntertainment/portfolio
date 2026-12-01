<?php
/** Projekt anlegen oder bearbeiten (edit.php = neu, edit.php?id=5 = bearbeiten). */
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$user = require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$categories = [];
$project = [
    'title' => '', 'category_id' => 0, 'client' => '', 'year' => '', 'summary' => '', 'description' => '',
    'media_url' => '', 'featured' => 0, 'published' => 1, 'cover_image' => '',
];

try {
    $categories = all_categories();
    if ($id > 0) {
        $stmt = db()->prepare('SELECT * FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            flash('Dieses Projekt gibt es nicht (mehr).', 'bad');
            header('Location: index.php');
            exit;
        }
        $project = array_merge($project, $existing);
        $project['year'] = $existing['year'] !== null ? (string)$existing['year'] : '';
    }
} catch (Throwable $e) {
    error_log('admin/edit: ' . $e->getMessage());
    flash('Die Daten konnten nicht geladen werden.', 'bad');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = [
        'title'       => trim((string)($_POST['title'] ?? '')),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'client'      => trim((string)($_POST['client'] ?? '')),
        'year'        => trim((string)($_POST['year'] ?? '')),
        'summary'     => trim((string)($_POST['summary'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'media_url'   => trim((string)($_POST['media_url'] ?? '')),
        'featured'    => isset($_POST['featured']) ? 1 : 0,
        'published'   => isset($_POST['published']) ? 1 : 0,
    ];
    $removeCover = isset($_POST['remove_cover']);

    if (!csrf_valid()) {
        $errors['form'] = 'Die Seite war zu lange offen. Bitte noch einmal speichern.';
    }
    if ($in['title'] === '' || mb_strlen($in['title']) > 150) {
        $errors['title'] = 'Bitte einen Titel mit höchstens 150 Zeichen angeben.';
    }
    if (!in_array($in['category_id'], array_map(static fn(array $c): int => (int)$c['id'], $categories), true)) {
        $errors['category_id'] = 'Bitte eine Kategorie wählen.';
    }
    if (mb_strlen($in['client']) > 150) {
        $errors['client'] = 'Höchstens 150 Zeichen.';
    }
    if ($in['year'] !== '' && (!ctype_digit($in['year']) || (int)$in['year'] < 1990 || (int)$in['year'] > 2100)) {
        $errors['year'] = 'Bitte ein Jahr zwischen 1990 und 2100 angeben.';
    }
    if (mb_strlen($in['summary']) > 300) {
        $errors['summary'] = 'Die Kurzbeschreibung darf höchstens 300 Zeichen haben.';
    }
    if (mb_strlen($in['description']) > 10000) {
        $errors['description'] = 'Die Beschreibung ist zu lang (maximal 10 000 Zeichen).';
    }
    if ($in['media_url'] !== '' && (mb_strlen($in['media_url']) > 255 || !media_url_supported($in['media_url']))) {
        $errors['media_url'] = 'Bitte einen Link von YouTube, Vimeo oder Spotify angeben (Show, Folge, Titel oder Video).';
    }

    $newCover = null;
    $hasUpload = isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$errors && $hasUpload) {
        try {
            $newCover = save_cover_upload($_FILES['cover']);
        } catch (RuntimeException $ex) {
            $errors['cover'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        try {
            $cover = (string)$project['cover_image'];
            if ($newCover !== null) {
                delete_cover_file($cover ?: null);
                $cover = $newCover;
            } elseif ($removeCover) {
                delete_cover_file($cover ?: null);
                $cover = '';
            }
            $params = [
                $in['category_id'], $in['title'], $in['client'] ?: null, $in['year'] !== '' ? (int)$in['year'] : null,
                $in['summary'] ?: null, $in['description'] ?: null, $cover ?: null, $in['media_url'] ?: null,
                $in['featured'], $in['published'],
            ];
            if ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE projects SET category_id=?, title=?, client=?, year=?, summary=?, description=?, cover_image=?, media_url=?, featured=?, published=? WHERE id=?'
                );
                $stmt->execute([...$params, $id]);
                flash('Das Projekt wurde gespeichert.');
            } else {
                $slug = unique_slug(slugify($in['title']));
                $stmt = db()->prepare(
                    'INSERT INTO projects (category_id, title, client, year, summary, description, cover_image, media_url, featured, published, slug)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([...$params, $slug]);
                flash('Das Projekt wurde angelegt.');
            }
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            error_log('admin/edit: ' . $e->getMessage());
            if ($newCover !== null) {
                delete_cover_file($newCover);
            }
            $errors['form'] = 'Das Speichern hat nicht geklappt. Bitte noch einmal versuchen.';
        }
    }
    // Eingaben für die erneute Anzeige übernehmen (Titelbild bleibt wie gespeichert)
    $project = array_merge($project, $in);
}

$field = static function (string $name) use ($errors): string {
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
};
$err = static fn(string $name): string => isset($errors[$name])
    ? '<span class="err" id="err-' . $name . '" role="alert">' . e($errors[$name]) . '</span>' : '';

admin_head($id > 0 ? 'Projekt bearbeiten' : 'Neues Projekt', $user);
?>
<h1><?= $id > 0 ? 'Projekt bearbeiten' : 'Neues Projekt' ?></h1>
<?php if (isset($errors['form'])): ?><p class="flash bad" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>

<form class="form admin-form" method="post" action="edit.php<?= $id > 0 ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

  <div class="field">
    <label for="title">Titel</label>
    <input id="title" name="title" type="text" maxlength="150" required value="<?= e((string)$project['title']) ?>"<?= $field('title') ?>>
    <?= $err('title') ?>
  </div>

  <div class="row">
    <div class="field">
      <label for="category_id">Kategorie</label>
      <select id="category_id" name="category_id" required<?= $field('category_id') ?>>
        <option value="">Bitte wählen</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"<?= (int)$project['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('category_id') ?>
    </div>
    <div class="field">
      <label for="year">Jahr</label>
      <input id="year" name="year" type="text" inputmode="numeric" maxlength="4" value="<?= e((string)$project['year']) ?>"<?= $field('year') ?>>
      <?= $err('year') ?>
    </div>
  </div>

  <div class="field">
    <label for="client">Auftraggeber / Format</label>
    <input id="client" name="client" type="text" maxlength="150" value="<?= e((string)$project['client']) ?>"<?= $field('client') ?>>
    <?= $err('client') ?>
  </div>

  <div class="field">
    <label for="summary">Kurzbeschreibung (Karte, höchstens 300 Zeichen)</label>
    <input id="summary" name="summary" type="text" maxlength="300" value="<?= e((string)$project['summary']) ?>"<?= $field('summary') ?>>
    <?= $err('summary') ?>
  </div>

  <div class="field">
    <label for="description">Beschreibung (Leerzeile = neuer Absatz)</label>
    <textarea id="description" name="description" rows="8"<?= $field('description') ?>><?= e((string)$project['description']) ?></textarea>
    <?= $err('description') ?>
  </div>

  <div class="field">
    <label for="media_url">Medien-Link (YouTube, Vimeo oder Spotify)</label>
    <input id="media_url" name="media_url" type="url" maxlength="255" placeholder="https://open.spotify.com/…" value="<?= e((string)$project['media_url']) ?>"<?= $field('media_url') ?>>
    <p class="hint">Wird auf der Detailseite per oEmbed eingebettet.</p>
    <?= $err('media_url') ?>
  </div>

  <div class="field">
    <label for="cover">Titelbild (JPG, PNG oder WebP, höchstens 5 MB)</label>
    <?php if (!empty($project['cover_image'])): ?>
      <img class="thumb" src="../<?= e((string)$project['cover_image']) ?>" alt="Aktuelles Titelbild">
      <label class="check"><input type="checkbox" name="remove_cover" value="1"> Titelbild entfernen</label>
    <?php endif; ?>
    <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"<?= $field('cover') ?>>
    <?= $err('cover') ?>
  </div>

  <label class="check"><input type="checkbox" name="featured" value="1"<?= $project['featured'] ? ' checked' : '' ?>> Hervorgehoben (erscheint zuerst)</label>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $project['published'] ? ' checked' : '' ?>> Veröffentlicht (sonst Entwurf)</label>

  <div class="form-foot">
    <button class="btn btn-wine" type="submit">Speichern</button>
    <a href="index.php">Abbrechen</a>
  </div>
</form>
<?php admin_foot();
