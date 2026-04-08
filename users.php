<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

render_header('User Roles');
?>

<div class="page-title">
  <div>
    <h3 class="mb-1">User Roles & Access</h3>
    <div class="text-muted small">National Passport Application Tracking System - Demo Preview</div>
  </div>
  <div>
    <a class="btn btn-primary" href="<?= e(APP_BASE) ?>/login.php">Sign in to Access Portal</a>
  </div>
</div>

<div class="glass p-4 fade-in">
  <h5 class="mb-3">NPATS User Roles</h5>
  <p class="mb-4">
    The National Passport Application Tracking System uses role-based access control to ensure secure and appropriate access to system features.
  </p>
  
  <div class="row g-3">
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2 text-primary">Administrator</h6>
        <p class="small text-muted mb-2">System management and oversight</p>
        <ul class="mb-0 small">
          <li>User account management</li>
          <li>System configuration</li>
          <li>Activity monitoring</li>
          <li>Report generation</li>
          <li>Full system access</li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2 text-success">Passport Officer</h6>
        <p class="small text-muted mb-2">Application processing and management</p>
        <ul class="mb-0 small">
          <li>Application processing</li>
          <li>Stage management</li>
          <li>Document verification</li>
          <li>Passport release</li>
          <li>Applicant communication</li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="glass p-3">
        <h6 class="mb-2 text-info">Applicant</h6>
        <p class="small text-muted mb-2">Application submission and tracking</p>
        <ul class="mb-0 small">
          <li>Submit applications</li>
          <li>Track application status</li>
          <li>View notifications</li>
          <li>Update personal information</li>
          <li>Download documents</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Access Levels</h5>
  <div class="table-responsive">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>Feature</th>
          <th>Admin</th>
          <th>Officer</th>
          <th>Applicant</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>Dashboard Overview</td>
          <td>Full System</td>
          <td>Officer View</td>
          <td>Personal View</td>
        </tr>
        <tr>
          <td>Application Management</td>
          <td>All Applications</td>
          <td>Assigned/All</td>
          <td>Own Only</td>
        </tr>
        <tr>
          <td>User Management</td>
          <td>Full Access</td>
          <td>Limited</td>
          <td>None</td>
        </tr>
        <tr>
          <td>System Configuration</td>
          <td>Full Access</td>
          <td>None</td>
          <td>None</td>
        </tr>
        <tr>
          <td>Reports & Analytics</td>
          <td>All Reports</td>
          <td>Limited</td>
          <td>None</td>
        </tr>
        <tr>
          <td>Activity Logs</td>
          <td>Full Access</td>
          <td>Own Only</td>
          <td>None</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Security Features</h5>
  <div class="row g-3">
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Authentication</h6>
        <ul class="mb-0 small">
          <li>Secure login with session management</li>
          <li>Password encryption and validation</li>
          <li>Automatic session timeout</li>
          <li>Multi-factor authentication ready</li>
        </ul>
      </div>
    </div>
    <div class="col-12 col-md-6">
      <div class="glass p-3">
        <h6 class="mb-2">Authorization</h6>
        <ul class="mb-0 small">
          <li>Role-based access control</li>
          <li>Permission validation on each request</li>
          <li>Audit trail for all actions</li>
          <li>Secure data isolation</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="glass p-4 fade-in mt-3">
  <h5 class="mb-3">Access the Portal</h5>
  <p class="mb-3">
    Sign in to access the appropriate dashboard based on your user role.
  </p>
  <div class="d-flex gap-2">
    <a href="<?= e(APP_BASE) ?>/login.php" class="btn btn-primary">Sign In</a>
    <a href="<?= e(APP_BASE) ?>/dashboard.html" class="btn btn-outline-primary">Demo Dashboard</a>
  </div>
</div>

<?php render_footer(); ?>
