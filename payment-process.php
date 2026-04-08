<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get payment data from session
$payment_data = $_SESSION['payment_data'] ?? [];
if (empty($payment_data)) {
    flash_set('error', 'No payment data found. Please start your payment again.');
    header('Location: ' . APP_BASE . '/payment.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $payment_method = (string)($_POST['payment_method'] ?? '');
    $transaction_ref = (string)($_POST['transaction_ref'] ?? '');
    
    // Validate payment method
    if ($payment_method === '') {
        $errors[] = 'Payment method is required.';
    }
    
    // Process payment based on method
    if (empty($errors)) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            
            // Update payment status
            $stmt = $pdo->prepare('UPDATE payments SET status = ?, payment_method = ?, transaction_ref = ?, processed_at = NOW() WHERE transaction_id = ?');
            $stmt->execute(['processing', $payment_method, $transaction_ref, $payment_data['transaction_id']]);
            
            // Update application status if express/urgent
            if (in_array($payment_data['payment_type'], ['urgent', 'express'])) {
                $app_stmt = $pdo->prepare('UPDATE applications SET priority_level = ? WHERE id = ?');
                $app_stmt->execute(['high', $payment_data['application']['id']]);
            }
            
            $pdo->commit();
            
            // Simulate payment processing
            $processing_result = processPaymentMethod($payment_method, $payment_data);
            
            if ($processing_result['success']) {
                $_SESSION['payment_result'] = [
                    'success' => true,
                    'transaction_id' => $payment_data['transaction_id'],
                    'payment_method' => $payment_method,
                    'amount' => $payment_data['payment_amount'],
                    'reference' => $processing_result['reference']
                ];
                
                header('Location: ' . APP_BASE . '/payment-success.php');
                exit;
            } else {
                $errors[] = $processing_result['error'];
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Payment processing failed. Please try again.';
        }
    }
}

function processPaymentMethod(string $method, array $paymentData): array {
    $result = ['success' => false, 'error' => '', 'reference' => ''];
    
    switch ($method) {
        case 'mobile_money':
            $result = processMobileMoneyPayment($paymentData);
            break;
        case 'credit_card':
            $result = processCardPayment($paymentData);
            break;
        case 'debit_card':
            $result = processCardPayment($paymentData);
            break;
        case 'cash':
            $result = processCashPayment($paymentData);
            break;
        case 'government_subsidy':
            $result = processSubsidyPayment($paymentData);
            break;
    }
    
    return $result;
}

function processMobileMoneyPayment(array $paymentData): array {
    // Simulate mobile money payment
    $reference = 'MM' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 8));
    
    return [
        'success' => true,
        'reference' => $reference,
        'message' => 'Mobile money payment initiated successfully'
    ];
}

function processCardPayment(array $paymentData): array {
    // Simulate card payment
    $reference = 'CARD' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 8));
    
    return [
        'success' => true,
        'reference' => $reference,
        'message' => 'Card payment processed successfully'
    ];
}

function processCashPayment(array $paymentData): array {
    // Simulate cash payment
    $reference = 'CASH' . date('YmdHis');
    
    return [
        'success' => true,
        'reference' => $reference,
        'message' => 'Cash payment recorded. Please visit passport office to complete payment.'
    ];
}

function processSubsidyPayment(array $paymentData): array {
    // Simulate government subsidy payment
    $reference = 'SUB' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 8));
    
    return [
        'success' => true,
        'reference' => $reference,
        'message' => 'Government subsidy processed successfully'
    ];
}

