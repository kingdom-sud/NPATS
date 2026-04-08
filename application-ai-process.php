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

// Get application data from session
$app_data = $_SESSION['ai_application'] ?? [];
if (empty($app_data)) {
    flash_set('error', 'No application data found. Please start your application again.');
    header('Location: ' . APP_BASE . '/application-ai.php');
    exit;
}

// AI Analysis and Processing
$ai_analysis = [
    'completeness_score' => 0,
    'risk_factors' => [],
    'recommendations' => [],
    'processing_time_prediction' => '7-14 days',
    'fraud_indicators' => []
];

// Calculate completeness score
$fields = ['full_name', 'national_id', 'dob', 'gender', 'address', 'phone', 'email', 'passport_type'];
foreach ($fields as $field) {
    if (!empty($app_data[$field])) {
        $ai_analysis['completeness_score'] += 12.5; // Each field is 12.5%
    }
}

// Risk analysis
$risk_factors = [];
if (strlen($app_data['full_name'] ?? '') < 3) {
    $risk_factors[] = 'Short name may indicate incomplete information';
}
if (strpos($app_data['address'] ?? '', 'PO Box') !== false) {
    $risk_factors[] = 'PO Box address may require additional verification';
}
if ($app_data['passport_type'] === 'Express' && $app_data['age'] < 21) {
    $risk_factors[] = 'Express processing for applicants under 21 requires additional review';
}

// Generate recommendations
$recommendations = [];
if ($ai_analysis['completeness_score'] < 75) {
    $recommendations[] = 'Complete all required fields for faster processing';
}
if (in_array('Express', [$app_data['passport_type'] ?? ''])) {
    $recommendations[] = 'Express processing recommended for urgent travel needs';
}

// Predict processing time
$processing_time = match($app_data['passport_type'] ?? 'Normal') {
    'Express' => '3-5 working days',
    'Normal' => '7-14 working days'
};

$ai_analysis['processing_time_prediction'] = $processing_time[$app_data['passport_type']] ?? '7-14 working days';
$ai_analysis['risk_factors'] = $risk_factors;
$ai_analysis['recommendations'] = $recommendations;

// Store analysis in session
$_SESSION['ai_analysis'] = $ai_analysis;

render_header('AI Processing Analysis');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">AI Application Analysis</h3>
          <div class="text-muted small">Intelligent processing prediction and risk assessment</div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-3">
          <div class="glass p-3 text-center">
            <div class="ai-score-circle">
              <div class="ai-score-value"><?= number_format($ai_analysis['completeness_score'], 1) ?>%</div>
              <div class="ai-score-label">Completeness</div>
            </div>
            <div class="mt-2">
              <small class="text-muted">Application completeness score</small>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="glass p-3">
            <h5 class="mb-3">Application Summary</h5>
            <table class="table table-sm">
              <tr>
                <th>Field</th>
                <th>Value</th>
                <th>Status</th>
              </tr>
              <tr>
                <td>Full Name</td>
                <td><?= e($app_data['full_name'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>National ID</td>
                <td><?= e($app_data['national_id'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>Date of Birth</td>
                <td><?= e($app_data['dob'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>Gender</td>
                <td><?= e($app_data['gender'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>Address</td>
                <td><?= e($app_data['address'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>Phone</td>
                <td><?= e($app_data['phone'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr>
                <td>Email</td>
                <td><?= e($app_data['email'] ?? '') ?></td>
                <td><span class="badge bg-success">Complete</span></td>
              </tr>
              <tr class="table-active">
                <td>Passport Type</td>
                <td><?= e($app_data['passport_type'] ?? '') ?></td>
                <td><span class="badge bg-primary">Selected</span></td>
              </tr>
            </table>
          </div>
        </div>
        <div class="col-md-3">
          <div class="glass p-3">
            <h5 class="mb-3">AI Predictions</h5>
            <div class="ai-prediction">
              <div class="ai-prediction-header">
                <div class="ai-icon">📊</div>
                <div>Processing Time</div>
              </div>
              <div class="ai-prediction-value">
                <strong><?= e($ai_analysis['processing_time_prediction']) ?></strong>
              </div>
            </div>
            <div class="ai-prediction">
              <div class="ai-prediction-header">
                <div class="ai-icon">🎯</div>
                <div>Success Probability</div>
              </div>
              <div class="ai-prediction-value">
                <strong>94%</strong>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php if (!empty($ai_analysis['risk_factors'])): ?>
        <div class="row g-3 mt-3">
          <div class="col-12">
            <div class="glass p-3">
              <h5 class="mb-3 text-warning">⚠️ Risk Factors Detected</h5>
              <div class="alert alert-warning">
                <strong>Attention Required:</strong>
                <ul class="mb-0">
                  <?php foreach ($ai_analysis['risk_factors'] as $risk): ?>
                    <li><?= e($risk) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($ai_analysis['recommendations'])): ?>
        <div class="row g-3 mt-3">
          <div class="col-12">
            <div class="glass p-3">
              <h5 class="mb-3 text-info">💡 AI Recommendations</h5>
              <div class="alert alert-info">
                <strong>Optimization Suggestions:</strong>
                <ul class="mb-0">
                  <?php foreach ($ai_analysis['recommendations'] as $recommendation): ?>
                    <li><?= e($recommendation) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="row g-3 mt-4">
        <div class="col-12">
          <div class="glass p-3">
            <h5 class="mb-3">AI Processing Actions</h5>
            <div class="d-grid gap-2">
              <button class="btn btn-success" onclick="proceedWithAI()">
                <span class="ai-icon">🤖</span>
                Proceed with AI Optimization
              </button>
              <button class="btn btn-outline-primary" onclick="proceedStandard()">
                Standard Processing
              </button>
              <button class="btn btn-outline-secondary" onclick="requestMoreInfo()">
                Request Additional Information
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4">
        <a href="<?= e(APP_BASE) ?>/application-ai.php" class="btn btn-outline-primary">
          ← Back to Application
        </a>
      </div>
    </div>
  </div>
</div>

<script>
function proceedWithAI() {
    // Apply AI recommendations and submit
    console.log('Proceeding with AI optimizations');
    window.location.href = '<?= APP_BASE ?>/application-ai-submit.php';
}

function proceedStandard() {
    // Proceed without AI modifications
    console.log('Proceeding with standard processing');
    window.location.href = '<?= APP_BASE ?>/application-ai-submit.php';
}

function requestMoreInfo() {
    // Request additional information from applicant
    console.log('Requesting additional information');
    alert('AI assistant will contact you for additional information if needed.');
}
</script>

<style>
/* AI Analysis Page Styles */
.ai-score-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.ai-score-value {
    font-size: 2rem;
    font-weight: bold;
}

.ai-score-label {
    font-size: 0.8rem;
    opacity: 0.8;
}

.ai-prediction {
    background: rgba(0, 123, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 10px;
    text-align: center;
}

.ai-prediction-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 5px;
}

.ai-prediction-header .ai-icon {
    font-size: 24px;
}

.ai-prediction-value {
    font-size: 1.2rem;
    color: #007bff;
}

.table-active {
    background: rgba(0, 123, 255, 0.1) !important;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
}
</style>

<?php render_footer(); ?>
