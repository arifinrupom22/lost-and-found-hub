<?php
/**
 * Clerk session bridge.
 *
 * Receives a fresh Clerk session token from the browser, verifies it with the
 * Clerk PHP SDK, syncs the Clerk user into the local `users` table and logs
 * the student into the PHP session used by the rest of the Hub.
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/lib/helpers.php';

if (is_post() === false) {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!clerk_enabled()) {
    json_response(['ok' => false, 'message' => 'Clerk authentication is not configured on this server.'], 503);
}

$rawBody = file_get_contents('php://input');
$payload = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}

$token = clerk_request_token(isset($payload['token']) && is_string($payload['token']) ? $payload['token'] : null);
if ($token === '') {
    json_response(['ok' => false, 'message' => 'Please sign in to continue.'], 401);
}

try {
    $verified = clerk_verify_session_token($token);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'message' => $e->getMessage()], 401);
} catch (Throwable $e) {
    error_log('Clerk session verification failed: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'We could not verify your sign-in session. Please try again.'], 401);
}

try {
    $profile = clerk_fetch_profile($verified['clerk_user_id']);
    $result = Store::instance()->syncClerkUser($profile);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('Clerk profile sync failed: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'Your profile could not be synced. Please try again.'], 500);
}

$user = $result['user'];

start_session();
$currentId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
if ($currentId !== (int) $user['id'] || isset($_SESSION['admin_id'])) {
    login_user((int) $user['id']);
}

json_response([
    'ok'     => true,
    'user'   => [
        'id'            => (int) $user['id'],
        'name'          => (string) $user['name'],
        'email'         => (string) $user['email'],
        'student_id'    => (string) ($user['student_id'] ?? ''),
        'clerk_user_id' => (string) ($user['clerk_user_id'] ?? ''),
    ],
    'changed' => (bool) $result['changed'],
    'created' => (bool) $result['created'],
]);
