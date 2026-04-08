<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

render_header('Passport Application');
?>

<div class="page-title">
  <div>
    <h3 class="mb-1">Passport Application</h3>
    <div class="text-muted small">National Passport Application Tracking System - Demo Preview</div>
  </div>
  <div>
    <a class="btn btn-primary" href="<?= e(APP_BASE) ?>/login.php">Sign in for Live Application</a>
  </div>
</div>

<div class="glass p-4 fade-in">
  <h5 class="mb-3">Application Demo</h5>
  <p class="mb-4">
    This is a demonstration of the passport application interface. 
    For real applications, please <a href="<?= e(APP_BASE) ?>/login.php">sign in</a> to access the live portal.
  </p>
  
  <div class="alert alert-info">
    <strong>Note:</strong> This is a static demo. Live applications require authentication and are processed by passport officers.
  </div>
  
  <div class="row g-3">
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Application Types</h6>
        <ul class="mb-0">
          <li>Standard Passport (7-14 days)</li>
          <li>Express Passport (3-5 days)</li>
          <li>Emergency Passport (24-48 hours)</li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Required Documents</h6>
        <ul class="mb-0">
          <li>Birth Certificate</li>
          <li>National ID Card</li>
          <li>Passport Photos</li>
          <li>Proof of Address</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Next Steps</h5>
  <ol class="mb-3">
    <li><a href="<?= e(APP_BASE) ?>/login.php">Sign in</a> to your NPATS account</li>
    <li>Complete the application form with accurate information</li>
    <li>Upload required documents</li>
    <li>Submit application for processing</li>
    <li>Track your application status in real-time</li>
  </ol>
  
  <div class="d-flex gap-2">
    <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-primary">Start Live Application</a>
    <a href="<?= e(APP_BASE) ?>/tracking.html" class="btn btn-outline-primary">Track Demo Application</a>
  </div>
</div>

<?php render_footer(); ?>
