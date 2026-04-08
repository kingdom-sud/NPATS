<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/payment-fraud-detection.php';
require_once __DIR__ . '/includes/payment-escrow.php';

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
    $use_escrow = isset($_POST['use_escrow']);
    $digital_wallet = (string)($_POST['digital_wallet'] ?? '');
    $installment_plan = (string)($_POST['installment_plan'] ?? 'full');
    $currency = (string)($_POST['currency'] ?? 'GHS');
    $voucher_code = (string)($_POST['voucher_code'] ?? '');
    $corporate_code = (string)($_POST['corporate_code'] ?? '');
    
    // Fraud detection
    $fraud_detector = new PaymentFraudDetection();
    $fraud_analysis = $fraud_detector->analyzePayment([
        'email' => $_POST['email'] ?? '',
        'amount' => (float)($_POST['amount'] ?? 0),
        'payment_method' => $payment_method,
        'transaction_id' => generateTransactionId()
    ]);
    
    // Check if payment should be blocked
    if ($fraud_analysis['should_block']) {
        $errors[] = 'Payment blocked due to suspicious activity. Please contact support.';
    }
    
    // Validate application exists
    if ($application_id > 0 && empty($errors)) {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, application_number, full_name, email, passport_type FROM applications WHERE id = ?');
        $stmt->execute([$application_id]);
        $application = $stmt->fetch();
        
        if (!$application) {
            $errors[] = 'Invalid application ID.';
        } else {
            $paymentData['application'] = $application;
        }
    }
    
    // Validate escrow for urgent payments
    if ($urgency === 'urgent' && $use_escrow) {
        $escrow_system = new PaymentEscrow();
        $escrow_result = $escrow_system->createEscrow([
            'transaction_id' => generateTransactionId(),
            'application_id' => $application_id,
            'amount' => (float)($_POST['amount'] ?? 0),
            'payment_method' => $payment_method,
            'urgency' => $urgency,
            'email' => $_POST['email'] ?? ''
        ]);
        
        if ($escrow_result['success']) {
            $_SESSION['escrow_data'] = $escrow_result;
            header('Location: ' . APP_BASE . '/payment-escrow-status.php');
            exit;
        } else {
            $errors[] = $escrow_result['message'];
        }
    }
    
    // Calculate payment amount with all factors
    if (empty($errors)) {
        $base_fee = 100; // Base fee in GHS
        $payment_amount = calculateEnhancedPaymentAmount($base_fee, $payment_type, $urgency, $subsidy_type, $applicant_age, $installment_plan, $voucher_code, $corporate_code);
        
        // Store payment record
        $pdo = db();
        $transaction_id = generateTransactionId();
        
        $stmt = $pdo->prepare('
            INSERT INTO payments 
            (transaction_id, application_id, payment_type, payment_method, base_fee, subsidy_amount, final_amount, 
             urgency, subsidy_type, applicant_age, status, created_at, currency, installment_plan, 
             voucher_code, corporate_code, digital_wallet, fraud_analysis)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $fraud_analysis_json = json_encode($fraud_analysis);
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
            'pending',
            date('Y-m-d H:i:s'),
            $currency,
            $installment_plan,
            $voucher_code,
            $corporate_code,
            $digital_wallet,
            $fraud_analysis_json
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
            'payment_details' => $payment_amount['details'],
            'fraud_analysis' => $fraud_analysis
        ];
        
        header('Location: ' . APP_BASE . '/payment-process-enhanced.php');
        exit;
    }
}

