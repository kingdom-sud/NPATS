<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

render_header('Passport Release');
?>

<div class="page-title">
  <div>
    <h3 class="mb-1">Passport Release & Collection</h3>
    <div class="text-muted small">National Passport Application Tracking System - Demo Preview</div>
  </div>
  <div>
    <a class="btn btn-primary" href="<?= e(APP_BASE) ?>/login.php">Sign in for Live Release</a>
  </div>
</div>

<div class="glass p-4 fade-in">
  <h5 class="mb-3">Passport Collection Information</h5>
  <p class="mb-4">
    This is a demonstration of the passport release process. 
    Live passport collection is coordinated through the secure portal.
  </p>
  
  <div class="alert alert-info">
    <strong>Important:</strong> You will receive notification when your passport is ready for collection.
  </div>
  
  <div class="row g-3">
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Collection Requirements</h6>
        <ul class="mb-0">
          <li>Original Application Receipt</li>
          <li>Valid National ID Card</li>
          <li>Application Number</li>
          <li>Signature Confirmation</li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Collection Locations</h6>
        <ul class="mb-0">
          <li>Main Passport Office</li>
          <li>Regional Collection Centers</li>
          <li>Designated Government Offices</li>
          <li>Mobile Collection Units</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Collection Process</h5>
  <div class="row g-3">
    <div class="col-12">
      <div class="glass p-3">
        <h6 class="mb-3">Step-by-Step Collection</h6>
        <ol class="mb-0">
          <li>Receive "Ready for Collection" notification</li>
          <li>Visit collection center with required documents</li>
          <li>Verify identity and application details</li>
          <li>Sign collection receipt</li>
          <li>Receive passport and documentation</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Collection Schedule</h5>
  <div class="row g-3">
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Monday - Thursday</h6>
        <div class="display-6 fw-semibold">08:00-16:00</div>
        <p class="small text-muted">Collection hours</p>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Friday</h6>
        <div class="display-6 fw-semibold">08:00-15:00</div>
        <p class="small text-muted">Collection hours</p>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Weekend</h6>
        <div class="display-6 fw-semibold">Closed</div>
        <p class="small text-muted">No collection</p>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Track Your Passport Status</h5>
  <p class="mb-3">
    Monitor your application progress and receive notifications when your passport is ready.
  </p>
  <div class="d-flex gap-2">
    <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-primary">Sign in to Track</a>
    <a href="<?= e(APP_BASE) ?>/tracking.html" class="btn btn-outline-primary">Demo Tracking</a>
  </div>
</div>

<?php render_footer(); ?>
