<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

$token = $_GET['token'] ?? '';
$errors = [];
$success = '';
$user = null;

if ($token === '') {
    $errors[] = 'Invalid reset link.';
} else {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, username, email, password_reset_expires FROM users WHERE password_reset_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $errors[] = 'Invalid or expired reset link.';
    } elseif (strtotime($user['password_reset_expires']) < time()) {
        $errors[] = 'Reset link has expired. Please request a new one.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    csrf_verify();
    
    $password = (string)($_POST['password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');
    
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
        $errors[] = 'Password must contain uppercase, lowercase, number, and special character.';
    }
    
    if ($confirm_password === '') {
        $errors[] = 'Please confirm your password.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?');
        
        if ($stmt->execute([$password_hash, $user['id']])) {
            log_activity((int)$user['id'], 'password_reset');
            flash_set('success', 'Password reset successfully! You can now sign in with your new password.');
            header('Location: ' . APP_BASE . '/login.php');
            exit;
        } else {
            $errors[] = 'Password reset failed. Please try again.';
        }
    }
}

render_header('Reset Password');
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

      <?php if ($user): ?>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          
          <div class="mb-3">
            <label class="form-label">Account</label>
            <div class="form-control-plaintext">
              <?= e($user['username']) ?> (<?= e($user['email']) ?>)
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">New Password *</label>
            <input class="form-control" type="password" name="password" autocomplete="new-password" required />
            <div class="form-text">Min 8 chars: uppercase, lowercase, number, any special character</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Confirm New Password *</label>
            <input class="form-control" type="password" name="confirm_password" autocomplete="new-password" required />
          </div>

          <button class="btn btn-primary w-100" type="submit">Reset Password</button>
        </form>
      <?php endif; ?>

      <hr class="my-4">
      <div class="text-center">
        <p class="mb-2">Remember your password?</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-outline-primary">Sign In</a>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
