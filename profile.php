<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

$user = current_user();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $current_password = (string)($_POST['current_password'] ?? '');
    $new_password = (string)($_POST['new_password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');
    
    // Update profile info
    if ($full_name !== '' && $full_name !== $user['full_name']) {
        if (strlen($full_name) > 120) {
            $errors[] = 'Full name must not exceed 120 characters.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?');
            $stmt->execute([$full_name, $user['id']]);
            $user['full_name'] = $full_name;
            $success = 'Profile updated successfully.';
            log_activity((int)$user['id'], 'profile_updated');
        }
    }
    
    // Update email
    if ($email !== '' && $email !== $user['email']) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already exists.';
            } else {
                $verification_token = bin2hex(random_bytes(32));
                $stmt = $pdo->prepare('UPDATE users SET email = ?, email_verified_at = NULL, email_verification_token = ? WHERE id = ?');
                $stmt->execute([$email, $verification_token, $user['id']]);
                $user['email'] = $email;
                $success .= ' Email updated. Please verify your new email address.';
                log_activity((int)$user['id'], 'email_updated', "New email: $email");
            }
        }
    }
    
    // Change password
    if ($current_password !== '' || $new_password !== '' || $confirm_password !== '') {
        if ($current_password === '') {
            $errors[] = 'Current password is required to change password.';
        } elseif (!password_verify($current_password, $user['password_hash'] ?? '')) {
            $errors[] = 'Current password is incorrect.';
        } elseif ($new_password === '') {
            $errors[] = 'New password is required.';
        } elseif (strlen($new_password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $new_password)) {
            $errors[] = 'Password must contain uppercase, lowercase, number, and special character.';
        } elseif ($confirm_password === '') {
            $errors[] = 'Please confirm your new password.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match.';
        } else {
            $pdo = db();
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([$password_hash, $user['id']]);
            $success .= ' Password changed successfully.';
            log_activity((int)$user['id'], 'password_changed');
        }
    }
}

render_header('My Profile');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-md-8 col-lg-6">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">My Profile</h3>
          <div class="text-muted small">Manage your account settings</div>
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
          <?= e($success) ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <h5 class="mb-3">Profile Information</h5>
        
        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <div class="form-control-plaintext"><?= e($user['username']) ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Role</label>
              <div class="form-control-plaintext"><?= e(ucfirst($user['role'])) ?></div>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input class="form-control" name="full_name" value="<?= e($user['full_name'] ?? '') ?>" />
        </div>

        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input class="form-control" type="email" name="email" value="<?= e($user['email'] ?? '') ?>" />
          <?php if (!$user['email_verified_at']): ?>
            <div class="form-text text-warning">
              Email not verified. <a href="<?= e(APP_BASE) ?>/verify.php?token=<?= e($user['email_verification_token'] ?? '') ?>" class="alert-link">Verify now</a>
            </div>
          <?php endif; ?>
        </div>

        <hr class="my-4">
        
        <h5 class="mb-3">Change Password</h5>
        <p class="text-muted small mb-3">Leave blank if you don't want to change your password</p>

        <div class="mb-3">
          <label class="form-label">Current Password</label>
          <input class="form-control" type="password" name="current_password" />
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">New Password</label>
              <input class="form-control" type="password" name="new_password" />
              <div class="form-text">Min 8 chars: uppercase, lowercase, number, any special character</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Confirm New Password</label>
              <input class="form-control" type="password" name="confirm_password" />
            </div>
          </div>
        </div>

        <button class="btn btn-primary w-100" type="submit">Update Profile</button>
      </form>

      <hr class="my-4">
      <div class="text-center">
        <a href="<?= e(APP_BASE) ?>/logout.php" class="btn btn-outline-danger">Sign Out</a>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
