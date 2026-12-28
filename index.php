<?php
/**
 * Homepage. Shows live listings from the board plus the static storytelling sections.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';
require_once __DIR__ . '/app/lib/seed.php';

hub_seed();

$store = Store::instance();
$allItems = $store->listItems();
$recentItems = array_slice($allItems, 0, 6);
$user = current_user();

$stats = [
    'lost'     => count(array_filter($allItems, static fn (array $i): bool => $i['status'] === 'Lost')),
    'found'    => count(array_filter($allItems, static fn (array $i): bool => $i['status'] === 'Found')),
    'reunited' => count(array_filter($allItems, static fn (array $i): bool => $i['status_state'] === 'reunited')),
    'members'  => $store->countUsers(),
];

$popupItems = array_values(array_filter($allItems, static function (array $item): bool {
        return (string) $item['status'] === 'Lost'
        && (string) $item['status_state'] === 'open';
}));
$popupCount = count($popupItems);

render_header(['title' => 'Home', 'active' => 'home']);
?>
<?php if ($popupCount > 0): ?>
<div class="lost-popup" id="lost-popup" aria-hidden="true">
  <div class="lost-popup-backdrop" data-popup-close></div>
  <div class="lost-popup-card" role="dialog" aria-modal="true" aria-labelledby="lost-popup-title" tabindex="-1">
    <button class="lost-popup-close" type="button" data-popup-close aria-label="Close popup">×</button>
    <div class="lost-popup-head">
      <span class="section-kicker">JUST REPORTED LOST</span>
      <h2 id="lost-popup-title"><?= $popupCount === 1 ? 'Something just got lost' : $popupCount . ' items just got lost' ?></h2>
      <p>If you recognise any of these, open the listing and help it find its way back.</p>
    </div>
    <div class="lost-popup-stage">
      <?php if ($popupCount > 1): ?>
        <button class="lost-popup-nav lost-popup-prev" type="button" aria-label="Previous item">‹</button>
        <button class="lost-popup-nav lost-popup-next" type="button" aria-label="Next item">›</button>
      <?php endif; ?>
      <div class="lost-popup-track">
        <?php foreach ($popupItems as $i => $popupItem): ?>
        <figure class="lost-popup-slide<?= $i === 0 ? ' is-active' : '' ?>" data-slide="<?= $i ?>">
          <div class="lost-popup-media">
            <?php if (trim((string) $popupItem['image_path']) !== ''): ?>
            <img src="<?= e((string) $popupItem['image_path']) ?>" alt="<?= e((string) $popupItem['title']) ?>" loading="eager">
            <?php else: ?>
            <div class="lost-popup-placeholder" aria-hidden="true"><span>⌕</span><small>No photo yet</small></div>
            <?php endif; ?>
            <span class="item-status status-lost">LOST</span>
          </div>
          <figcaption>
            <strong><?= e((string) $popupItem['title']) ?></strong>
            <span>⌖ <?= e((string) $popupItem['location']) ?> · ◷ <?= e(relative_time((string) $popupItem['created_at'])) ?></span>
            <a class="button button-primary" href="item.php?type=<?= e((string) $popupItem['type']) ?>&id=<?= (int) $popupItem['id'] ?>">View details <span aria-hidden="true">↗</span></a>
          </figcaption>
        </figure>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($popupCount > 1): ?>
    <div class="lost-popup-footer">
      <div class="lost-popup-dots">
        <?php foreach ($popupItems as $i => $popupItem): ?>
          <button type="button" class="lost-popup-dot<?= $i === 0 ? ' is-active' : '' ?>" data-dot="<?= $i ?>" aria-label="Show item <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
      <span class="lost-popup-count"><b>1</b> / <?= $popupCount ?></span>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<section class="hero section-shell">
  <div class="hero-grid container">
    <div class="hero-copy">
      <div class="eyebrow"><span class="eyebrow-dot"></span> NITER campus, connected <span class="eyebrow-line"></span></div>
      <h1>Lost something<br>on campus?<br><span>Let’s bring it back.</span></h1>
      <p class="hero-lede">One campus. One community. A smarter way to reunite lost belongings with their rightful owners.</p>
      <div class="hero-actions">
        <a class="button button-primary" href="report.php?type=lost">Report lost item <span aria-hidden="true">↗</span></a>
        <a class="button button-outline" href="report.php?type=found"><span class="play-icon" aria-hidden="true">＋</span> Report found item</a>
      </div>
      <div class="hero-note"><span class="avatar-stack" aria-hidden="true"><i>✦</i><i>↗</i><i>⌂</i></span><span>A little help goes a long way.<br><strong>Made for the NITER community.</strong></span></div>
    </div>
    <div class="hero-art" aria-label="Illustration of a night campus map with glowing routes and a found backpack" role="img">
      <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
      <div class="art-spark spark-a">✳</div><div class="art-spark spark-b">✦</div>
      <div class="art-node" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="5" r="2.2"/><circle cx="5" cy="12" r="2.2"/><circle cx="19" cy="12" r="2.2"/><circle cx="12" cy="19" r="2.2"/><path d="M12 7.2v9.6M7.2 12h9.6"/></svg></div>
      <div class="art-caption"><span class="caption-pin">◈</span><span><strong>Somewhere on campus</strong><small>A little closer to found</small></span><span class="caption-arrow">›</span></div>
      <div class="map-card">
        <div class="map-top"><span class="map-label">CAMPUS MAP</span><span class="map-live"><i></i> COMMUNITY CONNECTED</span></div>
        <div class="map-viewport">
          <svg class="map-drawing" viewBox="0 0 440 260" role="img" aria-label="Stylized night campus map with glowing routes and location pins">
            <defs>
              <linearGradient id="mapBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0a1d35"/><stop offset="1" stop-color="#0b2b3d"/></linearGradient>
              <linearGradient id="routeGlow" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#3fd8f0"/><stop offset=".55" stop-color="#38f0d0"/><stop offset="1" stop-color="#2b8fe8"/></linearGradient>
              <linearGradient id="pinGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6ff7e8"/><stop offset="1" stop-color="#18b6c9"/></linearGradient>
              <radialGradient id="pinHalo"><stop offset="0" stop-color="#35e6d8" stop-opacity=".55"/><stop offset="1" stop-color="#35e6d8" stop-opacity="0"/></radialGradient>
              <filter id="glow" x="-60%" y="-60%" width="220%" height="220%"><feGaussianBlur stdDeviation="3.2" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            </defs>
            <rect width="440" height="260" fill="url(#mapBg)"/>
            <g fill="#12304c" stroke="#2a5c7c" stroke-width=".7" opacity=".95">
              <path d="M8 26h70l10 26-16 22H8z"/>
              <path d="M96 12h74l-6 30-52 8-20-14z"/>
              <path d="M196 8h62l8 36-44 12-28-18z"/>
              <path d="M276 14h92l14 30-30 16-64-6z"/>
              <path d="M388 20l44 6v48l-38 6-14-32z"/>
              <path d="M8 92h58l12 34-32 18-38-8z"/>
              <path d="M300 90h66l18 26-22 26h-62l-14-26z"/>
              <path d="M396 92l36 10 8 44-34 18-28-26z"/>
              <path d="M46 168l64-8 10 34-40 22-40-14z"/>
              <path d="M186 186h58l12 30-32 24-44-12z"/>
              <path d="M270 168l64-10 14 30-26 26-58-6z"/>
            </g>
            <g fill="none" stroke="#1b4466" stroke-width="9" stroke-linecap="round" opacity=".9">
              <path d="M-10 150 104 110l80 26 70-72 90 34 112-46"/>
              <path d="M84 -10l58 78-6 64 58 54 16 84"/>
              <path d="M240 -10l-4 74 34 60-10 66 24 78"/>
              <path d="M-10 210l120-36 84 18 86-26 86 22 86-28"/>
            </g>
            <g fill="none" stroke="#23577a" stroke-width="1" opacity=".7">
              <path d="M-10 150 104 110l80 26 70-72 90 34 112-46"/>
              <path d="M84 -10l58 78-6 64 58 54 16 84"/>
            </g>
            <g fill="none" stroke="url(#routeGlow)" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round" filter="url(#glow)">
              <path d="M96 148 176 132 222 118 262 86 344 78"/>
              <path d="M222 118l-10 34-42 58"/>
              <path d="M222 118l4-44-8-44"/>
            </g>
            <g filter="url(#glow)">
              <circle cx="96" cy="148" r="9" fill="#4356d8" stroke="#8ea0ff" stroke-width="1.4"/>
              <path d="m91.8 148.2 3 3 5.6-6" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="344" cy="78" r="5" fill="#3fe0d0"/>
              <circle cx="170" cy="210" r="5" fill="#3fe0d0"/>
            </g>
            <g fill="#16405f" stroke="#4d95b8" stroke-width="1.2" stroke-linejoin="round">
              <path d="M56 46h34v26H56z"/><path d="M60 46l-6-8h34l6 8M54 72h38M66 52v14M74 52v14M82 52v14"/>
              <path d="M150 104h30v24h-30z"/><path d="M148 104l8-9h26l-4 9M155 110h5v7h-5zM164 110h5v7h-5zM155 120h14"/>
              <path d="M302 46h42v24h-42z"/><path d="M298 46l10-10h42l-6 10M308 52h6v8h-6zM319 52h6v8h-6zM330 52h6v8h-6zM306 64h34"/>
              <path d="M300 176h46v32h-46z"/><path d="M294 176l12-12h44l-6 12M300 170h46M306 184v18M314 184v18M322 184v18M330 184v18M338 184v18M294 202h58"/>
              <path d="M192 204h30v22h-30z"/><path d="M190 204l7-8h28l-5 8M198 209h5v6h-5zM207 209h5v6h-5zM195 219h24"/>
            </g>
            <g fill="url(#pinGrad)" filter="url(#glow)">
              <g transform="translate(176 58)"><path d="M0-8c-3.6 0-6.4 2.8-6.4 6.3C-6.4 3.2 0 10 0 10s6.4-6.8 6.4-11.7C6.4-5.2 3.6-8 0-8Z"/><circle cy="-2" r="2.1" fill="#062033"/></g>
              <g transform="translate(322 112)"><path d="M0-7c-3.1 0-5.6 2.5-5.6 5.5C-5.6 2.8 0 8.8 0 8.8s5.6-6 5.6-10.3C5.6-4.5 3.1-7 0-7Z"/><circle cy="-1.8" r="1.8" fill="#062033"/></g>
              <g transform="translate(78 102)"><path d="M0-7c-3.1 0-5.6 2.5-5.6 5.5C-5.6 2.8 0 8.8 0 8.8s5.6-6 5.6-10.3C5.6-4.5 3.1-7 0-7Z"/><circle cy="-1.8" r="1.8" fill="#062033"/></g>
              <g transform="translate(386 164)"><path d="M0-7c-3.1 0-5.6 2.5-5.6 5.5C-5.6 2.8 0 8.8 0 8.8s5.6-6 5.6-10.3C5.6-4.5 3.1-7 0-7Z"/><circle cy="-1.8" r="1.8" fill="#062033"/></g>
              <g transform="translate(116 208)"><path d="M0-7c-3.1 0-5.6 2.5-5.6 5.5C-5.6 2.8 0 8.8 0 8.8s5.6-6 5.6-10.3C5.6-4.5 3.1-7 0-7Z"/><circle cy="-1.8" r="1.8" fill="#062033"/></g>
              <g transform="translate(292 60)"><path d="M0-7c-3.1 0-5.6 2.5-5.6 5.5C-5.6 2.8 0 8.8 0 8.8s5.6-6 5.6-10.3C5.6-4.5 3.1-7 0-7Z"/><circle cy="-1.8" r="1.8" fill="#062033"/></g>
            </g>
            <circle cx="222" cy="112" r="44" fill="url(#pinHalo)"/>
            <g filter="url(#glow)">
              <circle cx="222" cy="118" r="22" fill="#0a2a3e" fill-opacity=".7" stroke="#36e4d4" stroke-width="1.6"/>
              <path d="M222 100c-7.2 0-13 5.7-13 12.8 0 9.6 13 23.2 13 23.2s13-13.6 13-23.2c0-7.1-5.8-12.8-13-12.8Z" fill="url(#pinGrad)"/>
              <circle cx="222" cy="113" r="5" fill="#072235"/>
            </g>
            <g font-family="Manrope, DM Sans, sans-serif" font-weight="700" letter-spacing=".7">
              <g transform="translate(33 33)"><rect width="58" height="15" rx="4" fill="#0b2138" fill-opacity=".85"/><text x="29" y="10.6" text-anchor="middle" font-size="6.6" fill="#bfe9f2">LIBRARY</text></g>
              <g transform="translate(290 149)"><rect width="104" height="15" rx="4" fill="#0b2138" fill-opacity=".85"/><text x="52" y="10.6" text-anchor="middle" font-size="6.6" fill="#bfe9f2">NITER CAMPUS</text></g>
              <g transform="translate(238 128)"><rect width="66" height="15" rx="4" fill="#0c3446" fill-opacity=".9" stroke="#2f8fa0" stroke-width=".7"/><text x="33" y="10.6" text-anchor="middle" font-size="6.4" fill="#7ff0e4">YOU’RE HERE</text></g>
            </g>
          </svg>
        </div>
        <div class="map-footer"><span class="map-search">⌕ Find the place. Find your things.</span><span class="map-compass">N <b>↑</b></span></div>
      </div>
      <div class="found-card">
        <div class="found-icon"><svg viewBox="0 0 48 48" fill="none"><rect x="9" y="14" width="30" height="26" rx="9" fill="#3d7bf0"/><path d="M17 15v-3a7 7 0 0 1 14 0v3" stroke="#9cc0ff" stroke-width="3.4" stroke-linecap="round"/><path d="M18 24v11M30 24v11" stroke="#a9c8ff" stroke-width="2" stroke-linecap="round"/><rect x="18" y="28" width="12" height="8" rx="2.5" fill="#2a5bc4"/></svg></div>
        <div class="found-info"><span class="found-tag"><i></i> FOUND NEARBY</span><strong>A familiar backpack</strong><small>Waiting to find its way home</small></div>
        <span class="found-check">✓</span>
      </div>
      <div class="floating-key" aria-hidden="true">⌘<span>✦</span></div>
    </div>
  </div>
  <div class="hero-bottom container"><span>BUILT AROUND OUR CAMPUS</span><div class="hero-bottom-line"></div><span class="hero-bottom-right">A safer way to find what matters <span>↓</span></span></div>
</section>

<section class="stats-section" aria-labelledby="stats-title"><div class="container stats-wrap"><div class="stats-intro"><span class="section-kicker">THE COMMUNITY AT A GLANCE</span><h2 id="stats-title">Small things.<br><em>Big relief.</em></h2><p>Live numbers from the Hub board, counting every report the campus community has published.</p></div><div class="stats-grid">
  <article class="stat-card"><div class="stat-top"><span>01 / LOST</span><span class="stat-icon">↗</span></div><strong><?= $stats['lost'] ?></strong><span class="stat-name">Lost items reported</span><small>Live board count</small></article>
  <article class="stat-card stat-accent"><div class="stat-top"><span>02 / FOUND</span><span class="stat-icon">⌕</span></div><strong><?= $stats['found'] ?></strong><span class="stat-name">Found items reported</span><small>Live board count</small></article>
  <article class="stat-card"><div class="stat-top"><span>03 / REUNITED</span><span class="stat-icon">↗</span></div><strong><?= $stats['reunited'] ?></strong><span class="stat-name">Successfully returned</span><small>Live board count</small></article>
  <article class="stat-card"><div class="stat-top"><span>04 / COMMUNITY</span><span class="stat-icon">✳</span></div><strong><?= $stats['members'] ?></strong><span class="stat-name">Registered members</span><small>Live board count</small></article>
</div></div></section>

<section class="campus-section" aria-labelledby="campus-title">
  <img class="campus-photo" src="assets/img/niter-campus.webp" alt="NITER campus courtyard garden between the academic buildings" loading="lazy">
  <div class="campus-shade"></div>
  <div class="container campus-content"><span class="campus-kicker">YOUR CAMPUS, YOUR COMMUNITY</span><h2 id="campus-title">A little more connected,<br>right here at NITER.</h2><p>Lost &amp; Found Hub is a student project shaped around everyday campus life.</p><a href="https://niter.edu.bd/gallery/" target="_blank" rel="noopener">Explore NITER campus <span aria-hidden="true">?</span></a></div>
  <span class="campus-index">SAVAR · DHAKA <b>01 / CAMPUS</b></span>
</section>

<section class="categories-section section-pad" id="categories"><div class="container"><div class="section-heading"><div><span class="section-kicker">A PLACE FOR EVERYTHING</span><h2>What are you looking for?</h2></div><a class="text-link" href="browse.php">Browse all items <span>↗</span></a></div><div class="category-grid">
  <?php
  $categoryIcons = [
      'Electronics'        => 'icon-blue',
      'ID Cards'           => 'icon-lilac',
      'Bags & Accessories' => 'icon-peach',
      'Books & Notes'      => 'icon-mint',
      'Wallets'            => 'icon-yellow',
      'Keys'               => 'icon-sky',
      'Other Items'        => 'icon-gray',
  ];
  $categorySvgs = [
      'Electronics'        => '<rect x="7" y="4" width="18" height="24" rx="4"/><path d="M12 8h8M14 24h4"/>',
      'ID Cards'           => '<rect x="4" y="7" width="24" height="18" rx="4"/><circle cx="11" cy="15" r="3"/><path d="M8 21c1.8-3 4.7-3 6.5 0M18 14h6m-6 4h6"/>',
      'Bags & Accessories' => '<rect x="5" y="11" width="22" height="17" rx="5"/><path d="M11 12V9a5 5 0 0 1 10 0v3M5 18h22M13 18v3h6v-3"/>',
      'Books & Notes'      => '<path d="M5 7h9a4 4 0 0 1 4 4v15a4 4 0 0 0-4-4H5V7Zm22 0h-9v19a4 4 0 0 1 4-4h5V7Z"/><path d="M8 11h5m-5 4h5m6-4h5m-5 4h5"/>',
      'Wallets'            => '<rect x="4" y="8" width="24" height="18" rx="5"/><path d="M5 12h18a4 4 0 0 1 4 4v1H19a3 3 0 0 1 0-6h8M21 16h.1"/>',
      'Keys'               => '<circle cx="11" cy="12" r="6"/><circle cx="11" cy="12" r="2"/><path d="m15 16 11 11m-4-4 3-3m-7-1 3-3"/>',
      'Other Items'        => '<circle cx="7" cy="16" r="2"/><circle cx="16" cy="16" r="2"/><circle cx="25" cy="16" r="2"/>',
  ];
  foreach (categories() as $name => $hint):
      $iconClass = $categoryIcons[$name] ?? 'icon-gray';
      $svg = $categorySvgs[$name] ?? '<circle cx="16" cy="16" r="8"/>';
      $count = count(array_filter($allItems, static fn (array $i): bool => $i['category'] === $name));
  ?>
  <a class="category-card" href="browse.php?category=<?= urlencode($name) ?>"><span class="category-icon <?= $iconClass ?>"><svg viewBox="0 0 32 32"><?= $svg ?></svg></span><span><?= e($name) ?></span><small><?= e($hint) ?> · <?= $count ?> listed</small><i>↗</i></a>
  <?php endforeach; ?>
</div></div></section>

<section class="recent-section section-pad" id="recent"><div class="container"><div class="section-heading recent-heading"><div><span class="section-kicker">A FIRST LOOK</span><h2>Recently reported</h2><p class="section-description">The latest listings from the campus board. Every item here was reported by a member.</p></div><div class="item-controls"><span class="demo-label"><i></i> <?= count($allItems) ?> LISTINGS</span><a class="text-link" href="browse.php">See all <span>↗</span></a></div></div><div class="items-grid">
  <?php if ($recentItems === []): ?>
    <p class="empty-state">No listings yet. Be the first to report a lost or found item.</p>
  <?php endif; ?>
  <?php foreach ($recentItems as $index => $item): ?>
  <article class="item-card" data-category="<?= e($item['category']) ?>"><div class="item-visual visual-<?= ($index % 6) + 1 ?>"><?php if ((string) $item['status'] === 'Lost'): ?><span class="item-status status-lost">LOST</span><?php else: ?><span class="item-status status-found">FOUND</span><?php endif; ?><span class="visual-label"><?= e(strtoupper(substr((string) $item['category'], 0, 14))) ?></span><?php if ((string) $item['image_path'] !== ''): ?><img class="item-photo" src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['title']) ?>" loading="lazy"><?php endif; ?></div><div class="item-body"><div class="item-category"><?= e($item['category']) ?> <span>·</span> <?= e($item['status']) ?></div><h3><?= e($item['title']) ?></h3><div class="item-meta"><span>⌖ <?= e($item['location']) ?></span><span>◷ <?= e(relative_time((string) $item['created_at'])) ?></span></div><a class="item-link" href="item.php?type=<?= e((string) $item['type']) ?>&id=<?= (int) $item['id'] ?>">View details <span>↗</span></a></div></article>
  <?php endforeach; ?>
</div><div class="items-bottom"><span>Showing the <?= count($recentItems) ?> most recent of <?= count($allItems) ?> listings</span><a href="browse.php">Explore the full board <span>↗</span></a></div></div></section>

<section class="process-section section-pad" id="how-it-works"><div class="container"><div class="process-heading"><span class="section-kicker">SIMPLE BY DESIGN</span><h2>From “lost” to <em>“got it back.”</em></h2><p>A clear, thoughtful process keeps the community involved and personal details protected.</p></div><div class="steps-grid"><article class="step-card"><div class="step-number">01 <span>REPORT</span></div><div class="step-icon step-one">↗</div><h3>Report</h3><p>Tell the community about something you lost or found.</p></article><article class="step-card"><div class="step-number">02 <span>DISCOVER</span></div><div class="step-icon step-two">⌕</div><h3>Discover</h3><p>Browse recent listings and spot a possible match.</p></article><article class="step-card"><div class="step-number">03 <span>VERIFY</span></div><div class="step-icon step-three">✓</div><h3>Verify</h3><p>Submit an ownership claim for a careful review.</p></article><article class="step-card"><div class="step-number">04 <span>REUNITE</span></div><div class="step-icon step-four">♡</div><h3>Reunite</h3><p>Once verified, recover your belongings with confidence.</p></article></div><div class="steps-connector" aria-hidden="true"><span></span><span></span><span></span></div></div></section>

<section class="privacy-section section-pad" id="privacy"><div class="container privacy-layout"><div class="privacy-copy"><span class="section-kicker">CARE COMES FIRST</span><h2>Finding your things<br>should feel <em>safe.</em></h2><p>Lost property can be personal. The Hub is designed to make reconnecting easier while respecting the people and belongings behind every report.</p><a href="how-it-works.php" class="privacy-link">Our approach to recovery <span>↗</span></a></div><div class="privacy-list"><article><span class="privacy-icon">⌑</span><div><h3>Private ownership verification</h3><p>Keep identifying details for a secure claim review.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">◈</span><div><h3>Protected personal information</h3><p>Personal contact details stay out of public listings.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">◎</span><div><h3>Admin-reviewed claims</h3><p>Ownership claims are intended for campus review.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">↗</span><div><h3>Secure item recovery</h3><p>A thoughtful process helps items reach the right hands.</p></div><span class="privacy-check">✓</span></article></div></div></section>

<section class="cta-section"><div class="container cta-inner"><div class="cta-orbit" aria-hidden="true">✳</div><div><span class="section-kicker">BETTER, TOGETHER</span><h2>Be part of a more<br>connected campus.</h2><p>Help someone find what they lost, or find something that belongs to you.</p><div class="cta-actions"><a class="button button-light" href="report.php?type=lost">Report lost item <span>↗</span></a><a class="button button-ghost" href="report.php?type=found">Report found item <span>↗</span></a></div></div><div class="cta-side-note"><span>01 — COMMUNITY</span><p>One thoughtful report can make someone’s whole day.</p><span class="cta-side-mark">L/F <b>HUB</b></span></div></div></section>
<?php
render_footer();
