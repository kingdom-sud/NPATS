<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get payment result from session
$payment_result = $_SESSION['payment_result'] ?? [];
unset($_SESSION['payment_result']);

render_header('Payment Successful');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-8">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Payment Successful! 🎉</h3>
          <div class="text-muted small">Your payment has been processed successfully</div>
        </div>
      </div>

      <div class="success-animation">
        <div class="success-icon">✅</div>
        <div class="success-message">
          <h5>Thank You!</h5>
          <p>Your payment of <strong>GHS <?= number_format($payment_result['amount'], 2) ?></strong> has been received successfully.</p>
          
          <?php if ($payment_result['payment_method'] === 'government_subsidy'): ?>
            <div class="alert alert-success">
              <strong>Government Subsidy Applied!</strong>
              <p>You qualify for a government subsidy of GHS <?= number_format($payment_result['subsidy_amount'], 2) ?>.</p>
            </div>
          <?php endif; ?>
          
          <div class="payment-details">
            <h6 class="mb-3">Payment Details</h6>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label">Transaction ID:</span>
                  <span class="detail-value"><?= e($payment_result['transaction_id']) ?></span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label">Payment Method:</span>
                  <span class="detail-value"><?= e(ucfirst(str_replace('_', ' ', $payment_result['payment_method']))) ?></span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label">Reference Number:</span>
                  <span class="detail-value"><?= e($payment_result['reference']) ?></span>
                </div>
              </div>
            </div>
            
            <div class="row g-3">
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label">Application Type:</span>
                  <span class="detail-value"><?= e(ucfirst($payment_result['payment_type'])) ?></span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label">Urgency:</span>
                  <span class="detail-value"><?= e(ucfirst($payment_result['urgency'])) ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="next-steps">
        <h5 class="mb-3">What's Next?</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="step-card">
              <div class="step-icon">📋</div>
              <div class="step-content">
                <h6>Track Application</h6>
                <p>Monitor your passport application progress in real-time</p>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="step-card">
              <div class="step-icon">📱</div>
              <div class="step-content">
                <h6>Enable Notifications</h6>
                <p>Get updates about your application status via email and SMS</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="text-center mt-4">
        <div class="d-grid gap-2">
          <a href="<?= e(APP_BASE) ?>/tracking.php" class="btn btn-primary btn-lg">
            <span class="btn-icon">🔍</span>
            Track My Application
          </a>
          <a href="<?= e(APP_BASE) ?>/smart-notifications.php" class="btn btn-outline-primary btn-lg">
            <span class="btn-icon">🔔</span>
            Manage Notifications
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Add confetti animation
document.addEventListener('DOMContentLoaded', () => {
    createConfetti();
});

function createConfetti() {
    const colors = ['#007bff', '#28a745', '#20c997', '#17a2b8'];
    const confettiCount = 100;
    
    for (let i = 0; i < confettiCount; i++) {
        setTimeout(() => {
            const confetti = document.createElement('div');
            confetti.className = 'confetti';
            confetti.style.cssText = `
                position: fixed;
                width: 10px;
                height: 10px;
                background: ${colors[Math.floor(Math.random() * colors.length)]};
                left: ${Math.random() * 100}%;
                top: -10px;
                opacity: 1;
                transform: rotate(${Math.random() * 360}deg);
                transition: all 0.3s ease;
                z-index: 1000;
            `;
            
            document.body.appendChild(confetti);
            
            // Animate confetti fall
            setTimeout(() => {
                confetti.style.top = '100vh';
                confetti.style.opacity = '0';
            }, 100);
            
            // Remove confetti after animation
            setTimeout(() => confetti.remove(), 3000);
        }, i * 30);
    }
}
</script>

<style>
/* Payment Success Page Styles */
.success-animation {
    position: relative;
    height: 200px;
    margin-bottom: 30px;
}

.success-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 4rem;
    animation: successPulse 2s ease-in-out;
}

@keyframes successPulse {
    0% { transform: translate(-50%, -50%) scale(0.8); opacity: 0.5; }
    50% { transform: translate(-50%, -50%) scale(1.2); opacity: 1; }
    100% { transform: translate(-50%, -50%) scale(1); opacity: 0.8; }
}

.success-message {
    text-align: center;
    animation: fadeInUp 0.8s ease;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.payment-details {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.2);
}

.detail-label {
    font-weight: bold;
    color: #495057;
}

.detail-value {
    font-family: 'Courier New', monospace;
    color: #212529;
    font-weight: bold;
}

.next-steps {
    margin-top: 30px;
}

.step-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: transform 0.3s ease;
}

.step-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.step-icon {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.step-content h6 {
    color: #007bff;
    margin-bottom: 10px;
}

.step-content p {
    color: #6c757d;
    margin-bottom: 0;
}

.confetti {
    border-radius: 50%;
}

/* Responsive */
@media (max-width: 768px) {
    .success-animation {
        height: 150px;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .step-card {
        margin-bottom: 15px;
    }
}
</style>

<?php render_footer(); ?>
