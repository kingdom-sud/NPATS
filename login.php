<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)(current_user()['role'] ?? 'applicant'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, username, password_hash, role, full_name, email, email_verified_at FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $u = $stmt->fetch();
        if (!$u || !password_verify($password, (string)$u['password_hash'])) {
            $error = 'Invalid credentials.';
        } elseif (!$u['email_verified_at']) {
            $error = 'Please verify your email address before signing in. Check your inbox for verification link.';
        } else {
            session_regenerate_id(true);
            unset($u['password_hash']);
            $_SESSION['user'] = $u;
            log_activity((int)$u['id'], 'login');
            redirect_after_login((string)$u['role']);
        }
    }
}

render_header('Login');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-md-8 col-lg-5">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Login</h3>
          <div class="text-muted small">National Passport Application Tracking System</div>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input class="form-control" name="username" autocomplete="username" required />
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input class="form-control" type="password" name="password" autocomplete="current-password" required />
        </div>
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
      </form>

      <hr class="my-4">
      <div class="d-grid gap-2">
        <a href="<?= e(APP_BASE) ?>/register.php" class="btn btn-outline-primary">Create New Account</a>
        <a href="<?= e(APP_BASE) ?>/forgot-password.php" class="btn btn-link text-decoration-none">Forgot Password?</a>
      </div>
      
      <hr class="my-3">
      <p class="small text-muted mb-0">
        <a href="<?= e(APP_BASE) ?>/index.html">Back to the public NPATS site</a>
        · Demo accounts: admin/Admin@12345, officer/Officer@12345, applicant/Applicant@12345
      </p>
    </div>
  </div>
</div>

<?php
render_footer();

