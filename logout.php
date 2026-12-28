<?php
/**
 * Log out and return to the homepage.
 *
 * Clears the local PHP session. When Clerk is enabled, the browser also signs
 * out of Clerk (either from the nav link handler or this small redirect page).
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/helpers.php';

$localOnly = isset($_GET['local']) && (string) $_GET['local'] !== '0';

logout_user();
flash('info', 'You have been logged out.');

if (!clerk_enabled() || $localOnly || clerk_script_url() === '') {
    redirect('index.php');
}

$scriptUrl = clerk_script_url();
$publishableKey = CLERK_PUBLISHABLE_KEY;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Signing out — <?= e(APP_NAME) ?></title>
  <noscript><meta http-equiv="refresh" content="0;url=index.php"></noscript>
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #081426; color: #eef5ff; font-family: system-ui, sans-serif; }
    a { color: #5ff1e6; }
  </style>
</head>
<body>
  <p>Signing you out… <a href="index.php">Continue</a></p>
  <script defer crossorigin="anonymous" src="<?= e(clerk_frontend_api()) ?>/npm/@clerk/ui@1/dist/ui.browser.js"></script>
  <script defer crossorigin="anonymous" data-clerk-publishable-key="<?= e($publishableKey) ?>" src="<?= e($scriptUrl) ?>"></script>
  <script>
    (async function () {
      var deadline = Date.now() + 5000;
      while ((!window.Clerk || !window.__internal_ClerkUICtor) && Date.now() < deadline) {
        await new Promise(function (resolve) { setTimeout(resolve, 50); });
      }
      try {
        if (window.Clerk) {
          await window.Clerk.load({ ui: { ClerkUI: window.__internal_ClerkUICtor } });
          await window.Clerk.signOut();
        }
      } catch (error) {
        // Continue to the homepage even if Clerk is unreachable.
      }
      window.location.replace('index.php');
    })();
  </script>
</body>
</html>
