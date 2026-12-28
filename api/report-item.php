<?php
/**
 * Item reporting endpoint. Accepts JSON or form posts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/lib/helpers.php';

if (is_post() === false) {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (csrf_verify($_POST['csrf_token'] ?? null) === false) {
    json_response(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
}

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'message' => 'Please log in before reporting an item.', 'auth' => true], 401);
}
if (is_admin($user)) {
    json_response(['ok' => false, 'message' => 'Admins cannot report items.'], 403);
}

$input = [];
foreach (['title', 'status', 'category', 'location', 'happened_on'] as $field) {
    $input[$field] = $_POST[$field] ?? '';
}

[$clean, $errors] = validate($input, [
    'title'       => 'required|min:4|max:120',
    'status'      => 'required|max:12',
    'category'    => 'required|max:40',
    'location'    => 'required|min:3|max:120',
    'happened_on' => 'max:40',
]);

$categoryList = categories();
if (isset($clean['category']) && $clean['category'] !== '' && isset($categoryList[$clean['category']]) === false) {
    $errors['category'] = 'Please pick a category from the list.';
}

if (isset($clean['status']) && $clean['status'] !== '' && in_array($clean['status'], item_statuses(), true) === false) {
    $errors['status'] = 'Please choose either Lost or Found.';
}

// Image upload (optional) -------------------------------------------------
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
            $extension = ALLOWED_IMAGE_TYPES[$mime];
            $filename = 'item-' . bin2hex(random_bytes(8)) . '.' . $extension;
            $destination = UPLOAD_PATH . '/' . $filename;
            if (@move_uploaded_file($photo['tmp_name'], $destination)) {
                $imagePath = 'assets/uploads/' . $filename;
            } else {
                $errors['photo'] = 'The photo could not be saved on the server.';
            }
        }
    }
}

if ($errors !== []) {
    json_response(['ok' => false, 'errors' => $errors, 'message' => 'Please fix the highlighted fields.'], 422);
}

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
    json_response(['ok' => false, 'message' => 'The report could not be saved. Please try again.'], 500);
}

$kind = $clean['status'] === 'Found' ? 'found' : 'lost';
$item = Store::instance()->findItem($itemId, $kind);

if (wants_json() === false) {
    flash('success', 'Thanks! Your report was published to the campus board.');
    redirect('item.php?type=' . $kind . '&id=' . $itemId);
}

json_response(['ok' => true, 'item' => $item, 'message' => 'Your report was published to the campus board.']);
