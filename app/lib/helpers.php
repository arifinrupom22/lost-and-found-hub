<?php
/**
 * Shared helpers: session handling, CSRF tokens, validation and responses.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Store.php';
require_once __DIR__ . '/clerk.php';

/* --------------------------------------------------------------------- */
/* Session + auth                                                        */
/* --------------------------------------------------------------------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off'),
    ]);
    session_start();
}

function current_user(): ?array
{
    start_session();

    $userId = $_SESSION['user_id'] ?? null;
    if ($userId !== null) {
        $user = Store::instance()->findUserById((int) $userId);
        if ($user !== null) {
            return $user;
        }
        unset($_SESSION['user_id']);
    }

    $adminId = $_SESSION['admin_id'] ?? null;
    if ($adminId !== null) {
        $admin = Store::instance()->findAdminById((int) $adminId);
        if ($admin !== null) {
            return $admin;
        }
        unset($_SESSION['admin_id']);
    }

    return null;
}

function is_admin(?array $user): bool
{
    return $user !== null && strcasecmp((string) ($user['role'] ?? 'User'), 'Admin') === 0;
}

/**
 * Page guard for student actions: admins are sent to the admin panel.
 */
function require_member(): array
{
    $user = require_user();
    if (is_admin($user)) {
        redirect('admin.php');
    }

    return $user;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
    }

    return $user;
}

function login_user(int $userId): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['admin_id']);
}

function login_admin(int $adminId): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    unset($_SESSION['user_id']);
}

function logout_user(): void
{
    start_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

/* --------------------------------------------------------------------- */
/* CSRF                                                                  */
/* --------------------------------------------------------------------- */

function csrf_token(): string
{
    start_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(?string $token): bool
{
    start_session();

    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* --------------------------------------------------------------------- */
/* Requests + responses                                                  */
/* --------------------------------------------------------------------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

    return str_contains($accept, 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    start_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/* --------------------------------------------------------------------- */
/* Validation                                                            */
/* --------------------------------------------------------------------- */

/**
 * @param array<string,mixed> $input
 * @param array<string,string> $rules  field => "required|min:3|max:120|email"
 * @return array{0:array<string,string>,1:array<string,string>}  [clean values, errors]
 */
function validate(array $input, array $rules): array
{
    $clean = [];
    $errors = [];

    foreach ($rules as $field => $ruleString) {
        $value = $input[$field] ?? '';
        $value = is_string($value) ? trim($value) : '';
        $ruleList = explode('|', $ruleString);

        $isRequired = in_array('required', $ruleList, true);
        if ($isRequired && $value === '') {
            $errors[$field] = 'This field is required.';
            continue;
        }

        if ($value === '') {
            $clean[$field] = '';
            continue;
        }

        foreach ($ruleList as $rule) {
            if (str_starts_with($rule, 'min:')) {
                $min = (int) substr($rule, 4);
                if (mb_strlen($value) < $min) {
                    $errors[$field] = 'Please use at least ' . $min . ' characters.';
                }
            } elseif (str_starts_with($rule, 'max:')) {
                $max = (int) substr($rule, 4);
                if (mb_strlen($value) > $max) {
                    $errors[$field] = 'Please keep this under ' . $max . ' characters.';
                }
            } elseif ($rule === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $errors[$field] = 'Please enter a valid email address.';
            } elseif ($rule === 'in') {
                // handled by the caller via $allowed
            }
        }

        $clean[$field] = $value;
    }

    return [$clean, $errors];
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Keep post-login redirects inside this application.
 */
function safe_next(string $target, string $fallback = 'browse.php'): string
{
    $target = trim($target);
    if ($target === '') {
        return $fallback;
    }

    // Reject absolute URLs, protocol-relative URLs and anything that is not a local path.
    if (str_starts_with($target, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $target) === 1) {
        return $fallback;
    }

    if ($target[0] !== '/') {
        return $fallback;
    }

    return $target;
}

/* --------------------------------------------------------------------- */
/* Domain helpers                                                        */
/* --------------------------------------------------------------------- */

function categories(): array
{
    return [
        'Electronics'        => 'Phones, earbuds, chargers, more',
        'ID Cards'           => 'Student and staff ID cards',
        'Bags & Accessories' => 'Backpacks, pouches, umbrellas',
        'Books & Notes'      => 'Books, notebooks, printed sheets',
        'Wallets'            => 'Wallets, purses, card holders',
        'Keys'               => 'Keys, keychains, bike locks',
        'Other Items'        => 'Anything else that went missing',
    ];
}

function item_statuses(): array
{
    return ['Lost', 'Found'];
}

function format_date(?string $iso): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }

    try {
        $date = new DateTime($iso);
    } catch (Throwable $e) {
        return $iso;
    }

    return $date->format('M j, Y');
}

function relative_time(?string $iso): string
{
    if ($iso === null || $iso === '') {
        return '';
    }

    try {
        $date = new DateTime($iso);
    } catch (Throwable $e) {
        return '';
    }

    $seconds = time() - $date->getTimestamp();
    if ($seconds < 60) {
        return 'just now';
    }
    if ($seconds < 3600) {
        $minutes = (int) floor($seconds / 60);

        return $minutes . ' min' . ($minutes > 1 ? 's' : '') . ' ago';
    }
    if ($seconds < 86400) {
        $hours = (int) floor($seconds / 3600);

        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    }
    $days = (int) floor($seconds / 86400);

    return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
}
