<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

header('Content-Type: application/json');

$user = current_user();
$authenticated = !empty($user);
$redirect = null;

if ($authenticated) {
    $role = (string)($user['role'] ?? '');
    if ($role === 'admin') {
        $redirect = APP_BASE . '/admin/dashboard.php';
    } elseif ($role === 'officer') {
        $redirect = APP_BASE . '/officer/dashboard.php';
    } else {
        $redirect = APP_BASE . '/applicant/dashboard.php';
    }
}

echo json_encode([
    'authenticated' => $authenticated,
    'redirect' => $redirect,
    'user' => $authenticated ? [
        'role' => $user['role'],
        'username' => $user['username'],
        'full_name' => $user['full_name'] ?? $user['username']
    ] : null
]);
