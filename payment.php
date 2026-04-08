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
$paymentData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $application_id = (int)($_POST['application_id'] ?? 0);
    $payment_type = (string)($_POST['payment_type'] ?? 'standard');
    $payment_method = (string)($_POST['payment_method'] ?? 'mobile_money');
    $subsidy_type = (string)($_POST['subsidy_type'] ?? 'none');
    $subsidy_document = $_FILES['subsidy_document'] ?? null;
    $urgency = (string)($_POST['urgency'] ?? 'normal');
    $applicant_age = (int)($_POST['applicant_age'] ?? 18);
    $disability_verified = isset($_POST['disability_verified']);
    
    // Validate application exists
    if ($application_id > 0) {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, application_number, full_name, email, passport_type FROM applications WHERE id = ?');
        $stmt->execute([$application_id]);
        $application = $stmt->fetch();
        
        if (!$application) {
            $errors[] = 'Invalid application ID.';
        } else {
            $paymentData['application'] = $application;
        }
    } else {
        $errors[] = 'Application ID is required.';
    }
    
    // Validate payment type
    $valid_payment_types = ['standard', 'urgent', 'express'];
    if (!in_array($payment_type, $valid_payment_types)) {
        $errors[] = 'Invalid payment type selected.';
    }
    
    // Validate payment method
    $valid_payment_methods = ['mobile_money', 'credit_card', 'debit_card', 'cash', 'government_subsidy'];
    if (!in_array($payment_method, $valid_payment_methods)) {
        $errors[] = 'Invalid payment method selected.';
    }
    
    // Validate subsidy
    if ($subsidy_type !== 'none') {
        if ($subsidy_type === 'disability' && !$disability_verified) {
            $errors[] = 'Disability verification is required for disability subsidy.';
        }
        
        if ($subsidy_type === 'minor' && $applicant_age >= 18) {
            $errors[] = 'Applicant must be under 18 years for minor subsidy.';
        }
        
        if ($subsidy_type === 'elderly' && $applicant_age < 60) {
            $errors[] = 'Applicant must be 60 years or older for elderly subsidy.';
        }
        
        // Handle subsidy document upload
        if (in_array($subsidy_type, ['disability', 'minor', 'elderly']) && !$subsidy_document) {
            $errors[] = 'Supporting document is required for subsidy verification.';
        } elseif ($subsidy_document) {
            $file_ext = strtolower(pathinfo($subsidy_document['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($file_ext, $allowed_exts)) {
                $errors[] = 'Invalid document format. Only PDF, JPG, JPEG, and PNG allowed.';
            } elseif ($subsidy_document['size'] > 5 * 1024 * 1024) { // 5MB max
                $errors[] = 'Document size must not exceed 5MB.';
            }
        }
    }
    
    // Calculate payment amount
    $base_fee = 100; // Base fee in GHS
    $payment_amount = calculatePaymentAmount($base_fee, $payment_type, $urgency, $subsidy_type, $applicant_age);
    
    if (empty($errors)) {
        // Store payment record
        $pdo = db();
        $transaction_id = generateTransactionId();
        
        $stmt = $pdo->prepare('
            INSERT INTO payments 
            (transaction_id, application_id, payment_type, payment_method, base_fee, subsidy_amount, final_amount, 
             urgency, subsidy_type, applicant_age, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        
        $stmt->execute([
            $transaction_id,
            $application_id,
            $payment_type,
            $payment_method,
            $base_fee,
            $payment_amount['subsidy_amount'],
            $payment_amount['final_amount'],
            $urgency,
            $subsidy_type,
            $applicant_age,
            'pending'
        ]);
        
        // Store subsidy document if uploaded
        if ($subsidy_document && $subsidy_document['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/subsidies/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $document_name = $transaction_id . '_' . basename($subsidy_document['name']);
            move_uploaded_file($subsidy_document['tmp_name'], $upload_dir . $document_name);
            
            $stmt = $pdo->prepare('UPDATE payments SET subsidy_document_path = ? WHERE transaction_id = ?');
            $stmt->execute([$document_name, $transaction_id]);
        }
        
        $_SESSION['payment_data'] = [
            'transaction_id' => $transaction_id,
            'payment_amount' => $payment_amount,
            'payment_details' => $payment_amount['details']
        ];
        
        header('Location: ' . APP_BASE . '/payment-process.php');
        exit;
    }
}

function calculatePaymentAmount(float $baseFee, string $paymentType, string $urgency, string $subsidyType, int $applicantAge): array {
    $amount = $baseFee;
    $subsidy_amount = 0;
    $details = [];
    
    // Apply urgency multiplier
    $urgency_multiplier = match($urgency) {
        'urgent' => 1.5,
        'express' => 1.3,
        'normal' => 1.0
    };
    
    $amount *= $urgency_multiplier[$urgency];
    $details[] = "Base Fee: GHS {$baseFee}";
    $details[] = "Urgency: " . ucfirst($urgency) . " (x" . $urgency_multiplier[$urgency] . ")";
    
    // Apply subsidy
    $subsidy_percentage = 0;
    switch ($subsidyType) {
        case 'disability':
            $subsidy_percentage = 1.0; // 100% subsidy
            $subsidy_amount = $amount;
            $amount = 0;
            $details[] = "Disability Subsidy: 100%";
            break;
            
        case 'minor':
            if ($applicant_age < 18) {
                $subsidy_percentage = 0.5; // 50% subsidy
                $subsidy_amount = $amount * 0.5;
                $amount = $amount * 0.5;
                $details[] = "Minor Subsidy: 50%";
            }
            break;
            
        case 'elderly':
            if ($applicant_age >= 60) {
                $subsidy_percentage = 0.3; // 30% subsidy
                $subsidy_amount = $amount * 0.3;
                $amount = $amount * 0.7;
                $details[] = "Elderly Subsidy: 30%";
            }
            break;
            
        case 'government':
            $subsidy_percentage = 0.8; // 80% subsidy
            $subsidy_amount = $amount * 0.8;
            $amount = $amount * 0.2;
            $details[] = "Government Subsidy: 80%";
            break;
    }
    
    if ($subsidy_percentage > 0) {
        $details[] = "Subsidy Amount: GHS {$subsidy_amount}";
        $details[] = "You Pay: GHS {$amount}";
    } else {
        $details[] = "Total Amount: GHS {$amount}";
    }
    
    return [
        'final_amount' => round($amount, 2),
        'subsidy_amount' => round($subsidy_amount, 2),
        'details' => $details
    ];
}

function generateTransactionId(): string {
    return 'PAY' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 8));
}

render_header('Passport Payment');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Passport Payment</h3>
          <div class="text-muted small">Secure payment processing with multiple payment options</div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <strong>Payment Errors:</strong>
          <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
              <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <!-- Application Selection -->
        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Application Number *</label>
              <input class="form-control" type="text" name="application_id" placeholder="Enter your application number" required />
              <div class="form-text">Enter your 6-digit application number</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Applicant Age *</label>
              <input class="form-control" type="number" name="applicant_age" min="0" max="120" value="<?= e($_POST['applicant_age'] ?? '') ?>" required />
              <div class="form-text">Required for subsidy calculation</div>
            </div>
          </div>
        </div>

        <!-- Payment Type Selection -->
        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Payment Type *</label>
              <select class="form-select" name="payment_type" onchange="updatePaymentDisplay()" required>
                <option value="">Select payment type</option>
                <option value="standard" <?= (($_POST['payment_type'] ?? '') === 'standard' ? 'selected' : '') ?>>Standard Processing</option>
                <option value="urgent" <?= (($_POST['payment_type'] ?? '') === 'urgent' ? 'selected' : '') ?>>Urgent Processing</option>
                <option value="express" <?= (($_POST['payment_type'] ?? '') === 'express' ? 'selected' : '') ?>>Express Processing</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Urgency Level *</label>
              <select class="form-select" name="urgency" onchange="updatePaymentDisplay()" required>
                <option value="normal" <?= (($_POST['urgency'] ?? '') === 'normal' ? 'selected' : '') ?>>Normal</option>
                <option value="urgent" <?= (($_POST['urgency'] ?? '') === 'urgent' ? 'selected' : '') ?>>Urgent</option>
                <option value="express" <?= (($_POST['urgency'] ?? '') === 'express' ? 'selected' : '') ?>>Express</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Payment Method Selection -->
        <div class="mb-3">
          <label class="form-label">Payment Method *</label>
          <div class="payment-methods">
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="mobile_money" id="mobile_money" <?= (($_POST['payment_method'] ?? '') === 'mobile_money' ? 'checked' : '') ?> required>
              <label for="mobile_money" class="payment-method-label">
                <div class="payment-icon">📱</div>
                <div class="payment-info">
                  <strong>Mobile Money</strong>
                  <small>MTN, Vodafone, AirtelTigo</small>
                </div>
              </label>
            </div>
            
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="credit_card" id="credit_card" <?= (($_POST['payment_method'] ?? '') === 'credit_card' ? 'checked' : '') ?> required>
              <label for="credit_card" class="payment-method-label">
                <div class="payment-icon">💳</div>
                <div class="payment-info">
                  <strong>Credit/Debit Card</strong>
                  <small>Visa, Mastercard, UnionPay</small>
                </div>
              </label>
            </div>
            
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="cash" id="cash" <?= (($_POST['payment_method'] ?? '') === 'cash' ? 'checked' : '') ?> required>
              <label for="cash" class="payment-method-label">
                <div class="payment-icon">💵</div>
                <div class="payment-info">
                  <strong>Cash</strong>
                  <small>Pay at passport office</small>
                </div>
              </label>
            </div>
            
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="government_subsidy" id="government_subsidy" <?= (($_POST['payment_method'] ?? '') === 'government_subsidy' ? 'checked' : '') ?> required>
              <label for="government_subsidy" class="payment-method-label">
                <div class="payment-icon">🏛️</div>
                <div class="payment-info">
                  <strong>Government Subsidy</strong>
                  <small>For eligible citizens only</small>
                </div>
              </label>
            </div>
          </div>
        </div>

        <!-- Subsidy Options -->
        <div class="mb-3">
          <label class="form-label">Subsidy Options</label>
          <select class="form-select" name="subsidy_type" onchange="updateSubsidyDisplay()" required>
            <option value="none" <?= (($_POST['subsidy_type'] ?? '') === 'none' ? 'selected' : '') ?>>No Subsidy</option>
            <option value="disability" <?= (($_POST['subsidy_type'] ?? '') === 'disability' ? 'selected' : '') ?>>Disability Subsidy (100%)</option>
            <option value="minor" <?= (($_POST['subsidy_type'] ?? '') === 'minor' ? 'selected' : '') ?>>Minor Subsidy (50%)</option>
            <option value="elderly" <?= (($_POST['subsidy_type'] ?? '') === 'elderly' ? 'selected' : '') ?>>Elderly Subsidy (30%)</option>
            <option value="government" <?= (($_POST['subsidy_type'] ?? '') === 'government' ? 'selected' : '') ?>>Government Subsidy (80%)</option>
          </select>
        </div>

        <!-- Subsidy Document Upload -->
        <div class="mb-3" id="subsidy_document_section" style="display: none;">
          <label class="form-label">Supporting Document</label>
          <input class="form-control" type="file" name="subsidy_document" accept=".pdf,.jpg,.jpeg,.png" />
          <div class="form-text">Upload medical/disability certificate, birth certificate, or other supporting documents</div>
          <div class="form-text">Allowed formats: PDF, JPG, JPEG, PNG (Max 5MB)</div>
        </div>

        <!-- Payment Amount Display -->
        <div class="payment-amount-display">
          <h5 class="mb-3">Payment Breakdown</h5>
          <div class="amount-details" id="payment_details">
            <div class="amount-item">
              <span class="amount-label">Base Fee:</span>
              <span class="amount-value">GHS 100.00</span>
            </div>
            <div class="amount-item">
              <span class="amount-label">Urgency Multiplier:</span>
              <span class="amount-value" id="urgency_multiplier">x1.0</span>
            </div>
            <div class="amount-item">
              <span class="amount-label">Subsidy:</span>
              <span class="amount-value" id="subsidy_amount">GHS 0.00</span>
            </div>
            <div class="amount-item total">
              <span class="amount-label">Total Amount:</span>
              <span class="amount-value" id="total_amount">GHS 100.00</span>
            </div>
          </div>
        </div>

        <div class="text-center mt-4">
          <button class="btn btn-primary btn-lg" type="submit">
            <span class="payment-icon">💳</span>
            Proceed to Payment
          </button>
        </div>
      </form>

      <div class="mt-4">
        <h5 class="mb-3">Payment Information</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="info-card">
              <div class="info-icon">⏰</div>
              <div class="info-content">
                <h6>Processing Times</h6>
                <ul class="info-list">
                  <li>Standard: 7-14 working days</li>
                  <li>Urgent: 3-5 working days</li>
                  <li>Express: 24-48 hours</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-card">
              <div class="info-icon">💰</div>
              <div class="info-content">
                <h6>Fee Structure</h6>
                <ul class="info-list">
                  <li>Base Fee: GHS 100</li>
                  <li>Urgent: +50% (GHS 150)</li>
                  <li>Express: +30% (GHS 130)</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4">
        <a href="<?= e(APP_BASE) ?>/tracking.php" class="btn btn-outline-primary">
          ← Back to Tracking
        </a>
      </div>
    </div>
  </div>
</div>

<script>
function updatePaymentDisplay() {
    const paymentType = document.querySelector('select[name="payment_type"]').value;
    const urgency = document.querySelector('select[name="urgency"]').value;
    
    // Update urgency multiplier display
    const multipliers = {
        'normal': { 'standard': 'x1.0', 'urgent': 'x1.0', 'express': 'x1.0' },
        'urgent': { 'standard': 'x1.5', 'urgent': 'x1.5', 'express': 'x1.5' },
        'express': { 'standard': 'x1.3', 'urgent': 'x1.3', 'express': 'x1.3' }
    };
    
    const multiplierDisplay = multipliers[urgency] || multipliers['normal'];
    document.getElementById('urgency_multiplier').textContent = multiplierDisplay[paymentType];
}

function updateSubsidyDisplay() {
    const subsidyType = document.querySelector('select[name="subsidy_type"]').value;
    const documentSection = document.getElementById('subsidy_document_section');
    const disabilityCheckbox = document.querySelector('input[name="disability_verified"]');
    
    // Show/hide document upload based on subsidy type
    if (subsidyType === 'disability') {
        documentSection.style.display = 'block';
        if (!disabilityCheckbox) {
            // Add disability verification checkbox
            const checkboxDiv = document.createElement('div');
            checkboxDiv.className = 'mb-3';
            checkboxDiv.innerHTML = `
                <label class="form-label">
                    <input type="checkbox" name="disability_verified" required>
                    I verify that I have a legitimate disability
                </label>
            `;
            documentSection.parentNode.insertBefore(checkboxDiv, documentSection);
        }
    } else {
        documentSection.style.display = 'none';
    }
    
    // Calculate and display payment amount
    calculatePaymentAmount();
}

function calculatePaymentAmount() {
    const baseFee = 100;
    const paymentType = document.querySelector('select[name="payment_type"]').value || 'standard';
    const urgency = document.querySelector('select[name="urgency"]').value || 'normal';
    const subsidyType = document.querySelector('select[name="subsidy_type"]').value || 'none';
    const applicantAge = parseInt(document.querySelector('input[name="applicant_age"]').value || '18');
    
    // Calculate amounts
    let amount = baseFee;
    let subsidyAmount = 0;
    let details = [];
    
    // Apply urgency multiplier
    const urgencyMultiplier = {
        'normal': 1.0,
        'urgent': 1.5,
        'express': 1.3
    };
    
    amount *= urgencyMultiplier[urgency];
    details.push(`Base Fee: GHS ${baseFee}`);
    details.push(`Urgency: ${urgency} (x${urgencyMultiplier[urgency]})`);
    
    // Apply subsidy
    switch (subsidyType) {
        case 'disability':
            subsidyAmount = amount;
            amount = 0;
            details.push('Disability Subsidy: 100%');
            break;
        case 'minor':
            if (applicantAge < 18) {
                subsidyAmount = amount * 0.5;
                amount = amount * 0.5;
                details.push('Minor Subsidy: 50%');
            }
            break;
        case 'elderly':
            if (applicantAge >= 60) {
                subsidyAmount = amount * 0.3;
                amount = amount * 0.7;
                details.push('Elderly Subsidy: 30%');
            }
            break;
        case 'government':
            subsidyAmount = amount * 0.8;
            amount = amount * 0.2;
            details.push('Government Subsidy: 80%');
            break;
    }
    
    if (subsidyAmount > 0) {
        details.push(`Subsidy Amount: GHS ${subsidyAmount.toFixed(2)}`);
        details.push(`You Pay: GHS ${amount.toFixed(2)}`);
    } else {
        details.push(`Total Amount: GHS ${amount.toFixed(2)}`);
    }
    
    // Update display
    const detailsDiv = document.getElementById('payment_details');
    if (detailsDiv) {
        detailsDiv.innerHTML = details.map(detail => 
            `<div class="amount-item">
                <span class="amount-label">${detail.split(':')[0]}:</span>
                <span class="amount-value">${detail.split(':')[1]}</span>
            </div>`
        ).join('');
    }
}

// Initialize payment calculation on page load
document.addEventListener('DOMContentLoaded', () => {
    updatePaymentDisplay();
    updateSubsidyDisplay();
});
</script>

<style>
/* Payment Page Styles */
.payment-methods {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.payment-method-option {
    position: relative;
}

.payment-method-option input[type="radio"] {
    position: absolute;
    opacity: 0;
}

.payment-method-label {
    display: flex;
    align-items: center;
    padding: 15px;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.payment-method-option input[type="radio"]:checked + .payment-method-label {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.1);
}

.payment-method-label:hover {
    border-color: #007bff;
}

.payment-icon {
    font-size: 2rem;
    margin-right: 12px;
}

.payment-info {
    flex: 1;
}

.payment-info strong {
    color: #212529;
    display: block;
    margin-bottom: 4px;
}

.payment-info small {
    color: #6c757d;
}

.payment-amount-display {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.amount-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.amount-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 6px;
    text-align: center;
}

.amount-label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.amount-value {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.amount-item.total {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
}

.amount-item.total .amount-label,
.amount-item.total .amount-value {
    color: white;
}

.info-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border-left: 3px solid #007bff;
}

.info-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.info-content h6 {
    color: #007bff;
    margin-bottom: 10px;
}

.info-list {
    list-style: none;
    padding: 0;
}

.info-list li {
    margin-bottom: 5px;
    padding-left: 20px;
    position: relative;
}

.info-list li::before {
    content: "•";
    position: absolute;
    left: 0;
    color: #007bff;
    font-weight: bold;
}

/* Responsive */
@media (max-width: 768px) {
    .payment-methods {
        grid-template-columns: 1fr;
    }
    
    .amount-details {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