render_header('Payment Processing');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-8">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Payment Processing</h3>
          <div class="text-muted small">Secure payment processing with real-time status updates</div>
        </div>
      </div>

      <div class="payment-summary">
        <h5 class="mb-3">Payment Summary</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="summary-item">
              <div class="summary-label">Application Number:</div>
              <div class="summary-value"><?= e($payment_data['application']['application_number'] ?? '') ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="summary-item">
              <div class="summary-label">Payment Type:</div>
              <div class="summary-value"><?= e(ucfirst($payment_data['payment_type'])) ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="summary-item">
              <div class="summary-label">Urgency:</div>
              <div class="summary-value"><?= e(ucfirst($payment_data['urgency'])) ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="summary-item">
              <div class="summary-label">Amount Due:</div>
              <div class="summary-value">GHS <?= number_format($payment_data['payment_amount'], 2) ?></div>
            </div>
          </div>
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

      <form method="post" id="paymentProcessForm">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        
        <div class="payment-method-selection">
          <h5 class="mb-3">Select Payment Method</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="payment-method-card <?= ($payment_data['payment_method'] === 'mobile_money') ? 'selected' : '' ?>" onclick="selectPaymentMethod('mobile_money')">
                <div class="payment-icon">📱</div>
                <div class="payment-name">Mobile Money</div>
                <div class="payment-providers">MTN, Vodafone, AirtelTigo</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="payment-method-card <?= ($payment_data['payment_method'] === 'credit_card') ? 'selected' : '' ?>" onclick="selectPaymentMethod('credit_card')">
                <div class="payment-icon">💳</div>
                <div class="payment-name">Credit/Debit Card</div>
                <div class="payment-providers">Visa, Mastercard, UnionPay</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="payment-method-card <?= ($payment_data['payment_method'] === 'cash') ? 'selected' : '' ?>" onclick="selectPaymentMethod('cash')">
                <div class="payment-icon">💵</div>
                <div class="payment-name">Cash</div>
                <div class="payment-providers">Pay at passport office</div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="payment-method-card <?= ($payment_data['payment_method'] === 'government_subsidy') ? 'selected' : '' ?>" onclick="selectPaymentMethod('government_subsidy')">
                <div class="payment-icon">🏛️</div>
                <div class="payment-name">Government Subsidy</div>
                <div class="payment-providers">For eligible citizens only</div>
              </div>
            </div>
          </div>
        </div>

        <div class="payment-details" id="paymentDetails">
          <!-- Mobile Money Details -->
          <div class="payment-method-details" id="mobile_money_details" style="display: none;">
            <h6 class="mb-3">Mobile Money Payment</h6>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">Select Provider</label>
                  <select class="form-select" name="mobile_provider">
                    <option value="mtn">MTN Mobile Money</option>
                    <option value="vodacom">Vodafone Cash</option>
                    <option value="airteltigo">AirtelTigo Money</option>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">Mobile Number</label>
                  <input class="form-control" type="tel" name="mobile_number" placeholder="05xxxxxxxxx" />
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label class="form-label">Transaction Reference</label>
                  <input class="form-control" type="text" name="transaction_ref" placeholder="Enter reference number" />
                </div>
              </div>
            </div>
          </div>

          <!-- Card Details -->
          <div class="payment-method-details" id="card_details" style="display: none;">
            <h6 class="mb-3">Card Payment</h6>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">Card Number</label>
                  <input class="form-control" type="text" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" />
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">Expiry Date</label>
                  <input class="form-control" type="text" name="card_expiry" placeholder="MM/YY" />
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">CVV</label>
                  <input class="form-control" type="text" name="card_cvv" placeholder="123" maxlength="4" />
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label class="form-label">Cardholder Name</label>
                  <input class="form-control" type="text" name="cardholder_name" placeholder="Name on card" />
                </div>
              </div>
            </div>
          </div>

          <!-- Cash Details -->
          <div class="payment-method-details" id="cash_details" style="display: none;">
            <h6 class="mb-3">Cash Payment Instructions</h6>
            <div class="alert alert-info">
              <h6>Payment Location:</h6>
              <p><strong>NPATS Accra Main Office</strong></p>
              <p>Independence Avenue, Accra</p>
              <p><strong>Office Hours:</strong> Monday - Friday, 8:00 AM - 5:00 PM</p>
              <p><strong>Required Documents:</strong></p>
              <ul>
                <li>Valid ID card</li>
                <li>Application number</li>
                <li>Payment confirmation</li>
              </ul>
            </div>
          </div>

          <!-- Subsidy Details -->
          <div class="payment-method-details" id="government_subsidy_details" style="display: none;">
            <h6 class="mb-3">Government Subsidy</h6>
            <div class="alert alert-success">
              <h6>Subsidy Details:</h6>
              <p><strong>Subsidy Amount:</strong> GHS <?= number_format($payment_data['subsidy_amount'], 2) ?></p>
              <p><strong>You Pay:</strong> GHS <?= number_format($payment_data['payment_amount'], 2) ?></p>
              <p><strong>Verification Required:</strong> Government ID, Birth Certificate</p>
              <p><strong>Processing Time:</strong> 3-5 working days</p>
            </div>
          </div>
        </div>

        <div class="text-center mt-4">
          <button class="btn btn-primary btn-lg" type="submit" id="processPaymentBtn">
            <span class="payment-icon">💳</span>
            Process Payment
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function selectPaymentMethod(method) {
    // Hide all payment details
    document.querySelectorAll('.payment-method-details').forEach(detail => {
        detail.style.display = 'none';
    });
    
    // Remove selected class from all cards
    document.querySelectorAll('.payment-method-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Show selected method details
    const detailsElement = document.getElementById(method + '_details');
    if (detailsElement) {
        detailsElement.style.display = 'block';
    }
    
    // Add selected class to clicked card
    event.target.closest('.payment-method-card').classList.add('selected');
}

// Auto-select payment method if specified
document.addEventListener('DOMContentLoaded', () => {
    const selectedMethod = '<?= e($payment_data['payment_method'] ?? '') ?>';
    if (selectedMethod) {
        selectPaymentMethod(selectedMethod);
    }
});
</script>

<style>
/* Payment Processing Styles */
.payment-summary {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.2);
}

.summary-item:last-child {
    border-bottom: none;
}

.summary-label {
    font-weight: bold;
    color: #495057;
}

.summary-value {
    font-family: 'Courier New', monospace;
    color: #212529;
    font-weight: bold;
}

.payment-method-selection {
    margin-bottom: 30px;
}

.payment-method-card {
    background: rgba(255, 255, 255, 0.1);
    border: 2px solid rgba(0, 123, 255, 0.2);
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 15px;
}

.payment-method-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
    border-color: #007bff;
}

.payment-method-card.selected {
    background: rgba(0, 123, 255, 0.2);
    border-color: #007bff;
    transform: translateY(-3px);
}

.payment-icon {
    font-size: 2.5rem;
    margin-bottom: 10px;
}

.payment-name {
    font-weight: bold;
    color: #212529;
    margin-bottom: 5px;
}

.payment-providers {
    font-size: 0.9rem;
    color: #6c757d;
}

.payment-method-details {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

/* Responsive */
@media (max-width: 768px) {
    .payment-method-selection {
        grid-template-columns: 1fr;
    }
    
    .payment-method-card {
        padding: 15px;
    }
}
</style>

<?php render_footer(); ?>
