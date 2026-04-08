<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

render_header('Processing Stages');
?>

<div class="page-title">
  <div>
    <h3 class="mb-1">Processing Stages</h3>
    <div class="text-muted small">National Passport Application Tracking System - Demo Preview</div>
  </div>
  <div>
    <a class="btn btn-primary" href="<?= e(APP_BASE) ?>/login.php">Sign in for Live Processing</a>
  </div>
</div>

<div class="glass p-4 fade-in">
  <h5 class="mb-3">Passport Processing Workflow</h5>
  <p class="mb-4">
    This is a demonstration of the passport processing stages. 
    Live processing is handled by authorized passport officers in the secure portal.
  </p>
  
  <div class="row g-3">
    <div class="col-12">
      <div class="glass p-3">
        <h6 class="mb-3">Standard Processing Stages</h6>
        <div class="timeline">
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Application Submission</h6>
              <p class="small text-muted">Initial application and document verification</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Document Verification</h6>
              <p class="small text-muted">Validation of submitted documents and information</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Background Check</h6>
              <p class="small text-muted">Security and eligibility verification</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Approval Process</h6>
              <p class="small text-muted">Final review and approval decision</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Passport Production</h6>
              <p class="small text-muted">Physical passport creation and personalization</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <h6>Ready for Collection</h6>
              <p class="small text-muted">Passport available for pickup</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Processing Times</h5>
  <div class="row g-3">
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Standard</h6>
        <div class="display-6 fw-semibold">7-14</div>
        <p class="small text-muted">Business days</p>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Express</h6>
        <div class="display-6 fw-semibold">3-5</div>
        <p class="small text-muted">Business days</p>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3 text-center">
        <h6>Emergency</h6>
        <div class="display-6 fw-semibold">24-48</div>
        <p class="small text-muted">Hours</p>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Track Your Application</h5>
  <p class="mb-3">
    Sign in to track your application through each processing stage in real-time.
  </p>
  <div class="d-flex gap-2">
    <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-primary">Sign in to Track</a>
    <a href="<?= e(APP_BASE) ?>/tracking.html" class="btn btn-outline-primary">Demo Tracking</a>
  </div>
</div>

<style>
.timeline {
  position: relative;
  padding-left: 30px;
}
.timeline::before {
  content: '';
  position: absolute;
  left: 15px;
  top: 0;
  bottom: 0;
  width: 2px;
  background: rgba(255, 255, 255, 0.1);
}
.timeline-item {
  position: relative;
  margin-bottom: 20px;
}
.timeline-marker {
  position: absolute;
  left: -30px;
  top: 0;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #007bff;
  border: 2px solid rgba(255, 255, 255, 0.2);
}
.timeline-content h6 {
  margin-bottom: 5px;
  color: #fff;
}
</style>

<?php render_footer(); ?>
