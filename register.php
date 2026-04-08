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
    
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $role = (string)($_POST['role'] ?? 'applicant');
    
    // Validation
    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be 3-50 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    }
    
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) > 120) {
        $errors[] = 'Full name must not exceed 120 characters.';
    }
    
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
    
    if (!in_array($role, ['applicant', 'officer'], true)) {
        $errors[] = 'Invalid role selected.';
    }
    
    // Check if username or email already exists
    if (empty($errors)) {
        $pdo = db();
        
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        }
        
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already exists.';
        }
    }
    
    // Create account if no errors
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = bin2hex(random_bytes(32));
        
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role, full_name, email, email_verification_token) VALUES (?, ?, ?, ?, ?, ?)');
        
        try {
            $pdo->beginTransaction();
            $stmt->execute([$username, $password_hash, $role, $full_name, $email, $verification_token]);
            $user_id = (int)$pdo->lastInsertId();
            
            // Log activity
            log_activity($user_id, 'registration', "Role: $role, Email: $email");
            
            $pdo->commit();
            
            // Send verification email
            $email_sent = send_verification_email($email, $full_name, $verification_token);
            
            if ($email_sent) {
                $success = "Account created successfully! Please check your email for verification link.";
            } else {
                // Check if fallback link is available
                $fallback = $_SESSION['verification_fallback'] ?? null;
                if ($fallback) {
                    $verification_link = $fallback['link'];
                    $success = "Account created successfully! Email delivery failed. Click here to verify: <a href='$verification_link' class='alert-link'>Verify Account</a>";
                } else {
                    $success = "Account created successfully! Email verification sent, but there may be delivery issues. Check your spam folder.";
                }
            }
            
            // Store success message in session
            flash_set('success', $success);
            header('Location: ' . APP_BASE . '/login.php');
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

render_header('Register');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-md-8 col-lg-6">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Create Account</h3>
          <div class="text-muted small">National Passport Application Tracking System</div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <strong>Registration failed:</strong>
          <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Username *</label>
              <input class="form-control" name="username" value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username" required />
              <div class="form-text">3-50 characters, letters, numbers, underscores only</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Full Name *</label>
              <input class="form-control" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" autocomplete="name" required />
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Email Address *</label>
          <input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required />
        </div>

        <div class="mb-3">
          <label class="form-label">Account Type *</label>
          <select class="form-select" name="role" required>
            <option value="">Select account type</option>
            <option value="applicant" <?= (($_POST['role'] ?? '') === 'applicant') ? 'selected' : '' ?>>Applicant - Apply and track passport applications</option>
            <option value="officer" <?= (($_POST['role'] ?? '') === 'officer') ? 'selected' : '' ?>>Passport Officer - Process applications</option>
          </select>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Password *</label>
              <input class="form-control" type="password" name="password" autocomplete="new-password" required />
              <div class="form-text">Min 8 chars: uppercase, lowercase, number, any special character</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Confirm Password *</label>
              <input class="form-control" type="password" name="confirm_password" autocomplete="new-password" required />
            </div>
          </div>
        </div>

        <div class="alert alert-info">
          <strong>Note:</strong> Admin accounts require manual setup by existing administrators.
        </div>

        <button class="btn btn-primary w-100" type="submit">Create Account</button>
      </form>

      <hr class="my-4">
      <div class="text-center">
        <p class="mb-2">Already have an account?</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-outline-primary">Sign In</a>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
