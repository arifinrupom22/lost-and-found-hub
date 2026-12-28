<?php
/**
 * Report a lost or found item.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$user = require_member();
$defaultType = ($_GET['type'] ?? '') === 'found' ? 'Found' : (($_GET['type'] ?? '') === 'lost' ? 'Lost' : 'Lost');

$old = [
    'title'       => '',
    'status'      => $defaultType,
    'category'    => '',
    'location'    => '',
    'happened_on' => '',
];
$errors = [];

if (is_post()) {
    foreach (array_keys($old) as $field) {
        $old[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    [$clean, $errors] = validate($old, [
        'title'       => 'required|min:4|max:120',
        'status'      => 'required|max:12',
        'category'    => 'required|max:40',
        'location'    => 'required|min:3|max:120',
        'happened_on' => 'max:40',
    ]);

    if (isset($clean['category']) && $clean['category'] !== '' && isset(categories()[$clean['category']]) === false) {
        $errors['category'] = 'Please pick a category from the list.';
    }
    if (isset($clean['status']) && $clean['status'] !== '' && in_array($clean['status'], item_statuses(), true) === false) {
        $errors['status'] = 'Please choose either Lost or Found.';
    }

    if ($errors === []) {
        $imagePath = '';
        $photo = $_FILES['photo'] ?? null;
        if (is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($photo['error'] !== UPLOAD_ERR_OK) {
                $errors['photo'] = 'The photo could not be uploaded. Please try again.';
            } elseif ($photo['size'] > MAX_UPLOAD_BYTES) {
                $errors['photo'] = 'Photos must be smaller than 4 MB.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
                if (isset(ALLOWED_IMAGE_TYPES[$mime]) === false) {
                    $errors['photo'] = 'Please upload a JPG, PNG, WEBP or GIF image.';
                } else {
                    if (is_dir(UPLOAD_PATH) === false) {
                        @mkdir(UPLOAD_PATH, 0775, true);
                    }
                    $filename = 'item-' . bin2hex(random_bytes(8)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
                    if (@move_uploaded_file($photo['tmp_name'], UPLOAD_PATH . '/' . $filename)) {
                        $imagePath = 'assets/uploads/' . $filename;
                    } else {
                        $errors['photo'] = 'The photo could not be saved on the server.';
                    }
                }
            }
        }
    }

    if ($errors === []) {
        $itemId = Store::instance()->createItem([
            'title'         => $clean['title'],
            'status'        => $clean['status'],
            'category'      => $clean['category'],
            'location'      => $clean['location'],
            'happened_on'   => $clean['happened_on'],
            'contact_name'  => (string) $user['name'],
            'contact_email' => (string) $user['email'],
            'image_path'    => $imagePath,
            'owner_user_id' => (int) $user['id'],
            'status_state'  => 'open',
        ]);

        if ($itemId === null) {
            $errors['general'] = 'The report could not be saved. Please try again.';
        } else {
            flash('success', 'Thanks! Your report is now live on the campus board.');
            $kind = $clean['status'] === 'Found' ? 'found' : 'lost';
            redirect('item.php?type=' . $kind . '&id=' . $itemId);
        }
    }
}

render_header(['title' => 'Report an item', 'active' => 'report']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">PUBLISH A LISTING</span><h1>Report an item</h1><p>Clear details help the right person recognise their belongings.</p></div></section>

<section class="form-section section-pad"><div class="container form-layout">
  <form class="report-form" method="post" action="report.php" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <?php if (isset($errors['general'])): ?>
      <p class="form-error form-error-banner" role="alert"><?= e($errors['general']) ?></p>
    <?php endif; ?>

    <fieldset class="form-group">
      <legend>What happened?</legend>
      <div class="status-toggle">
        <?php foreach (item_statuses() as $option): ?>
          <label class="status-option<?= $old['status'] === $option ? ' is-active' : '' ?>">
            <input type="radio" name="status" value="<?= e($option) ?>"<?= $old['status'] === $option ? ' checked' : '' ?> required>
            <span class="status-option-body"><strong><?= $option === 'Lost' ? 'I lost something' : 'I found something' ?></strong><small><?= $option === 'Lost' ? 'Publish a notice asking the campus to help.' : 'Publish a notice so the owner can claim it.' ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (isset($errors['status'])): ?><p class="form-error"><?= e($errors['status']) ?></p><?php endif; ?>
    </fieldset>

    <fieldset class="form-group">
      <legend>About the item</legend>
      <div class="form-field">
        <label for="title">Item name <span class="required">*</span></label>
        <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" placeholder="e.g. Black wireless earbuds" required>
        <?php if (isset($errors['title'])): ?><p class="form-error"><?= e($errors['title']) ?></p><?php endif; ?>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label for="category">Category <span class="required">*</span></label>
          <select id="category" name="category" required>
            <option value="">Choose a category…</option>
            <?php foreach (categories() as $name => $hint): ?>
              <option value="<?= e($name) ?>"<?= $old['category'] === $name ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['category'])): ?><p class="form-error"><?= e($errors['category']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="happened_on">When did it happen?</label>
          <input type="date" id="happened_on" name="happened_on" value="<?= e($old['happened_on']) ?>" max="<?= date('Y-m-d') ?>">
          <?php if (isset($errors['happened_on'])): ?><p class="form-error"><?= e($errors['happened_on']) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="form-field">
        <label for="location">Where did it happen? <span class="required">*</span></label>
        <input type="text" id="location" name="location" value="<?= e($old['location']) ?>" placeholder="e.g. Second floor of the central library" required>
        <p class="form-hint">A specific landmark makes the difference for anyone searching.</p>
        <?php if (isset($errors['location'])): ?><p class="form-error"><?= e($errors['location']) ?></p><?php endif; ?>
      </div>
      <div class="form-field">
        <label for="photo">Photo</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
        <p class="form-hint">Optional. JPG, PNG, WEBP or GIF, up to 4 MB.</p>
        <?php if (isset($errors['photo'])): ?><p class="form-error"><?= e($errors['photo']) ?></p><?php endif; ?>
      </div>
    </fieldset>

    <div class="form-submit">
      <button class="button button-primary" type="submit">Publish listing <span aria-hidden="true">↗</span></button>
      <a class="button button-quiet" href="browse.php">Cancel</a>
    </div>
  </form>

  <aside class="form-aside">
    <h2>Tips for a good listing</h2>
    <ul class="tip-list">
      <li><span class="tip-index">01</span><div><strong>Be specific</strong><p>“Blue backpack, front zip pocket, small round pin” beats “blue bag”.</p></div></li>
      <li><span class="tip-index">02</span><div><strong>Name the landmark</strong><p>“Beside the cafeteria terrace stairs” beats “in the cafeteria”.</p></div></li>
      <li><span class="tip-index">03</span><div><strong>Add a photo</strong><p>A picture is the single fastest way for someone to recognise their item.</p></div></li>
      <li><span class="tip-index">04</span><div><strong>Keep it current</strong><p>Once you reunite with your item, mark the listing as reunited.</p></div></li>
    </ul>
    <div class="aside-note"><strong>Your contact details stay private.</strong><p>They are never shown on a public listing. Only a verified claimant can reach you.</p></div>
  </aside>
</div></section>
<?php
render_footer();
