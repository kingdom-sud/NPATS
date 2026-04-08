<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

start_secure_session();

if (is_logged_in()) {
    redirect_after_login((string)current_user()['role']);
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $national_id = trim((string)($_POST['national_id'] ?? ''));
    $dob = (string)($_POST['dob'] ?? '');
    $gender = (string)($_POST['gender'] ?? '');
    $address = trim((string)($_POST['address'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $passport_type = (string)($_POST['passport_type'] ?? 'Normal');
    
    // Enhanced validation with AI assistance
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) > 120) {
        $errors[] = 'Full name must not exceed 120 characters.';
    } elseif (!preg_match('/^[a-zA-Z\s\-\.]+$/', $full_name)) {
        $errors[] = 'Full name can only contain letters, spaces, hyphens, and periods.';
    }
    
    if ($national_id === '') {
        $errors[] = 'National ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $national_id)) {
        $errors[] = 'National ID can only contain letters and numbers.';
    }
    
    if ($dob === '') {
        $errors[] = 'Date of birth is required.';
    } elseif (!strtotime($dob)) {
        $errors[] = 'Please enter a valid date of birth.';
    } else {
        $age = date_diff(date_create($dob), date_create())->format('%y');
        if ($age < 18) {
            $errors[] = 'You must be at least 18 years old to apply for a passport.';
        }
    }
    
    if ($gender === '') {
        $errors[] = 'Gender is required.';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'])) {
        $errors[] = 'Please select a valid gender.';
    }
    
    if ($address === '') {
        $errors[] = 'Address is required.';
    } elseif (strlen($address) > 255) {
        $errors[] = 'Address must not exceed 255 characters.';
    }
    
    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {
        $errors[] = 'Phone number can only contain digits, spaces, hyphens, and parentheses.';
    }
    
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($errors)) {
        // Store application in session for AI processing
        $_SESSION['ai_application'] = [
            'full_name' => $full_name,
            'national_id' => $national_id,
            'dob' => $dob,
            'gender' => $gender,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'passport_type' => $passport_type,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        flash_set('success', 'Application saved! Your AI assistant is analyzing the data for optimal processing.');
        header('Location: ' . APP_BASE . '/application-ai-process.php');
        exit;
    }
}

render_header('AI-Powered Application');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">AI-Powered Passport Application</h3>
          <div class="text-muted small">Intelligent form assistance with real-time validation</div>
        </div>
        <div>
          <div class="ai-status-indicator">
            <span class="ai-pulse"></span>
            <span class="ai-text">AI Active</span>
          </div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <strong>Please correct the following errors:</strong>
          <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" novalidate id="aiApplicationForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Full Name *</label>
              <input class="form-control" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" 
                     placeholder="Enter your full legal name" autocomplete="name" required />
              <div class="ai-field-status" id="name-status"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">National ID Number *</label>
              <input class="form-control" name="national_id" value="<?= e($_POST['national_id'] ?? '') ?>" 
                     placeholder="Government-issued ID number" autocomplete="off" required />
              <div class="ai-field-status" id="id-status"></div>
            </div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Date of Birth *</label>
              <input class="form-control" type="date" name="dob" value="<?= e($_POST['dob'] ?? '') ?>" 
                     max="<?= date('Y-m-d', strtotime('-18 years')) ?>" required />
              <div class="ai-field-status" id="dob-status"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Gender *</label>
              <select class="form-select" name="gender" required>
                <option value="">Select gender</option>
                <option value="Male" <?= (($_POST['gender'] ?? '') === 'Male' ? 'selected' : '') ?>>Male</option>
                <option value="Female" <?= (($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= (($_POST['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
              </select>
              <div class="ai-field-status" id="gender-status"></div>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Address *</label>
          <input class="form-control" name="address" value="<?= e($_POST['address'] ?? '') ?>" 
                 placeholder="Current residential address" autocomplete="street-address" required />
          <div class="ai-field-status" id="address-status"></div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Phone Number *</label>
              <input class="form-control" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" 
                     placeholder="Include country code" autocomplete="tel" required />
              <div class="ai-field-status" id="phone-status"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Email Address *</label>
              <input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" 
                     placeholder="Active email for notifications" autocomplete="email" required />
              <div class="ai-field-status" id="email-status"></div>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Passport Type *</label>
          <select class="form-select" name="passport_type" required>
            <option value="Normal" <?= (($_POST['passport_type'] ?? '') === 'Normal' ? 'selected' : '' ?>>Normal Processing (7-14 days)</option>
            <option value="Express" <?= (($_POST['passport_type'] ?? '') === 'Express' ? 'selected' : '' ?>>Express Processing (3-5 days)</option>
          </select>
          <div class="ai-field-status" id="type-status"></div>
        </div>

        <div class="ai-suggestions">
          <h6 class="mb-3">AI Recommendations</h6>
          <div class="row g-2">
            <div class="col-md-6">
              <div class="ai-suggestion-card">
                <div class="ai-suggestion-icon">📋</div>
                <div class="ai-suggestion-text">
                  <strong>Document Checklist</strong>
                  <small>Ensure you have: Birth Certificate, ID Card, Photos</small>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="ai-suggestion-card">
                <div class="ai-suggestion-icon">⚡</div>
                <div class="ai-suggestion-text">
                  <strong>Express Processing</strong>
                  <small>Consider if you need passport urgently</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-grid gap-2 mt-4">
          <button class="btn btn-primary" type="submit">
            <span class="ai-icon">🤖</span>
            Submit with AI Review
          </button>
          <a href="<?= e(APP_BASE) ?>/application.php" class="btn btn-outline-primary">Standard Form</a>
        </div>
      </form>

      <div class="ai-features-info">
        <h6 class="mb-3">AI Features Active</h6>
        <div class="row g-2">
          <div class="col-md-4">
            <div class="ai-feature">
              <div class="ai-feature-icon">🔍</div>
              <div class="ai-feature-text">Real-time Validation</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="ai-feature">
              <div class="ai-feature-icon">💡</div>
              <div class="ai-feature-text">Smart Suggestions</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="ai-feature">
              <div class="ai-feature-icon">📊</div>
              <div class="ai-feature-text">Error Prevention</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- AI Assistant -->
<script src="<?= APP_BASE ?>/js/ai-assistant.js"></script>
<link rel="stylesheet" href="<?= APP_BASE ?>/css/ai-assistant.css">

<style>
/* AI Application Page Styles */
.ai-status-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(0, 123, 255, 0.1);
    padding: 8px 12px;
    border-radius: 20px;
    margin-bottom: 20px;
}

.ai-pulse {
    width: 10px;
    height: 10px;
    background: #28a745;
    border-radius: 50%;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.ai-text {
    font-size: 12px;
    font-weight: bold;
    color: #28a745;
}

.ai-field-status {
    margin-top: 5px;
    font-size: 11px;
    min-height: 16px;
}

.ai-suggestions {
    background: rgba(0, 123, 255, 0.05);
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.ai-suggestion-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.1);
}

.ai-suggestion-icon {
    font-size: 24px;
    margin-bottom: 8px;
}

.ai-suggestion-text strong {
    color: #007bff;
}

.ai-features-info {
    background: rgba(0, 123, 255, 0.05);
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.ai-feature {
    text-align: center;
    padding: 10px;
}

.ai-feature-icon {
    font-size: 20px;
    margin-bottom: 5px;
}

.ai-feature-text {
    font-size: 12px;
    color: #6c757d;
}
</style>

<?php render_footer(); ?>
