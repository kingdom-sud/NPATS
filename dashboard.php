<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

render_header('Dashboard');
?>

<div class="page-title">
  <div>
    <h3 class="mb-1">NPATS Dashboard</h3>
    <div class="text-muted small">National Passport Application Tracking System - Public Preview</div>
  </div>
  <div>
    <a class="btn btn-primary" href="<?= e(APP_BASE) ?>/login.php">Sign in to Live Portal</a>
  </div>
</div>

<div class="glass p-4 fade-in">
  <h5 class="mb-3">Welcome to NPATS</h5>
  <p class="mb-4">
    This is a preview of the National Passport Application Tracking System. 
    For full functionality, please <a href="<?= e(APP_BASE) ?>/login.php">sign in</a> to access the live portal.
  </p>
  
  <div class="row g-3">
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">For Applicants</h6>
        <ul class="mb-0">
          <li><a href="<?= e(APP_BASE) ?>/application.html">Apply for Passport</a> (Demo)</li>
          <li><a href="<?= e(APP_BASE) ?>/tracking.html">Track Application</a> (Demo)</li>
          <li><a href="<?= e(APP_BASE) ?>/login.php">Sign in for Live Tracking</a></li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">System Information</h6>
        <ul class="mb-0">
          <li><a href="<?= e(APP_BASE) ?>/processing.html">Processing Stages</a> (Demo)</li>
          <li><a href="<?= e(APP_BASE) ?>/release.html">Release Information</a> (Demo)</li>
          <li><a href="<?= e(APP_BASE) ?>/users.html">User Roles</a> (Demo)</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Live Portal Features</h5>
  <div class="row g-3">
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2">Admin Dashboard</h6>
        <p class="small text-muted mb-2">System overview, user management, and logs</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-sm btn-outline-primary">Sign in as Admin</a>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2">Officer Dashboard</h6>
        <p class="small text-muted mb-2">Application processing and stage management</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-sm btn-outline-primary">Sign in as Officer</a>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2">Applicant Dashboard</h6>
        <p class="small text-muted mb-2">Track your passport application in real-time</p>
        <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-sm btn-outline-primary">Sign in as Applicant</a>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
