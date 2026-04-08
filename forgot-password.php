<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/notify.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $email = trim((string)($_POST['email'] ?? ''));
    
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($errors)) {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, username, full_name FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            // Don't reveal if email exists or not for security
            $success = 'If an account with that email exists, a password reset link has been sent.';
        } else {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $pdo->prepare('UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?');
            
            if ($stmt->execute([$reset_token, $reset_expires, $user['id']])) {
                log_activity((int)$user['id'], 'password_reset_requested');
                
                // Send reset email
                $email_sent = send_password_reset_email($email, $user['full_name'], $reset_token);
                
                if ($email_sent) {
                    $success = "Password reset link sent! Please check your email.";
                } else {
                    // For demo purposes, show the reset link directly
                    $reset_link = APP_BASE . "/reset-password.php?token=" . $reset_token;
                    $success = "Email delivery failed. Click here to reset: <a href='$reset_link' class='alert-link'>Reset Password</a>";
                }
            } else {
                $errors[] = 'Failed to generate reset link. Please try again.';
            }
        }
    }
}

render_header('Forgot Password');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-md-8 col-lg-5">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Reset Password</h3>
          <div class="text-muted small">National Passport Application Tracking System</div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <strong>Error:</strong>
          <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <?= $success ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required />
          <div class="form-text">Enter the email associated with your account</div>
        </div>

        <button class="btn btn-primary w-100" type="submit">Send Reset Link</button>
      </form>

      <hr class="my-4">
      <div class="text-center">
        <p class="mb-2">Remember your password?</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-outline-primary">Sign In</a>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
