<?php
/**
 * Registration entry point. Shares the login form with ?mode=signup.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/helpers.php';

$next = safe_next((string) ($_GET['next'] ?? ''));
$target = 'login.php?mode=signup';
if ($next !== 'browse.php') {
    $target .= '&next=' . urlencode($next);
}

redirect($target);
