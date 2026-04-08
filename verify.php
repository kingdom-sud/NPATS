<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

$token = $_GET['token'] ?? '';
$verified = false;
$error = '';

if ($token === '') {
    $error = 'Invalid verification link.';
} else {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, username, email_verified_at FROM users WHERE email_verification_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Invalid or expired verification link.';
    } elseif ($user['email_verified_at']) {
        $error = 'Account already verified.';
    } else {
        // Verify the account
        $stmt = $pdo->prepare('UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL WHERE id = ?');
        if ($stmt->execute([$user['id']])) {
            log_activity((int)$user['id'], 'email_verified');
            $verified = true;
            flash_set('success', 'Email verified successfully! You can now sign in.');
        } else {
            $error = 'Verification failed. Please try again.';
        }
    }
}

render_header('Email Verification');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-md-8 col-lg-5">
    <div class="glass p-4 text-center">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Email Verification</h3>
          <div class="text-muted small">National Passport Application Tracking System</div>
        </div>
      </div>

      <?php if ($verified): ?>
        <div class="alert alert-success">
          <h5 class="alert-heading">Verification Successful!</h5>
          <p class="mb-0">Your account has been verified and is now active.</p>
        </div>
        
        <div class="mt-4">
          <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-primary">Sign In Now</a>
        </div>
      <?php else: ?>
        <div class="alert alert-danger">
          <h5 class="alert-heading">Verification Failed</h5>
          <p class="mb-0"><?= e($error ?: 'An error occurred during verification.') ?></p>
        </div>
        
        <div class="mt-4">
          <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-outline-primary">Back to Login</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php render_footer(); ?>
