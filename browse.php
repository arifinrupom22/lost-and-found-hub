<?php
/**
 * Browse the board: filter by category, status and keyword.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';
require_once __DIR__ . '/app/lib/seed.php';

hub_seed();

$category = trim((string) ($_GET['category'] ?? ''));
$status   = trim((string) ($_GET['status'] ?? ''));
$search   = trim((string) ($_GET['search'] ?? ''));

$categoryList = categories();
if ($category !== '' && isset($categoryList[$category]) === false) {
    $category = '';
}
if ($status !== '' && in_array($status, item_statuses(), true) === false) {
    $status = '';
}

$items = Store::instance()->listItems([
    'category' => $category,
    'status'   => $status,
    'search'   => $search,
]);

$totalListings = Store::instance()->countItems();

render_header(['title' => 'Browse items', 'active' => 'browse']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">THE CAMPUS BOARD</span><h1>Browse every reported item</h1><p>Filter by category, status or a keyword to find a possible match.</p></div></section>

<section class="browse-section section-pad"><div class="container">
  <form class="filter-bar" method="get" action="browse.php" role="search">
    <div class="filter-search">
      <label for="search">Search the board</label>
      <input type="search" id="search" name="search" value="<?= e($search) ?>" placeholder="Try “earbuds”, “ID card”, “wallet”…">
    </div>
    <div class="filter-group">
      <label for="category">Category</label>
      <select id="category" name="category">
        <option value="">All categories</option>
        <?php foreach ($categoryList as $name => $hint): ?>
          <option value="<?= e($name) ?>"<?= $category === $name ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">Lost &amp; found</option>
        <?php foreach (item_statuses() as $option): ?>
          <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button class="button button-primary" type="submit">Apply filters <span aria-hidden="true">↗</span></button>
      <?php if ($category !== '' || $status !== '' || $search !== ''): ?>
        <a class="filter-reset" href="browse.php"><span aria-hidden="true">×</span> Clear all</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="browse-summary">
    <p><strong><?= count($items) ?></strong> <?= count($items) === 1 ? 'listing' : 'listings' ?> shown<?= $totalListings !== count($items) ? ' of ' . $totalListings . ' total' : '' ?>.</p>
    <div class="browse-chips">
      <?php if ($category !== ''): ?><span class="chip"><?= e($category) ?> <a href="browse.php?<?= e(http_build_query(array_filter(['status' => $status, 'search' => $search]))) ?>" aria-label="Remove <?= e($category) ?> filter">×</a></span><?php endif; ?>
      <?php if ($status !== ''): ?><span class="chip"><?= e($status) ?> <a href="browse.php?<?= e(http_build_query(array_filter(['category' => $category, 'search' => $search]))) ?>" aria-label="Remove <?= e($status) ?> filter">×</a></span><?php endif; ?>
      <?php if ($search !== ''): ?><span class="chip">“<?= e($search) ?>” <a href="browse.php?<?= e(http_build_query(array_filter(['category' => $category, 'status' => $status]))) ?>" aria-label="Remove search term">×</a></span><?php endif; ?>
    </div>
  </div>

  <div class="items-grid items-grid-wide">
    <?php if ($items === []): ?>
      <p class="empty-state">No items match those filters yet. Try clearing them, or <a href="report.php">report an item</a> of your own.</p>
    <?php endif; ?>
    <?php foreach ($items as $index => $item): ?>
    <article class="item-card" data-category="<?= e($item['category']) ?>"><div class="item-visual visual-<?= ($index % 6) + 1 ?>"><?php if ((string) $item['status'] === 'Lost'): ?><span class="item-status status-lost">LOST</span><?php else: ?><span class="item-status status-found">FOUND</span><?php endif; ?><?php if ((string) $item['status_state'] === 'reunited'): ?><span class="item-status status-reunited">REUNITED</span><?php endif; ?><span class="visual-label"><?= e(strtoupper(substr((string) $item['category'], 0, 14))) ?></span><?php if ((string) $item['image_path'] !== ''): ?><img class="item-photo" src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>" loading="lazy"><?php endif; ?></div><div class="item-body"><div class="item-category"><?= e($item['category']) ?> <span>·</span> <?= e($item['status']) ?></div><h3><?= e($item['title']) ?></h3><div class="item-meta"><span>⌖ <?= e($item['location']) ?></span><span>◷ <?= e(relative_time((string) $item['created_at'])) ?></span></div><a class="item-link" href="item.php?type=<?= e((string) $item['type']) ?>&id=<?= (int) $item['id'] ?>">View details <span>↗</span></a></div></article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php
render_footer();
