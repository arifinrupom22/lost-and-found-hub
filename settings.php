<?php
/**
 * Student settings: edit personal info (name, Student ID, email, password).
 *
 * Clerk's <UserProfile /> component handles the editing; every change is
 * synced back into the local `users` table by assets/js/clerk-auth.js.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$user = require_member();
$clerkReady = clerk_enabled() && !empty($user['clerk_user_id']);

render_header(['title' => 'Settings', 'active' => 'settings']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">YOUR ACCOUNT</span><h1>Settings</h1><p>Update your personal information and keep your Student ID profile up to date.</p></div></section>

<section class="section-pad"><div class="container settings-layout">
  <div class="settings-profile-card">
    <?php if ($clerkReady): ?>
      <div id="clerk-profile" class="clerk-mount">
        <p class="clerk-loading">Loading your profile settings…</p>
      </div>
      <noscript><p class="clerk-error">JavaScript is needed to edit your profile. Enable JavaScript and refresh this page.</p></noscript>
      <p class="settings-sync-note" data-profile-sync-note>Changes are saved to your Clerk account and synced with the Hub.</p>
    <?php elseif (clerk_enabled()): ?>
      <p class="settings-note">This account was created before Clerk login was added. Log out, then sign in with Clerk using your campus email to edit your profile here.</p>
      <div class="settings-actions">
        <a class="button button-primary" href="logout.php">Log out and switch to Clerk</a>
        <a class="button button-quiet" href="my-items.php">Back to My items</a>
      </div>
    <?php else: ?>
      <p class="settings-note">Profile editing uses Clerk. Add your <strong>CLERK_PUBLISHABLE_KEY</strong> and <strong>CLERK_SECRET_KEY</strong> to <code>.env</code> to turn on Clerk student login and editable settings.</p>
      <div class="settings-actions">
        <a class="button button-primary" href="my-items.php">Back to My items</a>
      </div>
    <?php endif; ?>
  </div>

  <aside class="settings-side">
    <div class="settings-side-card">
      <span class="section-kicker">STUDENT PROFILE</span>
      <h2>Your details</h2>
      <ul class="settings-facts">
        <li><span>Full name</span><strong data-profile-field="name"><?= e((string) $user['name']) ?></strong></li>
        <li><span>Student ID (username)</span><strong data-profile-field="student_id"><?= e((string) ($user['student_id'] ?? '')) !== '' ? e((string) $user['student_id']) : 'Not set' ?></strong></li>
        <li><span>Email address</span><strong data-profile-field="email"><?= e((string) $user['email']) ?></strong></li>
      </ul>
    </div>

    <div class="settings-side-card">
      <span class="section-kicker">GOOD TO KNOW</span>
      <h2>What you can change</h2>
      <p class="settings-note">In the profile panel you can update your name, Student ID, email address and password. Your Student ID is used as your username for sign-in.</p>
      <div class="settings-actions">
        <a class="button button-quiet" href="my-items.php">My items</a>
        <a class="button button-quiet" href="browse.php">Browse board</a>
      </div>
    </div>
  </aside>
</div></section>
<?php
render_footer();
