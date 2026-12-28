<?php
/**
 * Item detail page with the ownership claim flow.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$itemId = (int) ($_GET['id'] ?? 0);
$itemType = strtolower(trim((string) ($_GET['type'] ?? '')));
if (in_array($itemType, ['lost', 'found'], true) === false) {
    $itemType = '';
}
$item = $itemId > 0 ? Store::instance()->findItem($itemId, $itemType) : null;
$itemType = $item !== null ? (string) $item['type'] : $itemType;
$itemUrl = 'item.php?type=' . urlencode($itemType) . '&id=' . $itemId;

if ($item === null) {
    http_response_code(404);
    render_header(['title' => 'Item not found', 'active' => 'browse']);
    echo '<section class="page-hero"><div class="container"><span class="section-kicker">404</span><h1>That listing is not here</h1><p>It may have been removed by its owner.</p></div></section>';
    echo '<section class="section-pad"><div class="container"><a class="button button-primary" href="browse.php">Back to the board <span>↗</span></a></div></section>';
    render_footer();
    exit;
}

$user = current_user();
$errors = [];
$old = ['proof' => ''];

if (is_post() && ($_POST['action'] ?? '') === 'claim') {
    if (csrf_verify($_POST['csrf_token'] ?? null) === false) {
        $errors['proof'] = 'Your session expired. Please refresh and try again.';
    } elseif ($user === null) {
        redirect('login.php?next=' . urlencode($itemUrl));
    } elseif ((string) $item['type'] !== 'found') {
        $errors['proof'] = 'Claims are only accepted on found item listings.';
    } elseif (is_admin($user)) {
        $errors['proof'] = 'Admins cannot submit ownership claims.';
    } elseif ((string) $item['status_state'] !== 'open') {
        $errors['proof'] = 'This item has already been reunited.';
    } elseif (Store::instance()->userHasClaim($itemId, (int) $user['id'])) {
        $errors['proof'] = 'You have already submitted a claim for this item.';
    } else {
        $old['proof'] = trim((string) ($_POST['proof'] ?? ''));
        if (mb_strlen($old['proof']) < 15) {
            $errors['proof'] = 'Please describe the item in a little more detail (at least 15 characters).';
        } else {
            $claimId = Store::instance()->createClaim($itemId, (int) $user['id'], $old['proof']);
            if ($claimId === null) {
                $errors['proof'] = 'The claim could not be saved. Please try again.';
            } else {
                flash('success', 'Claim submitted. A campus admin will review it shortly.');
                redirect($itemUrl . '&claimed=1');
            }
        }
    }
}

if (is_post() && ($_POST['action'] ?? '') === 'reunite') {
    if (csrf_verify($_POST['csrf_token'] ?? null) === false) {
        flash('error', 'Your session expired. Please refresh and try again.');
    } elseif ($user === null) {
        redirect('login.php?next=' . urlencode($itemUrl));
    } elseif (is_admin($user)) {
        flash('error', 'Admins cannot manage member listings.');
        redirect($itemUrl);
    } else {
        Store::instance()->updateItemState($itemId, 'reunited', (string) $item['type']);
        flash('success', 'This listing is now marked as reunited. Thank you!');
        redirect($itemUrl);
    }
}

$claims = ((string) $item['type'] === 'found') ? Store::instance()->listClaimsForItem($itemId) : [];
$isOwner = $user !== null && !is_admin($user) && (int) $item['owner_user_id'] === (int) $user['id'];
$hasClaimed = (string) $item['type'] === 'found' && $user !== null && Store::instance()->userHasClaim($itemId, (int) $user['id']);
$myClaim = null;
if ($user !== null) {
    foreach ($claims as $claim) {
        if ((int) $claim['user_id'] === (int) $user['id']) {
            $myClaim = $claim;
            break;
        }
    }
}

render_header(['title' => (string) $item['title'], 'active' => 'browse']);
?>
<section class="detail-section section-pad"><div class="container detail-layout">
  <div class="detail-main">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="browse.php">Board</a> <span>/</span> <a href="browse.php?category=<?= urlencode((string) $item['category']) ?>"><?= e($item['category']) ?></a> <span>/</span> <span aria-current="page"><?= e($item['title']) ?></span></nav>

    <div class="detail-media">
      <?php if ((string) $item['image_path'] !== ''): ?>
        <img src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>">
      <?php else: ?>
        <div class="detail-placeholder"><span aria-hidden="true">⌕</span><p>No photo was added to this listing.</p></div>
      <?php endif; ?>
      <span class="item-status <?= (string) $item['status'] === 'Lost' ? 'status-lost' : 'status-found' ?>"><?= e(strtoupper((string) $item['status'])) ?></span>
      <?php if ((string) $item['status_state'] === 'reunited'): ?><span class="item-status status-reunited">REUNITED</span><?php endif; ?>
    </div>

    <div class="detail-body">
      <span class="section-kicker"><?= e((string) $item['category']) ?></span>
      <h1><?= e($item['title']) ?></h1>
      <div class="detail-meta">
        <span><span aria-hidden="true">⌖</span> <strong><?= e($item['location']) ?></strong></span>
        <span><span aria-hidden="true">◷</span> Last seen <?= e(format_date((string) $item['happened_on'])) ?></span>
        <span><span aria-hidden="true">↗</span> Posted <?= e(relative_time((string) $item['created_at'])) ?></span>
      </div>
    </div>

    <div class="claim-panel">
      <?php if ((string) $item['type'] !== 'found'): ?>
        <div class="claim-done"><span aria-hidden="true">⌕</span><div><h2>This is a lost item listing</h2><p>Ownership claims are accepted on found item listings. If you have found this item, please report it as found.</p></div></div>
      <?php elseif ((string) $item['status_state'] !== 'open'): ?>
        <div class="claim-done"><span aria-hidden="true">✓</span><div><h2>Already reunited</h2><p>This listing has been marked as reunited. Thanks for keeping the board up to date.</p></div></div>
      <?php elseif (is_admin($user)): ?>
        <div class="claim-done"><span aria-hidden="true">◷</span><div><h2>Admin view</h2><p>Ownership claims are reviewed from the admin panel.</p></div></div>
      <?php elseif ($user === null): ?>
        <h2>This looks like your item?</h2>
        <p>Log in or create an account to submit an ownership claim. Your contact details stay private.</p>
        <div class="cta-actions"><a class="button button-primary" href="login.php?next=<?= urlencode($itemUrl) ?>">Log in to claim <span>↗</span></a><a class="button button-outline" href="signup.php">Create account</a></div>
      <?php elseif ($hasClaimed): ?>
        <?php $claimState = (string) ($myClaim['state'] ?? 'pending'); ?>
        <?php if ($claimState === 'approved'): ?>
        <div class="claim-done claim-approved"><span aria-hidden="true">✓</span><div><h2>Claim approved</h2><p>A campus admin approved your claim for this item.</p><?php if ((string) ($myClaim['admin_remark'] ?? '') !== ''): ?><p class="claim-remark">Admin note: <?= e((string) $myClaim['admin_remark']) ?></p><?php endif; ?></div></div>
        <?php elseif ($claimState === 'rejected'): ?>
        <div class="claim-done claim-rejected"><span aria-hidden="true">×</span><div><h2>Claim rejected</h2><p>A campus admin rejected your claim for this item.</p><?php if ((string) ($myClaim['admin_remark'] ?? '') !== ''): ?><p class="claim-remark">Admin note: <?= e((string) $myClaim['admin_remark']) ?></p><?php endif; ?></div></div>
        <?php else: ?>
        <div class="claim-done"><span aria-hidden="true">◷</span><div><h2>Claim received</h2><p>Your claim for this item is already submitted. A campus admin will review it shortly.</p></div></div>
        <?php endif; ?>
      <?php else: ?>
        <h2>Is this yours?</h2>
        <p>Describe the item and where you last saw it. Claims are reviewed before any details are shared.</p>
        <form method="post" action="<?= e($itemUrl) ?>" class="claim-form" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="claim">
          <div class="form-field">
            <label for="proof">How can you prove it is yours? <span class="required">*</span></label>
            <textarea id="proof" name="proof" rows="4" placeholder="Describe the item and the exact spot where you last had it…"><?= e($old['proof']) ?></textarea>
            <?php if (isset($errors['proof'])): ?><p class="form-error"><?= e($errors['proof']) ?></p><?php endif; ?>
          </div>
          <button class="button button-primary" type="submit">Submit claim <span aria-hidden="true">↗</span></button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <aside class="detail-aside">
    <div class="aside-card">
      <span class="section-kicker">REPORTED BY</span>
      <div class="reporter"><span class="contact-emblem"><?= e(mb_strtoupper(mb_substr((string) $item['contact_name'], 0, 1))) ?></span><div><strong><?= e($item['contact_name']) ?></strong><small>Campus member</small></div></div>
      <p class="aside-note-text">Contact details are shared only after a claim is approved.</p>
    </div>

    <?php if ($isOwner): ?>
      <div class="aside-card">
        <span class="section-kicker">MANAGE LISTING</span>
        <p class="aside-note-text">You reported this item. Mark it as reunited once it is back with you.</p>
        <form method="post" action="<?= e($itemUrl) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reunite">
          <button class="button button-outline button-full" type="submit">Mark as reunited <span>✓</span></button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($claims !== []): ?>
      <div class="aside-card">
        <span class="section-kicker">CLAIMS</span>
        <p class="aside-note-text"><?= count($claims) ?> <?= count($claims) === 1 ? 'claim has' : 'claims have' ?> been submitted for this listing.</p>
      </div>
    <?php endif; ?>

    <div class="aside-card">
      <span class="section-kicker">SAFE PRACTICES</span>
      <ul class="mini-list">
        <li>Meet in a public, well-lit place.</li>
        <li>Confirm identifying details before handing over.</li>
        <li>Never share payment details or OTPs.</li>
      </ul>
    </div>
  </aside>
</div></section>
<?php
render_footer();
