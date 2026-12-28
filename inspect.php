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