function calculateEnhancedPaymentAmount(float $baseFee, string $paymentType, string $urgency, string $subsidyType, int $applicantAge, string $installmentPlan, string $voucherCode, string $corporateCode): array {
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
            if ($applicantAge < 18) {
                $subsidy_percentage = 0.5; // 50% subsidy
                $subsidy_amount = $amount * 0.5;
                $amount = $amount * 0.5;
                $details[] = "Minor Subsidy: 50%";
            }
            break;
            
        case 'elderly':
            if ($applicantAge >= 60) {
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
    
    // Apply voucher discount
    if ($voucher_code) {
        $voucher_discount = applyVoucherDiscount($voucher_code, $amount);
        if ($voucher_discount['valid']) {
            $amount = $voucher_discount['amount'];
            $details[] = "Voucher Discount: GHS {$voucher_discount['discount']}";
        }
    }
    
    // Apply corporate discount
    if ($corporate_code) {
        $corporate_discount = applyCorporateDiscount($corporate_code, $amount);
        if ($corporate_discount['valid']) {
            $amount = $corporate_discount['amount'];
            $details[] = "Corporate Discount: GHS {$corporate_discount['discount']}";
        }
    }
    
    // Apply installment plan
    if ($installmentPlan !== 'full') {
        $installment_info = calculateInstallmentPlan($amount, $installmentPlan);
        $details[] = "Installment Plan: {$installment_info['plan']} - {$installment_info['monthly_payment']}/month";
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

function applyVoucherDiscount(string $voucherCode, float $amount): array {
    // Simulate voucher validation
    $valid_vouchers = [
        'PASSPORT10' => ['discount' => 10, 'percentage' => 0.1],
        'STUDENT20' => ['discount' => 20, 'percentage' => 0.2],
        'SENIOR15' => ['discount' => 15, 'percentage' => 0.15]
    ];
    
    if (isset($valid_vouchers[$voucherCode])) {
        $voucher = $valid_vouchers[$voucherCode];
        return [
            'valid' => true,
            'discount' => $voucher['discount'],
            'amount' => $amount * (1 - $voucher['percentage'])
        ];
    }
    
    return ['valid' => false];
}

function applyCorporateDiscount(string $corporateCode, float $amount): array {
    // Simulate corporate validation
    $valid_corporate = [
        'CORP2024' => ['discount' => 25, 'percentage' => 0.25],
        'UNIV2024' => ['discount' => 30, 'percentage' => 0.3],
        'GOVT2024' => ['discount' => 50, 'percentage' => 0.5]
    ];
    
    if (isset($valid_corporate[$corporateCode])) {
        $corporate = $valid_corporate[$corporateCode];
        return [
            'valid' => true,
            'discount' => $corporate['discount'],
            'amount' => $amount * (1 - $corporate['percentage'])
        ];
    }
    
    return ['valid' => false];
}

function calculateInstallmentPlan(float $amount, string $plan): array {
    $plans = [
        '3_months' => ['months' => 3, 'interest_rate' => 0.05],
        '6_months' => ['months' => 6, 'interest_rate' => 0.08],
        '12_months' => ['months' => 12, 'interest_rate' => 0.12]
    ];
    
    if (isset($plans[$plan])) {
        $plan_info = $plans[$plan];
        $total_with_interest = $amount * (1 + $plan_info['interest_rate']);
        $monthly_payment = $total_with_interest / $plan_info['months'];
        
        return [
            'plan' => $plan,
            'months' => $plan_info['months'],
            'monthly_payment' => round($monthly_payment, 2),
            'total_amount' => round($total_with_interest, 2)
        ];
    }
    
    return ['plan' => 'full', 'monthly_payment' => $amount];
}

function generateTransactionId(): string {
    return 'PAY' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 8));
}

render_header('Enhanced Payment System');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Enhanced Payment System</h3>
          <div class="text-muted small">Advanced payment options with fraud detection and escrow</div>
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
              <label class="form-label">Applicant Email *</label>
              <input class="form-control" type="email" name="email" placeholder="Enter your email address" required />
              <div class="form-text">For fraud detection and notifications</div>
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
                <option value="standard" <?= (($_POST['payment_type'] ?? '') === 'standard' ? 'selected' : '' ?>>Standard Processing</option>
                <option value="urgent" <?= (($_POST['payment_type'] ?? '') === 'urgent' ? 'selected' : '' ?>>Urgent Processing</option>
                <option value="express" <?= (($_POST['payment_type'] ?? '') === 'express' ? 'selected' : '' ?>>Express Processing</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Urgency Level *</label>
              <select class="form-select" name="urgency" onchange="updatePaymentDisplay()" required>
                <option value="normal" <?= (($_POST['urgency'] ?? '') === 'normal' ? 'selected' : '' ?>>Normal</option>
                <option value="urgent" <?= (($_POST['urgency'] ?? '') === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                <option value="express" <?= (($_POST['urgency'] ?? '') === 'express' ? 'selected' : '' ?>>Express</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Currency Selection -->
        <div class="mb-3">
          <label class="form-label">Currency *</label>
          <select class="form-select" name="currency" required>
            <option value="GHS" <?= (($_POST['currency'] ?? '') === 'GHS' ? 'selected' : '' ?>>GHS - Ghana Cedi</option>
            <option value="USD" <?= (($_POST['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD - US Dollar</option>
            <option value="EUR" <?= (($_POST['currency'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR - Euro</option>
            <option value="GBP" <?= (($_POST['currency'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP - British Pound</option>
          </select>
        </div>

        <!-- Digital Wallet Integration -->
        <div class="mb-3">
          <label class="form-label">Digital Wallet</label>
          <div class="wallet-options">
            <div class="wallet-option">
              <input type="radio" name="digital_wallet" value="none" id="wallet_none" <?= (($_POST['digital_wallet'] ?? '') === 'none' ? 'checked' : '' ?> required>
              <label for="wallet_none" class="wallet-label">
                <div class="wallet-icon">💳</div>
                <div class="wallet-info">
                  <strong>No Wallet</strong>
                  <small>Pay directly</small>
                </div>
              </label>
            </div>
            <div class="wallet-option">
              <input type="radio" name="digital_wallet" value="momo" id="wallet_momo" <?= (($_POST['digital_wallet'] ?? '') === 'momo' ? 'checked' : '' ?> required>
              <label for="wallet_momo" class="wallet-label">
                <div class="wallet-icon">📱</div>
                <div class="wallet-info">
                  <strong>Mobile Money</strong>
                  <small>Preload funds</small>
                </div>
              </label>
            </div>
            <div class="wallet-option">
              <input type="radio" name="digital_wallet" value="crypto" id="wallet_crypto" <?= (($_POST['digital_wallet'] ?? '') === 'crypto' ? 'checked' : '' ?> required>
              <label for="wallet_crypto" class="wallet-label">
                <div class="wallet-icon">₿</div>
                <div class="wallet-info">
                  <strong>Crypto Wallet</strong>
                  <small>Bitcoin, Ethereum</small>
                </div>
              </label>
            </div>
          </div>
        </div>

        <!-- Installment Plans -->
        <div class="mb-3">
          <label class="form-label">Installment Plan</label>
          <select class="form-select" name="installment_plan" onchange="updateInstallmentDisplay()" required>
            <option value="full" <?= (($_POST['installment_plan'] ?? '') === 'full' ? 'selected' : '' ?>>Pay in Full</option>
            <option value="3_months" <?= (($_POST['installment_plan'] ?? '') === '3_months' ? 'selected' : '' ?>>3 Months (5% interest)</option>
            <option value="6_months" <?= (($_POST['installment_plan'] ?? '') === '6_months' ? 'selected' : '' ?>>6 Months (8% interest)</option>
            <option value="12_months" <?= (($_POST['installment_plan'] ?? '') === '12_months' ? 'selected' : '' ?>>12 Months (12% interest)</option>
          </select>
        </div>

        <!-- Voucher and Corporate Codes -->
        <div class="row g-3">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Voucher Code</label>
              <input class="form-control" type="text" name="voucher_code" placeholder="Enter voucher code" />
              <div class="form-text">Available: PASSPORT10, STUDENT20, SENIOR15</div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label">Corporate Code</label>
              <input class="form-control" type="text" name="corporate_code" placeholder="Enter corporate code" />
              <div class="form-text">Available: CORP2024, UNIV2024, GOVT2024</div>
            </div>
          </div>
        </div>

        <!-- Escrow Option for Urgent Payments -->
        <div class="mb-3" id="escrow_section" style="display: none;">
          <div class="escrow-option">
            <input type="checkbox" name="use_escrow" id="use_escrow" <?= (isset($_POST['use_escrow']) ? 'checked' : '') ?>>
            <label for="use_escrow" class="escrow-label">
              <div class="escrow-icon">🔒</div>
              <div class="escrow-info">
                <strong>Secure Escrow</strong>
                <small>Hold payment until application is approved</small>
              </div>
            </label>
          </div>
        </div>

        <!-- Payment Method Selection -->
        <div class="mb-3">
          <label class="form-label">Payment Method *</label>
          <div class="payment-methods">
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="mobile_money" id="mobile_money" <?= (($_POST['payment_method'] ?? '') === 'mobile_money' ? 'checked' : '' ?> required>
              <label for="mobile_money" class="payment-method-label">
                <div class="payment-icon">📱</div>
                <div class="payment-info">
                  <strong>Mobile Money</strong>
                  <small>MTN, Vodafone, AirtelTigo</small>
                </div>
              </label>
            </div>
            
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="credit_card" id="credit_card" <?= (($_POST['payment_method'] ?? '') === 'credit_card' ? 'checked' : '' ?> required>
              <label for="credit_card" class="payment-method-label">
                <div class="payment-icon">💳</div>
                <div class="payment-info">
                  <strong>Credit/Debit Card</strong>
                  <small>Visa, Mastercard, UnionPay</small>
                </div>
              </label>
            </div>
            
            <div class="payment-method-option">
              <input type="radio" name="payment_method" value="cash" id="cash" <?= (($_POST['payment_method'] ?? '') === 'cash' ? 'checked' : '' ?> required>
              <label for="cash" class="payment-method-label">
                <div class="payment-icon">💵</div>
                <div class="payment-info">
                  <strong>Cash</strong>
                  <small>Pay at passport office</small>
                </div>
              </label>
            </div>
          </div>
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
              <span class="amount-label">Voucher Discount:</span>
              <span class="amount-value" id="voucher_discount">GHS 0.00</span>
            </div>
            <div class="amount-item">
              <span class="amount-label">Corporate Discount:</span>
              <span class="amount-value" id="corporate_discount">GHS 0.00</span>
            </div>
            <div class="amount-item">
              <span class="amount-label">Installment:</span>
              <span class="amount-value" id="installment_info">Pay in Full</span>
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
    </div>
  </div>
</div>

<script>
function updatePaymentDisplay() {
    const paymentType = document.querySelector('select[name="payment_type"]').value;
    const urgency = document.querySelector('select[name="urgency"]').value;
    
    // Show/hide escrow option for urgent payments
    const escrowSection = document.getElementById('escrow_section');
    if (urgency === 'urgent') {
        escrowSection.style.display = 'block';
    } else {
        escrowSection.style.display = 'none';
    }
    
    updatePaymentCalculations();
}

function updateInstallmentDisplay() {
    updatePaymentCalculations();
}

function updatePaymentCalculations() {
    const baseFee = 100;
    const paymentType = document.querySelector('select[name="payment_type"]').value || 'standard';
    const urgency = document.querySelector('select[name="urgency"]').value || 'normal';
    const installmentPlan = document.querySelector('select[name="installment_plan"]').value || 'full';
    const voucherCode = document.querySelector('input[name="voucher_code"]').value;
    const corporateCode = document.querySelector('input[name="corporate_code"]').value;
    
    // Calculate amounts
    let amount = baseFee;
    const urgencyMultiplier = {
        'normal': 1.0,
        'urgent': 1.5,
        'express': 1.3
    };
    
    amount *= urgencyMultiplier[urgency];
    
    // Apply voucher discount
    let voucherDiscount = 0;
    if (voucherCode) {
        const vouchers = {
            'PASSPORT10': 10,
            'STUDENT20': 20,
            'SENIOR15': 15
        };
        if (vouchers[voucherCode]) {
            voucherDiscount = amount * (vouchers[voucherCode] / 100);
            amount -= voucherDiscount;
        }
    }
    
    // Apply corporate discount
    let corporateDiscount = 0;
    if (corporateCode) {
        const corporate = {
            'CORP2024': 25,
            'UNIV2024': 30,
            'GOVT2024': 50
        };
        if (corporate[corporateCode]) {
            corporateDiscount = amount * (corporate[corporateCode] / 100);
            amount -= corporateDiscount;
        }
    }
    
    // Calculate installment info
    let installmentInfo = 'Pay in Full';
    if (installmentPlan !== 'full') {
        const plans = {
            '3_months': { months: 3, rate: 0.05 },
            '6_months': { months: 6, rate: 0.08 },
            '12_months': { months: 12, rate: 0.12 }
        };
        
        if (plans[installmentPlan]) {
            const plan = plans[installmentPlan];
            const totalWithInterest = amount * (1 + plan.rate);
            const monthlyPayment = totalWithInterest / plan.months;
            installmentInfo = `${plan.months} months - GHS ${monthlyPayment.toFixed(2)}/month`;
        }
    }
    
    // Update display
    document.getElementById('urgency_multiplier').textContent = 'x' + urgencyMultiplier[urgency];
    document.getElementById('voucher_discount').textContent = 'GHS ' + voucherDiscount.toFixed(2);
    document.getElementById('corporate_discount').textContent = 'GHS ' + corporateDiscount.toFixed(2);
    document.getElementById('installment_info').textContent = installmentInfo;
    document.getElementById('total_amount').textContent = 'GHS ' + amount.toFixed(2);
}

// Initialize payment calculation on page load
document.addEventListener('DOMContentLoaded', () => {
    updatePaymentDisplay();
});
</script>

<style>
/* Enhanced Payment Styles */
.wallet-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.wallet-option {
    position: relative;
}

.wallet-option input[type="radio"] {
    position: absolute;
    opacity: 0;
}

.wallet-label {
    display: flex;
    align-items: center;
    padding: 15px;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.wallet-option input[type="radio"]:checked + .wallet-label {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.1);
}

.wallet-label:hover {
    border-color: #007bff;
}

.wallet-icon {
    font-size: 2rem;
    margin-right: 12px;
}

.wallet-info {
    flex: 1;
}

.wallet-info strong {
    color: #212529;
    display: block;
    margin-bottom: 4px;
}

.wallet-info small {
    color: #6c757d;
}

.escrow-option {
    background: rgba(255, 193, 7, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(255, 193, 7, 0.3);
    margin-bottom: 20px;
}

.escrow-option input[type="checkbox"] {
    margin-right: 10px;
}

.escrow-label {
    display: flex;
    align-items: center;
    cursor: pointer;
}

.escrow-icon {
    font-size: 1.5rem;
    margin-right: 10px;
}

.escrow-info {
    flex: 1;
}

.escrow-info strong {
    color: #ffc107;
    display: block;
    margin-bottom: 4px;
}

.escrow-info small {
    color: #6c757d;
}

/* Responsive */
@media (max-width: 768px) {
    .wallet-options {
        grid-template-columns: 1fr;
    }
    
    .payment-methods {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
