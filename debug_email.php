<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/notify.php';

echo "<h2>Email Debug Information</h2>";

// Check SMTP configuration
echo "<h3>SMTP Configuration</h3>";
echo "<table border='1'>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td>SMTP_HOST</td><td>" . (defined('SMTP_HOST') ? e(SMTP_HOST) : 'Not defined') . "</td></tr>";
echo "<tr><td>SMTP_PORT</td><td>" . (defined('SMTP_PORT') ? SMTP_PORT : 'Not defined') . "</td></tr>";
echo "<tr><td>SMTP_USERNAME</td><td>" . (defined('SMTP_USERNAME') ? e(SMTP_USERNAME) : 'Not defined') . "</td></tr>";
echo "<tr><td>SMTP_PASSWORD</td><td>" . (defined('SMTP_PASSWORD') ? (SMTP_PASSWORD ? 'Set' : 'Empty') : 'Not defined') . "</td></tr>";
echo "<tr><td>SMTP_FROM_EMAIL</td><td>" . (defined('SMTP_FROM_EMAIL') ? e(SMTP_FROM_EMAIL) : 'Not defined') . "</td></tr>";
echo "<tr><td>SMTP_ENCRYPTION</td><td>" . (defined('SMTP_ENCRYPTION') ? e(SMTP_ENCRYPTION) : 'Not defined') . "</td></tr>";
echo "</table>";

// Check if email is configured
$configured = defined('SMTP_HOST') && SMTP_HOST !== '';
echo "<h3>Email Status</h3>";
echo "<p><strong>SMTP Configured:</strong> " . ($configured ? 'YES' : 'NO') . "</p>";

// Check PHP mail function
$mail_available = function_exists('mail');
echo "<p><strong>PHP mail() Available:</strong> " . ($mail_available ? 'YES' : 'NO') . "</p>";

// Test email sending
echo "<h3>Email Test</h3>";
$test_token = bin2hex(random_bytes(16));
$test_email = 'test@example.com';
$test_name = 'Test User';

echo "<p>Testing email sending to: $test_email</p>";
echo "<p>Test token: $test_token</p>";

$sent = send_verification_email($test_email, $test_name, $test_token);
echo "<p><strong>Email Sent:</strong> " . ($sent ? 'YES' : 'NO') . "</p>";

if (!$sent) {
    echo "<h3>Troubleshooting</h3>";
    echo "<ul>";
    echo "<li>SMTP is not configured in config.php</li>";
    echo "<li>PHP mail() may not be properly configured</li>";
    echo "<li>Local development often doesn't have mail server</li>";
    echo "</ul>";
}

// Show solution
echo "<h3>Quick Solution</h3>";
echo "<p>For immediate testing, I'll create a hybrid approach that shows the verification link when email fails.</p>";
?>
