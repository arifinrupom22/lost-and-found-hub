<?php
/**
 * Central configuration for the Lost & Found Hub.
 * Every value can be overridden with an environment variable.
 */

declare(strict_types=1);

/**
 * Load KEY=VALUE pairs from a local .env file without overriding real
 * environment variables (Railway, Render, Docker, shell).
 */
function load_env_file(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '' || getenv($key) !== false) {
            continue;
        }

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

load_env_file(__DIR__ . '/../.env');

function env_value(string $key, string $fallback = ''): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $fallback;
    }

    return $value;
}

// Site identity -----------------------------------------------------------
const APP_NAME = 'Lost & Found Hub';
const APP_ORG = 'NITER';
const SESSION_NAME = 'lfh_session';

// Paths -------------------------------------------------------------------
const BASE_PATH = __DIR__ . '/..';
const DATA_PATH = BASE_PATH . '/data';
const UPLOAD_PATH = BASE_PATH . '/assets/uploads';

// Upload rules ------------------------------------------------------------
const MAX_UPLOAD_BYTES = 4 * 1024 * 1024; // 4 MB
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

// Demo seed listings ------------------------------------------------------
const SEED_ITEM_COUNT = 12;

// Database (MySQL / MariaDB on XAMPP) -------------------------------------
// Defaults match a stock XAMPP install. Override with DB_* environment vars.
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'lost_and_found_db';
const DB_USER = 'root';
const DB_PASS = '12145';

// Clerk authentication ----------------------------------------------------
// Student sign-in/sign-up uses Clerk. Admin login stays local (admins table).
// Get keys from: https://dashboard.clerk.com/~/api-keys
define('CLERK_PUBLISHABLE_KEY', env_value('CLERK_PUBLISHABLE_KEY', ''));
define('CLERK_SECRET_KEY', env_value('CLERK_SECRET_KEY', ''));
define('CLERK_AUTHORIZED_PARTIES', env_value('CLERK_AUTHORIZED_PARTIES', ''));
