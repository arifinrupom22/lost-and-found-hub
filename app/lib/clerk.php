<?php
/**
 * Clerk authentication helpers for student accounts.
 *
 * The browser signs students in with Clerk JS. The fresh session token is
 * posted to api/clerk-session.php, verified here with the official Clerk PHP
 * SDK, and the Clerk user (username = Student ID) is synced into `users`.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Store.php';

/**
 * Public origin of the current request (works behind Railway/Render proxies).
 */
function app_origin(): string
{
    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    return ($https ? 'https' : 'http') . '://' . $host;
}

/**
 * True when both Clerk keys and the Composer SDK are available.
 */
function clerk_enabled(): bool
{
    return CLERK_PUBLISHABLE_KEY !== ''
        && CLERK_SECRET_KEY !== ''
        && clerk_frontend_api() !== ''
        && is_file(BASE_PATH . '/vendor/autoload.php');
}

/**
 * Frontend API URL, derived from the publishable key (e.g. https://xxx.clerk.accounts.dev).
 */
function clerk_frontend_api(): string
{
    $override = trim(env_value('CLERK_FRONTEND_API', ''));
    if ($override !== '') {
        return rtrim($override, '/');
    }

    $key = CLERK_PUBLISHABLE_KEY;
    $parts = explode('_', $key, 3);
    if (count($parts) === 3) {
        $decoded = base64_decode($parts[2], true);
        if (is_string($decoded)) {
            $domain = rtrim($decoded, '$');
            if (preg_match('/^[a-z0-9.-]+$/i', $domain) === 1) {
                return 'https://' . $domain;
            }
        }
    }

    return '';
}

function clerk_script_url(): string
{
    $frontend = clerk_frontend_api();

    return $frontend === '' ? '' : $frontend . '/npm/@clerk/clerk-js@6/dist/clerk.browser.js';
}

/**
 * @return array<int,string>
 */
function clerk_authorized_parties(): array
{
    $configured = trim(CLERK_AUTHORIZED_PARTIES);
    if ($configured !== '') {
        $parties = array_values(array_filter(array_map(
            static fn (string $origin): string => rtrim(trim($origin), '/'),
            explode(',', $configured)
        )));
        if ($parties !== []) {
            return $parties;
        }
    }

    return [app_origin()];
}

function clerk_require_sdk(): void
{
    $autoload = BASE_PATH . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Clerk PHP SDK is not installed. Run composer install.');
    }
    require_once $autoload;
}

/**
 * Verify a Clerk session token (JWT) and return the Clerk user ID.
 *
 * @return array{clerk_user_id:string}
 */
function clerk_verify_session_token(string $token): array
{
    if ($token === '') {
        throw new RuntimeException('Please sign in to continue.');
    }

    clerk_require_sdk();

    $request = new GuzzleHttp\Psr7\Request(
        'POST',
        app_origin() . '/api/clerk-session.php',
        ['Authorization' => 'Bearer ' . $token]
    );

    $options = new Clerk\Backend\Helpers\Jwks\AuthenticateRequestOptions(
        secretKey: CLERK_SECRET_KEY,
        authorizedParties: clerk_authorized_parties(),
        acceptsToken: ['session_token']
    );

    try {
        $state = Clerk\Backend\Helpers\Jwks\AuthenticateRequest::authenticateRequest($request, $options);
    } catch (Throwable $e) {
        error_log('Clerk token verification error: ' . $e->getMessage());
        throw new RuntimeException('We could not verify your sign-in session. Please sign in again.');
    }

    if (!$state->isAuthenticated()) {
        throw new RuntimeException('Your sign-in session has expired. Please sign in again.');
    }

    $payload = $state->getPayload();
    $clerkUserId = is_object($payload) ? trim((string) ($payload->sub ?? '')) : '';
    if ($clerkUserId === '') {
        throw new RuntimeException('Your Clerk account could not be identified.');
    }

    return ['clerk_user_id' => $clerkUserId];
}

/**
 * Fetch the Clerk profile fields the Hub needs.
 *
 * @return array{clerk_user_id:string,username:string,email:string,first_name:string,last_name:string}
 */
function clerk_fetch_profile(string $clerkUserId): array
{
    clerk_require_sdk();

    try {
        $sdk = Clerk\Backend\ClerkBackend::builder()
            ->setSecurity(CLERK_SECRET_KEY)
            ->build();
        $response = $sdk->users->get($clerkUserId);
    } catch (Throwable $e) {
        error_log('Clerk user fetch error: ' . $e->getMessage());
        throw new RuntimeException('We could not load your Clerk profile. Please try again.');
    }

    $user = $response->user;
    if ($user === null) {
        throw new RuntimeException('Your Clerk profile could not be found.');
    }

    $email = '';
    foreach ($user->emailAddresses as $address) {
        if ($user->primaryEmailAddressId !== null && $address->id === $user->primaryEmailAddressId) {
            $email = (string) $address->emailAddress;
            break;
        }
    }
    if ($email === '' && isset($user->emailAddresses[0])) {
        $email = (string) $user->emailAddresses[0]->emailAddress;
    }

    return [
        'clerk_user_id' => (string) $user->id,
        'username'      => trim((string) ($user->username ?? '')),
        'email'         => trim($email),
        'first_name'    => trim((string) ($user->firstName ?? '')),
        'last_name'     => trim((string) ($user->lastName ?? '')),
    ];
}

/**
 * Verify the session token, fetch the Clerk user and sync the local user row.
 *
 * @return array{user:array<string,mixed>,changed:bool,created:bool}
 */
function clerk_sync_session(string $token): array
{
    $verified = clerk_verify_session_token($token);
    $profile = clerk_fetch_profile($verified['clerk_user_id']);

    return Store::instance()->syncClerkUser($profile);
}

/**
 * Read the session token from the Authorization header or a posted field.
 */
function clerk_request_token(?string $fallbackToken = null): string
{
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $header = (string) $value;
                    break;
                }
            }
        }
    }

    if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches) === 1) {
        return trim($matches[1]);
    }

    if (is_string($fallbackToken) && trim($fallbackToken) !== '') {
        return trim($fallbackToken);
    }

    if (isset($_POST['token']) && is_string($_POST['token'])) {
        return trim($_POST['token']);
    }

    return '';
}
