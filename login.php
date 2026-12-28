<?php
/**
 * Login and registration.
 *
 * Students authenticate with Clerk (username = Student ID).
 * Campus admins still log in locally with their `admins` table password.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

$mode = ($_GET['mode'] ?? 'login') === 'signup' ? 'signup' : 'login';
$clerkEnabled = clerk_enabled();
$adminMode = (($_GET['admin'] ?? '') === '1') || (is_post() && ($_POST['admin'] ?? '') === '1');

$signedIn = current_user();
if ($signedIn !== null) {
    redirect(is_admin($signedIn) ? 'admin.php' : 'my-items.php');
}

$next = safe_next((string) ($_GET['next'] ?? ''));
$errors = [];
$old = ['name' => '', 'email' => '', 'student_id' => ''];

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $next = safe_next((string) ($_POST['next'] ?? ''));
    $adminMode = $adminMode || (($_POST['admin'] ?? '') === '1');

    if ($clerkEnabled && !$adminMode) {
        // Student accounts are handled by Clerk, not by local password forms.
        $mode = $action === 'register' ? 'signup' : 'login';
    } elseif ($action === 'register' && !$clerkEnabled) {
        $mode = 'signup';
        $old['name'] = trim((string) ($_POST['name'] ?? ''));
        $old['email'] = trim((string) ($_POST['email'] ?? ''));
        $old['student_id'] = trim((string) ($_POST['student_id'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        [$clean, $errors] = validate($old, [
            'name'       => 'required|min:3|max:80',
            'email'      => 'required|email|max:160',
            'student_id' => 'max:40',
        ]);

        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Please use at least 8 characters for your password.';
        }
        if (isset($clean['email']) && Store::instance()->findUserByEmail($clean['email']) !== null) {
            $errors['email'] = 'An account already exists for that email address.';
        }

        if ($errors === []) {
            $userId = Store::instance()->createUser($clean['name'], $clean['email'], $password, $clean['student_id']);
            if ($userId === null) {
                $errors['general'] = 'The account could not be created. Please try again.';
            } else {
                login_user($userId);
                flash('success', 'Welcome to the Hub, ' . $clean['name'] . '! Your account is ready.');
                redirect($next === 'browse.php' ? 'browse.php' : $next);
            }
        }
    } elseif ($action === 'login') {
        $mode = 'login';
        $old['email'] = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $user = $old['email'] === '' ? null : Store::instance()->findUserByEmail($old['email']);
        $admin = ($user === null && $old['email'] !== '') ? Store::instance()->findAdminByEmail($old['email']) : null;

        if ($admin !== null && password_verify($password, (string) $admin['password_hash'])) {
            login_admin((int) $admin['id']);
            flash('success', 'Welcome back, ' . $admin['name'] . '!');
            redirect($next === 'browse.php' ? 'admin.php' : $next);
        } elseif ($clerkEnabled) {
            $errors['general'] = $adminMode
                ? 'That admin email and password combination was not recognised.'
                : 'Student login now uses Clerk. Use the student login page, or log in here with an admin account.';
        } elseif ($user === null || password_verify($password, (string) $user['password_hash']) === false) {
            $errors['general'] = 'That email and password combination was not recognised.';
        } else {
            login_user((int) $user['id']);
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($next === 'browse.php' ? 'browse.php' : $next);
        }
    }
}

$pageTitle = $adminMode ? 'Admin login' : ($mode === 'signup' ? 'Create an account' : 'Log in');
render_header([
    'title'         => $pageTitle,
    'active'        => '',
    'clerk_context' => $adminMode ? 'admin' : 'guest',
]);
?>
<section class="auth-section"><div class="auth-wrap container">
  <div class="auth-intro">
    <span class="section-kicker"><?= $adminMode ? 'CAMPUS ADMIN' : 'JOIN THE HUB' ?></span>
    <?php if ($adminMode): ?>
    <h1>Admin login.</h1>
    <p>Log in with your campus admin account to review ownership claims.</p>
    <?php elseif ($clerkEnabled): ?>
    <h1><?= $mode === 'signup' ? 'Create your student account.' : 'Welcome back.' ?></h1>
    <p><?= $mode === 'signup' ? 'Use your Student ID as your username. You can change your personal info from Settings after login.' : 'Use your Student ID as your username. You can change your personal info from Settings after login.' ?></p>
    <?php else: ?>
    <h1><?= $mode === 'signup' ? 'Create your account.' : 'Welcome back.' ?></h1>
    <p><?= $mode === 'signup' ? 'One account lets you report items, claim belongings and keep track of what you have found.' : 'Log in to report items, submit claims and manage your listings.' ?></p>
    <?php endif; ?>
    <ul class="auth-benefits">
      <li><span aria-hidden="true">✓</span> Report lost and found items in seconds</li>
      <li><span aria-hidden="true">✓</span> Submit ownership claims for a safe handover</li>
      <li><span aria-hidden="true">✓</span> Keep your contact details private</li>
    </ul>
  </div>

  <div class="auth-card<?= ($clerkEnabled && !$adminMode) ? ' auth-card-clerk' : '' ?>">
    <?php if ($clerkEnabled && !$adminMode): ?>
      <div class="auth-tabs">
        <a href="login.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>"<?= $mode === 'login' ? ' class="is-active"' : '' ?>>Log in</a>
        <a href="signup.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>"<?= $mode === 'signup' ? ' class="is-active"' : '' ?>>Create account</a>
      </div>

      <?php if ($mode === 'signup'): ?>
      <form class="clerk-form" data-clerk-form="signup" data-clerk-next="<?= e($next) ?>" novalidate>
        <div class="form-field"><label for="name">Full name <span class="required">*</span></label><input type="text" id="name" name="name" placeholder="e.g. Arifin Rupom" autocomplete="name" required></div>
        <div class="form-field"><label for="email">Email address <span class="required">*</span></label><input type="email" id="email" name="email" placeholder="you@niter.edu.bd" autocomplete="email" required></div>
        <div class="form-field"><label for="student_id">Student ID <span class="required">*</span></label><input type="text" id="student_id" name="student_id" placeholder="e.g. CS 2405006" autocomplete="username" required></div>
        <div class="form-field"><label for="password">Password <span class="required">*</span></label><input type="password" id="password" name="password" autocomplete="new-password" required><p class="form-hint">Use at least 15 characters.</p></div>
        <p class="form-error form-error-banner" data-clerk-error role="alert" hidden></p>
        <button class="button button-primary button-full" type="submit" data-clerk-submit>Create account <span aria-hidden="true">↗</span></button>
        <p class="auth-switch">Already registered? <a href="login.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>">Log in instead</a>.</p>
      </form>

      <?php else: ?>
      <form class="clerk-form" data-clerk-form="signin" data-clerk-next="<?= e($next) ?>" novalidate>
        <div class="form-field"><label for="identifier">Email address or Student ID</label><input type="text" id="identifier" name="identifier" placeholder="you@niter.edu.bd" autocomplete="username" required></div>
        <div class="form-field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
        <p class="form-error form-error-banner" data-clerk-error role="alert" hidden></p>
        <button class="button button-primary button-full" type="submit" data-clerk-submit>Log in <span aria-hidden="true">↗</span></button>
        <p class="auth-switch">New to the Hub? <a href="signup.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>">Create an account</a>.</p>
        <p class="auth-switch"><a href="login.php?reset=1<?= $next !== 'browse.php' ? '&next=' . urlencode($next) : '' ?>" data-clerk-forgot>Forgot password?</a></p>
      </form>
      <?php endif; ?>

      <form class="clerk-form" data-clerk-form="reset-request" data-clerk-next="<?= e($next) ?>" hidden novalidate>
        <div class="form-field"><label for="reset_identifier">Email address or Student ID</label><input type="text" id="reset_identifier" name="identifier" placeholder="you@niter.edu.bd" autocomplete="username" required></div>
        <p class="form-error form-error-banner" data-clerk-error role="alert" hidden></p>
        <button class="button button-primary button-full" type="submit" data-clerk-submit>Send reset code <span aria-hidden="true">↗</span></button>
        <p class="auth-switch"><a href="login.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>" data-clerk-back-login>← Back to log in</a></p>
      </form>

      <form class="clerk-form" data-clerk-form="reset-confirm" data-clerk-next="<?= e($next) ?>" hidden novalidate>
        <p class="clerk-verify-note">We sent a reset code to <strong data-clerk-reset-email></strong>. Enter the code and choose a new password.</p>
        <div class="form-field"><label for="reset_code">Reset code <span class="required">*</span></label><input type="text" id="reset_code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter the code" required></div>
        <div class="form-field"><label for="reset_password">New password <span class="required">*</span></label><input type="password" id="reset_password" name="password" autocomplete="new-password" required><p class="form-hint">Use at least 15 characters.</p></div>
        <p class="form-error form-error-banner" data-clerk-error role="alert" hidden></p>
        <button class="button button-primary button-full" type="submit" data-clerk-submit>Save new password <span aria-hidden="true">↗</span></button>
        <p class="auth-switch"><a href="login.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>">← Start again</a></p>
      </form>

      <form class="clerk-form" data-clerk-form="verify" data-clerk-next="<?= e($next) ?>" hidden novalidate>
        <p class="clerk-verify-note">We sent a verification code to <strong data-clerk-verify-email></strong>. Enter the code to continue.</p>
        <div class="form-field"><label for="code">Verification code <span class="required">*</span></label><input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter the code" required></div>
        <p class="form-error form-error-banner" data-clerk-error role="alert" hidden></p>
        <button class="button button-primary button-full" type="submit" data-clerk-submit>Verify code <span aria-hidden="true">↗</span></button>
        <p class="auth-switch"><a href="<?= $mode === 'signup' ? 'signup.php' : 'login.php' ?><?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>">← Start again</a></p>
      </form>

      <noscript><p class="clerk-error">JavaScript is needed for sign-in. Enable JavaScript and refresh this page.</p></noscript>
      <p class="clerk-admin-link">Campus admin? <a href="login.php?admin=1<?= $next !== 'browse.php' ? '&next=' . urlencode($next) : '' ?>">Use admin login</a></p>
    <?php else: ?>
      <?php if (!$adminMode): ?>
      <div class="auth-tabs">
        <a href="login.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>"<?= $mode === 'login' ? ' class="is-active"' : '' ?>>Log in</a>
        <a href="signup.php<?= $next !== 'browse.php' ? '?next=' . urlencode($next) : '' ?>"<?= $mode === 'signup' ? ' class="is-active"' : '' ?>>Create account</a>
      </div>
      <?php endif; ?>

      <?php if (isset($errors['general'])): ?>
        <p class="form-error form-error-banner" role="alert"><?= e($errors['general']) ?></p>
      <?php endif; ?>

      <?php if ($mode === 'signup' && !$adminMode): ?>
        <form method="post" action="login.php?mode=signup" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="register">
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <div class="form-field"><label for="name">Full name <span class="required">*</span></label><input type="text" id="name" name="name" value="<?= e($old['name']) ?>" placeholder="e.g. Arifin Rupom" required><?php if (isset($errors['name'])): ?><p class="form-error"><?= e($errors['name']) ?></p><?php endif; ?></div>
          <div class="form-field"><label for="email">Email address <span class="required">*</span></label><input type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@niter.edu.bd" required><?php if (isset($errors['email'])): ?><p class="form-error"><?= e($errors['email']) ?></p><?php endif; ?></div>
          <div class="form-field"><label for="student_id">Student ID <span class="optional">(optional)</span></label><input type="text" id="student_id" name="student_id" value="<?= e($old['student_id']) ?>" placeholder="e.g. CS 2405006"><?php if (isset($errors['student_id'])): ?><p class="form-error"><?= e($errors['student_id']) ?></p><?php endif; ?></div>
          <div class="form-field"><label for="password">Password <span class="required">*</span></label><input type="password" id="password" name="password" required><p class="form-hint">Use at least 8 characters.</p><?php if (isset($errors['password'])): ?><p class="form-error"><?= e($errors['password']) ?></p><?php endif; ?></div>
          <button class="button button-primary button-full" type="submit">Create account <span aria-hidden="true">↗</span></button>
          <p class="auth-switch">Already registered? <a href="login.php">Log in instead</a>.</p>
        </form>
      <?php else: ?>
        <form method="post" action="login.php<?= $adminMode ? '?admin=1' : '' ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="login">
          <?php if ($adminMode): ?><input type="hidden" name="admin" value="1"><?php endif; ?>
          <input type="hidden" name="next" value="<?= e($adminMode ? ($next === 'browse.php' || $next === '' ? 'admin.php' : $next) : $next) ?>">
          <div class="form-field"><label for="email"><?= $adminMode ? 'Admin email address' : 'Email address' ?></label><input type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@niter.edu.bd" required autocomplete="email"></div>
          <div class="form-field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"></div>
          <button class="button button-primary button-full" type="submit"><?= $adminMode ? 'Log in to admin panel' : 'Log in' ?> <span aria-hidden="true">↗</span></button>
          <?php if ($adminMode): ?>
            <p class="auth-switch"><a href="login.php">← Back to student login</a></p>
          <?php elseif ($clerkEnabled): ?>
            <p class="auth-switch">Campus admin? <a href="login.php?admin=1">Use admin login</a>.</p>
          <?php else: ?>
            <p class="auth-switch">New to the Hub? <a href="signup.php">Create an account</a>.</p>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div></section>
<?php
render_footer();
