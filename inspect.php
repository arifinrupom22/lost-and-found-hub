<?php
/**
 * Inspection helper used during development to confirm what the store holds.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/Store.php';
require_once __DIR__ . '/app/lib/clerk.php';

$items = Store::instance()->listItems();

foreach (array_slice($items, 0, 5) as $item) {
    echo $item['id'] . ' | ' . $item['title']
        . ' | owner=' . var_export($item['owner_user_id'], true)
        . ' | state=' . $item['status_state'] . PHP_EOL;
}

echo 'TOTAL ITEMS: ' . count($items) . PHP_EOL;
echo 'TOTAL USERS: ' . Store::instance()->countUsers() . PHP_EOL;
echo 'TOTAL CLAIMS: ' . Store::instance()->countClaims() . PHP_EOL;
echo 'STORE MODE: ' . Store::instance()->mode() . PHP_EOL;
echo 'CLERK AUTH: ' . (clerk_enabled() ? 'enabled' : 'disabled') . PHP_EOL;

// Environment check (no secret values are printed).
echo 'ENV CLERK_PUBLISHABLE_KEY: ' . (env_value('CLERK_PUBLISHABLE_KEY') !== '' ? 'set' : 'missing') . PHP_EOL;
echo 'ENV CLERK_SECRET_KEY: ' . (env_value('CLERK_SECRET_KEY') !== '' ? 'set' : 'missing') . PHP_EOL;
echo 'CLERK FRONTEND API: ' . (clerk_frontend_api() !== '' ? clerk_frontend_api() : '(invalid or empty)') . PHP_EOL;
echo 'ENV DB_HOST/MYSQLHOST: ' . ((env_value('DB_HOST') !== '' || env_value('MYSQLHOST') !== '') ? 'set' : 'missing') . PHP_EOL;
echo 'ENV DB_NAME/MYSQLDATABASE: ' . ((env_value('DB_NAME') !== '' || env_value('MYSQLDATABASE') !== '') ? 'set' : 'missing') . PHP_EOL;
echo 'ENV DB_USER/MYSQLUSER: ' . ((env_value('DB_USER') !== '' || env_value('MYSQLUSER') !== '') ? 'set' : 'missing') . PHP_EOL;
echo 'ENV DB_PASS/MYSQLPASSWORD: ' . ((env_value('DB_PASS') !== '' || env_value('MYSQLPASSWORD') !== '') ? 'set' : 'missing') . PHP_EOL;
