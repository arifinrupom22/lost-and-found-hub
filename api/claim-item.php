<?php
/**
 * Ownership claim endpoint.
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
    json_response(['ok' => false, 'message' => 'Please log in to submit an ownership claim.', 'auth' => true], 401);
}

$itemId = (int) ($_POST['item_id'] ?? 0);
$proof = trim((string) ($_POST['proof'] ?? ''));

if ($itemId <= 0) {
    json_response(['ok' => false, 'message' => 'That item could not be found.'], 404);
}

if (mb_strlen($proof) < 15) {
    json_response([
        'ok'      => false,
        'errors'  => ['proof' => 'Please describe the item in a little more detail (at least 15 characters).'],
        'message' => 'Please describe the item in a little more detail.',
    ], 422);
}

$item = Store::instance()->findItem($itemId, 'found');
if ($item === null) {
    json_response(['ok' => false, 'message' => 'That found item could not be found.'], 404);
}
if (is_admin($user)) {
    json_response(['ok' => false, 'message' => 'Admins cannot submit ownership claims.'], 403);
}

if ((string) $item['status_state'] !== 'open') {
    json_response(['ok' => false, 'message' => 'This item has already been reunited.'], 409);
}

if (Store::instance()->userHasClaim($itemId, (int) $user['id'])) {
    json_response(['ok' => false, 'message' => 'You have already submitted a claim for this item.'], 409);
}

$claimId = Store::instance()->createClaim($itemId, (int) $user['id'], $proof);
if ($claimId === null) {
    json_response(['ok' => false, 'message' => 'The claim could not be saved. Please try again.'], 500);
}

if (wants_json() === false) {
    flash('success', 'Claim submitted. A campus admin will review it shortly.');
    redirect('item.php?id=' . $itemId);
}

json_response(['ok' => true, 'claim_id' => $claimId, 'message' => 'Claim submitted. A campus admin will review it shortly.']);
