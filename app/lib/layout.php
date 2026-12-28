<?php
/**
 * Page shell. Pages set $pageTitle / $pageActive and call render_header()/render_footer().
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

// Declare UTF-8 explicitly so the symbols in the UI render correctly on every server.
if (headers_sent() === false) {
    header('Content-Type: text/html; charset=utf-8');
}

/**
 * @param array<string,mixed> $options
 */
function render_header(array $options = []): void
{
    $title = $options['title'] ?? APP_NAME;
    $active = $options['active'] ?? '';
    $user = current_user();
    $flashes = take_flashes();
    $clerkContext = isset($options['clerk_context']) && is_string($options['clerk_context']) && $options['clerk_context'] !== ''
        ? $options['clerk_context']
        : 'guest';
    if (!isset($options['clerk_context']) && $user !== null) {
        $clerkContext = is_admin($user) ? 'admin' : (!empty($user['clerk_user_id']) ? 'student' : 'local-student');
    }
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#101d34">
  <meta name="description" content="A smarter campus community for reporting lost belongings, finding found items, and reuniting them securely.">
  <title><?= e($title) ?> — <?= APP_ORG ?> Campus</title>
  <link rel="icon" type="image/png" href="assets/img/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/readability.css">
  <link rel="stylesheet" href="assets/css/pages.css">
  <link rel="stylesheet" href="assets/css/admin.css">
  <link rel="stylesheet" href="assets/css/motion.css">
  <link rel="stylesheet" href="assets/css/theme.css?v=2">
  <link rel="stylesheet" href="assets/css/clerk.css?v=5">
  <?php if (clerk_enabled()): ?>
  <meta name="clerk-publishable-key" content="<?= e(CLERK_PUBLISHABLE_KEY) ?>">
  <meta name="clerk-frontend-api" content="<?= e(clerk_frontend_api()) ?>">
  <meta name="clerk-context" content="<?= e($clerkContext) ?>">
  <?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header" id="top">
    <nav class="nav container" aria-label="Main navigation">
      <a class="brand" href="index.php" aria-label="Lost and Found Hub home">
        <span class="brand-mark" aria-hidden="true"><img src="assets/img/logo.png" alt=""></span>
        <span class="brand-copy">Lost &amp; Found <span>Hub</span></span>
      </a>
      <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="nav-links"><span></span><span></span></button>
      <div class="nav-links" id="nav-links">
        <a href="index.php"<?= $active === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="browse.php"<?= $active === 'browse' ? ' aria-current="page"' : '' ?>>Browse items</a>
        <a href="report.php"<?= $active === 'report' ? ' aria-current="page"' : '' ?>>Report an item</a>
        <a href="how-it-works.php"<?= $active === 'how' ? ' aria-current="page"' : '' ?>>How it works</a>
        <?php if ($user !== null && strcasecmp((string) ($user['role'] ?? 'User'), 'Admin') === 0): ?>
        <a href="admin.php"<?= $active === 'admin' ? ' aria-current="page"' : '' ?>>Admin</a>
        <?php endif; ?>
        <div class="nav-actions">
          <?php if ($user !== null): ?>
            <?php if (strcasecmp((string) ($user['role'] ?? 'User'), 'Admin') === 0): ?>
            <a class="button button-quiet" href="admin.php">Admin panel</a>
            <?php else: ?>
            <a class="button button-quiet" href="my-items.php">My items</a>
            <a class="button button-quiet" href="settings.php">Settings</a>
            <?php endif; ?>
            <a class="button button-small button-primary" href="logout.php"<?= (clerk_enabled() && !is_admin($user)) ? ' data-clerk-logout' : '' ?>>Log out</a>
          <?php else: ?>
            <a class="button button-quiet" href="login.php">Log in</a>
            <a class="button button-small button-primary" href="signup.php">Get started <span aria-hidden="true">↗</span></a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
  </header>
  <main id="main">
    <?php foreach ($flashes as $flash): ?>
      <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
  </main>
  <footer class="site-footer"><div class="container"><div class="footer-main"><div class="footer-brand-col"><a class="brand footer-brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none"><rect width="40" height="40" rx="13" fill="currentColor"/><path d="M11 12.5h11.5a6 6 0 0 1 0 12H17v5h-6V12.5Zm6 5v2h5a1 1 0 1 0 0-2h-5Z" fill="white"/><path d="M26.8 25.4a6.2 6.2 0 1 0 0-12.4 6.2 6.2 0 0 0 0 12.4Zm0-3.2a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z" fill="#83E1E8"/></svg></span><span class="brand-copy">Lost &amp; Found <span>Hub</span></span></a><p>A campus community for bringing misplaced belongings and their rightful owners back together.</p></div><div class="footer-links"><span class="footer-label">EXPLORE</span><a href="index.php">Home</a><a href="browse.php">Browse items</a><a href="report.php">Report an item</a><a href="how-it-works.php">How it works</a></div><div class="footer-links"><span class="footer-label">CAMPUS</span><span>NITER — Department of CSE</span><span>Contact information coming soon</span><span>Built for a more connected campus.</span></div><div class="footer-contact"><span class="footer-label">A COMMUNITY PROJECT</span><span class="contact-emblem">N<span>/</span></span><span>Designed with campus life in mind.</span></div></div><div class="footer-bottom"><span>© <?= date('Y') ?> Lost &amp; Found Hub.</span><span>Made for NITER <i>✳</i></span><a href="#top">Back to top ↑</a></div></div></footer>
  <div class="toast" id="toast" role="status" aria-live="polite" aria-atomic="true"><span class="toast-icon">i</span><span class="toast-message"></span><button class="toast-close" type="button" aria-label="Dismiss notification">×</button></div>
  <?php if (clerk_enabled() && clerk_script_url() !== ''): ?>
  <script defer crossorigin="anonymous" src="<?= e(clerk_frontend_api()) ?>/npm/@clerk/ui@1/dist/ui.browser.js"></script>
  <script defer crossorigin="anonymous" data-clerk-publishable-key="<?= e(CLERK_PUBLISHABLE_KEY) ?>" src="<?= e(clerk_script_url()) ?>"></script>
  <script src="assets/js/clerk-auth.js?v=11" defer></script>
  <?php endif; ?>
  <script src="assets/js/script.js" defer></script>
  <script src="assets/js/motion.js" defer></script>
</body>
</html>
    <?php
}
