<?php
/**
 * Admin panel: review ownership claims and approve or reject them.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$user = current_user();
if ($user === null) {
    redirect('login.php?next=' . urlencode('admin.php'));
}

if (strcasecmp((string) ($user['role'] ?? 'User'), 'Admin') !== 0) {
    http_response_code(403);
    render_header(['title' => 'Admins only', 'active' => '']);
    ?>
    <section class="page-hero"><div class="container"><span class="section-kicker">403 — RESTRICTED</span><h1>This page is for admins only</h1><p>Your account does not have permission to review claims.</p></div></section>
    <section class="section-pad"><div class="container"><a class="button button-primary" href="browse.php">Back to the board <span aria-hidden="true">↗</span></a></div></section>
    <?php
    render_footer();
    exit;
}

$store = Store::instance();
$filterMap = ['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected'];
$rawFilter = strtolower(trim((string) ($_GET['status'] ?? '')));
$statusFilter = $filterMap[$rawFilter] ?? '';

$filterUrl = static function () use ($statusFilter): string {
    return 'admin.php' . ($statusFilter !== '' ? '?status=' . $statusFilter : '');
};

if (is_post()) {
    if (csrf_verify($_POST['csrf_token'] ?? null) === false) {
        flash('error', 'Your session expired. Please refresh and try again.');
        redirect($filterUrl());
    }

    $claimId = (int) ($_POST['claim_id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $claim = $claimId > 0 ? $store->findClaim($claimId) : null;

    if ($claim === null) {
        flash('error', 'That claim could not be found.');
    } elseif (in_array($decision, ['Approved', 'Rejected'], true) === false) {
        flash('error', 'Please choose approve or reject.');
    } elseif ($claim['state'] !== 'pending') {
        flash('error', 'This claim has already been reviewed.');
    } elseif ($store->updateClaimStatus($claimId, $decision, (int) $user['id']) === false) {
        flash('error', 'The claim could not be updated. Please try again.');
    } else {
        flash('success', 'Claim ' . strtolower($decision) . ' for “' . $claim['item_title'] . '”.');
    }

    redirect($filterUrl());
}

$allClaims = $store->listAllClaims();
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($allClaims as $claim) {
    $key = (string) $claim['state'];
    if (isset($counts[$key])) {
        $counts[$key]++;
    }
}

$claims = array_values(array_filter(
    $allClaims,
    static fn (array $claim): bool => $statusFilter === '' || (string) $claim['state'] === $statusFilter
));

$tabs = [
    ''         => ['label' => 'All claims', 'count' => count($allClaims)],
    'pending'  => ['label' => 'Pending', 'count' => $counts['pending']],
    'approved' => ['label' => 'Approved', 'count' => $counts['approved']],
    'rejected' => ['label' => 'Rejected', 'count' => $counts['rejected']],
];

$stateLabels = ['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'];

render_header(['title' => 'Admin panel', 'active' => 'admin']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">ADMIN PANEL</span><h1>Review ownership claims</h1><p>Approve or reject a claim. The claimant sees the new status on the item page.</p></div></section>

<section class="section-pad admin-section"><div class="container">
  <div class="admin-tabs" role="tablist" aria-label="Filter claims by status">
    <?php foreach ($tabs as $key => $tab): ?>
      <a class="admin-tab<?= $statusFilter === $key ? ' is-active' : '' ?>" href="admin.php<?= $key !== '' ? '?status=' . $key : '' ?>"><?= e($tab['label']) ?> <b><?= (int) $tab['count'] ?></b></a>
    <?php endforeach; ?>
  </div>

  <?php if ($claims === []): ?>
    <div class="empty-state empty-state-lg">
      <p><?= $statusFilter === '' ? 'No claims have been submitted yet.' : 'No ' . e($statusFilter) . ' claims right now.' ?></p>
    </div>
  <?php endif; ?>

  <div class="claims-list">
    <?php foreach ($claims as $claim): ?>
      <?php $state = (string) $claim['state']; ?>
      <article class="claim-card claim-card-<?= e($state) ?>">
        <div class="claim-head">
          <div class="claim-item">
            <span class="claim-thumb">
              <?php if ((string) $claim['item_image'] !== ''): ?>
                <img src="<?= e((string) $claim['item_image']) ?>" alt="" loading="lazy">
              <?php else: ?>
                <span aria-hidden="true">⌕</span>
              <?php endif; ?>
            </span>
            <div>
              <span class="claim-kicker">CLAIM #<?= (int) $claim['id'] ?> · <?= e(strtoupper((string) $claim['item_type'])) ?> ITEM</span>
              <h2><a href="item.php?type=found&id=<?= (int) $claim['item_id'] ?>"><?= e((string) $claim['item_title']) ?> <span aria-hidden="true">↗</span></a></h2>
              <span class="claim-date">Submitted <?= e(relative_time((string) $claim['created_at'])) ?></span>
            </div>
          </div>
          <span class="claim-badge claim-badge-<?= e($state) ?>"><?= e($stateLabels[$state] ?? ucfirst($state)) ?></span>
        </div>

        <div class="claim-body">
          <div class="claim-field">
            <span class="claim-label">CLAIMANT</span>
            <strong><?= e((string) $claim['claimant_name']) ?></strong>
            <a href="mailto:<?= e((string) $claim['claimant_email']) ?>"><?= e((string) $claim['claimant_email']) ?></a>
          </div>
          <div class="claim-field claim-proof">
            <span class="claim-label">PROOF / IDENTIFYING DETAILS</span>
            <p><?= nl2br(e((string) $claim['proof_details'])) ?></p>
          </div>
        </div>

        <?php if ($state === 'pending'): ?>
          <form class="claim-decision" method="post" action="admin.php<?= $statusFilter !== '' ? '?status=' . $statusFilter : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="claim_id" value="<?= (int) $claim['id'] ?>">
            <div class="claim-decision-actions">
              <button class="button button-primary" type="submit" name="decision" value="Approved">Approve claim <span aria-hidden="true">✓</span></button>
              <button class="button button-outline" type="submit" name="decision" value="Rejected">Reject claim <span aria-hidden="true">×</span></button>
            </div>
          </form>
        <?php else: ?>
          <div class="claim-result">
            <span><?= e($stateLabels[$state] ?? ucfirst($state)) ?><?= (string) $claim['reviewer_name'] !== '' ? ' by ' . e((string) $claim['reviewer_name']) : '' ?></span>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php
render_footer();
