<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect_after_login((string)$user['role']);
    exit;
}

header('Location: ' . APP_BASE . '/index.html');
exit;
