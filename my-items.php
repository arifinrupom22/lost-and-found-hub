<?php
/**
 * The signed-in member's dashboard: their listings and their claims.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$user = require_member();

$allItems = Store::instance()->listItems();
$myItems = array_values(array_filter(
    $allItems,
    static fn (array $item): bool => (int) $item['owner_user_id'] === (int) $user['id']
));

render_header(['title' => 'My items', 'active' => 'my']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">YOUR DASHBOARD</span><h1>My items</h1><p>Everything you have reported, and where each listing stands.</p></div></section>

<section class="section-pad"><div class="container">
  <div class="dashboard-head">
    <div class="reporter"><span class="contact-emblem"><?= e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span><div><strong><?= e($user['name']) ?></strong><small><?= e($user['email']) ?><?= trim((string) ($user['student_id'] ?? '')) !== '' ? ' · Student ID: ' . e((string) $user['student_id']) : '' ?></small></div></div>
    <div class="settings-actions">
      <a class="button button-quiet" href="settings.php">Settings</a>
      <a class="button button-primary" href="report.php">Report a new item <span aria-hidden="true">↗</span></a>
    </div>
  </div>

  <?php if ($myItems === []): ?>
    <div class="empty-state empty-state-lg">
      <p>You have not reported anything yet. Reporting a lost item takes less than a minute.</p>
      <a class="button button-primary" href="report.php">Report your first item <span>↗</span></a>
    </div>
  <?php else: ?>
    <div class="items-grid items-grid-wide">
      <?php foreach ($myItems as $index => $item): ?>
      <article class="item-card" data-category="<?= e($item['category']) ?>"><div class="item-visual visual-<?= ($index % 6) + 1 ?>"><?php if ((string) $item['status'] === 'Lost'): ?><span class="item-status status-lost">LOST</span><?php else: ?><span class="item-status status-found">FOUND</span><?php endif; ?><?php if ((string) $item['status_state'] === 'reunited'): ?><span class="item-status status-reunited">REUNITED</span><?php endif; ?><?php if ((string) $item['image_path'] !== ''): ?><img class="item-photo" src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>" loading="lazy"><?php endif; ?></div><div class="item-body"><div class="item-category"><?= e($item['category']) ?> <span>·</span> <?= e($item['status']) ?></div><h3><?= e($item['title']) ?></h3><div class="item-meta"><span>⌖ <?= e($item['location']) ?></span><span>◷ <?= e(relative_time((string) $item['created_at'])) ?></span></div><a class="item-link" href="item.php?type=<?= e((string) $item['type']) ?>&id=<?= (int) $item['id'] ?>">Manage listing <span>↗</span></a></div></article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php
render_footer();
