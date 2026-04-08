<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get transaction tracking data
$transaction_ref = $_GET['ref'] ?? '';
$payment_id = $_GET['payment_id'] ?? '';

render_header('Transaction Tracking');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-8">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Transaction Tracking</h3>
          <div class="text-muted small">Real-time payment and application status tracking</div>
        </div>
      </div>

      <?php if ($transaction_ref): ?>
        <!-- Transaction Reference Search -->
        <div class="transaction-search">
          <h5 class="mb-3">Search by Transaction Reference</h5>
          <div class="search-form">
            <input type="text" class="form-control" id="transactionSearch" 
                   placeholder="Enter transaction reference (e.g., PAY202404081234)" 
                   value="<?= e($transaction_ref) ?>">
            <button class="btn btn-primary" onclick="searchTransaction()">Search</button>
          </div>
        </div>
      <?php endif; ?>

      <!-- Transaction Status Display -->
      <div class="transaction-status" id="transactionStatus">
        <h5 class="mb-3">Transaction Details</h5>
        <div class="status-card">
          <div class="status-header">
            <div class="status-icon" id="statusIcon">🔍</div>
            <div class="status-info">
              <div class="status-title" id="statusTitle">Search for Transaction</div>
              <div class="status-description" id="statusDescription">Enter a transaction reference number to track your payment</div>
            </div>
          </div>
        </div>

        <div class="transaction-details" id="transactionDetails" style="display: none;">
          <h5 class="mb-3">Payment Information</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Transaction ID:</span>
                <span class="detail-value" id="transactionId">-</span>
              </div>
            </div>
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Payment Method:</span>
                <span class="detail-value" id="paymentMethod">-</span>
              </div>
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Amount:</span>
                <span class="detail-value" id="paymentAmount">-</span>
              </div>
            </div>
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Status:</span>
                <span class="detail-value" id="paymentStatus">-</span>
              </div>
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Date:</span>
                <span class="detail-value" id="paymentDate">-</span>
              </div>
            </div>
            <div class="col-md-6">
              <div class="detail-item">
                <span class="detail-label">Application:</span>
                <span class="detail-value" id="applicationNumber">-</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Timeline -->
        <div class="transaction-timeline" id="transactionTimeline" style="display: none;">
          <h5 class="mb-3">Transaction Timeline</h5>
          <div class="timeline">
            <div class="timeline-item active">
              <div class="timeline-marker">
                <div class="timeline-icon">📝</div>
              </div>
              <div class="timeline-content">
                <div class="timeline-date" id="timelineDate">-</div>
                <div class="timeline-title">Payment Initiated</div>
                <div class="timeline-description">Payment process started</div>
              </div>
            </div>
            <div class="timeline-item">
              <div class="timeline-marker">
                <div class="timeline-icon">💳</div>
              </div>
              <div class="timeline-content">
                <div class="timeline-date" id="timelineDate2">-</div>
                <div class="timeline-title">Payment Processing</div>
                <div class="timeline-description">Payment method verification in progress</div>
              </div>
            </div>
            <div class="timeline-item">
              <div class="timeline-marker">
                <div class="timeline-icon">✅</div>
              </div>
              <div class="timeline-content">
                <div class="timeline-date" id="timelineDate3">-</div>
                <div class="timeline-title">Payment Completed</div>
                <div class="timeline-description">Payment successfully processed</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Real-time Updates -->
      <div class="real-time-updates">
        <h5 class="mb-3">Real-time Updates</h5>
        <div class="update-log" id="updateLog">
          <div class="update-item">
            <div class="update-icon">🔍</div>
            <div class="update-content">
              <div class="update-title">System Ready</div>
              <div class="update-description">Transaction tracking system is active</div>
            </div>
          </div>
        </div>
      </div>

      <div class="text-center mt-4">
        <div class="d-grid gap-2">
          <a href="<?= e(APP_BASE) ?>/payment.php" class="btn btn-primary">
            <span class="btn-icon">💳</span>
            Make New Payment
          </a>
          <a href="<?= e(APP_BASE) ?>/payment-analytics.php" class="btn btn-outline-primary">
            <span class="btn-icon">📊</span>
            View Analytics
          </a>
          <a href="<?= e(APP_BASE) ?>/tracking.php" class="btn btn-outline-secondary">
            <span class="btn-icon">🔍</span>
            Track Application
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Simulated transaction data (in production, this would come from database)
const transactionData = {
    'PAY202404081234': {
        transaction_id: 'PAY202404081234',
        payment_method: 'mobile_money',
        payment_amount: 150.00,
        status: 'completed',
        payment_date: '2024-04-08',
        application_number: 'NPATS-2024-001234',
        timeline: [
            { date: '2024-04-08 14:30:00', status: 'initiated', description: 'Payment process started' },
            { date: '2024-04-08 14:35:00', status: 'processing', description: 'Mobile money verification' },
            { date: '2024-04-08 14:45:00', status: 'completed', description: 'Payment successfully processed' }
        ]
    },
    'PAY202404081235': {
        transaction_id: 'PAY202404081235',
        payment_method: 'credit_card',
        payment_amount: 130.00,
        status: 'processing',
        payment_date: '2024-04-08',
        application_number: 'NPATS-2024-001235',
        timeline: [
            { date: '2024-04-08 15:20:00', status: 'initiated', description: 'Payment process started' },
            { date: '2024-04-08 15:25:00', status: 'processing', description: 'Card verification in progress' }
        ]
    }
};

function searchTransaction() {
    const searchValue = document.getElementById('transactionSearch').value.toUpperCase();
    const transaction = transactionData[searchValue];
    
    if (transaction) {
        displayTransaction(transaction);
    } else {
        showNotFound();
    }
}

function displayTransaction(transaction) {
    // Update status card
    const statusIcons = {
        'pending': '⏰',
        'processing': '🔄',
        'completed': '✅',
        'failed': '❌'
    };
    
    const statusColors = {
        'pending': '#ffc107',
        'processing': '#17a2b8',
        'completed': '#28a745',
        'failed': '#dc3545'
    };
    
    document.getElementById('statusIcon').textContent = statusIcons[transaction.status] || '🔍';
    document.getElementById('statusTitle').textContent = getStatusTitle(transaction.status);
    document.getElementById('statusDescription').textContent = getStatusDescription(transaction.status);
    
    // Update transaction details
    document.getElementById('transactionId').textContent = transaction.transaction_id;
    document.getElementById('paymentMethod').textContent = formatPaymentMethod(transaction.payment_method);
    document.getElementById('paymentAmount').textContent = 'GHS ' + transaction.payment_amount.toFixed(2);
    document.getElementById('paymentStatus').textContent = formatStatus(transaction.status);
    document.getElementById('paymentDate').textContent = transaction.payment_date;
    document.getElementById('applicationNumber').textContent = transaction.application_number;
    
    // Update timeline
    const timelineContainer = document.getElementById('transactionTimeline');
    timelineContainer.innerHTML = transaction.timeline.map((item, index) => `
        <div class="timeline-item ${index === 0 ? 'active' : ''}">
            <div class="timeline-marker">
                <div class="timeline-icon">${item.status === 'completed' ? '✅' : '🔄'}</div>
            </div>
            <div class="timeline-content">
                <div class="timeline-date">${item.date}</div>
                <div class="timeline-title">${item.description}</div>
            </div>
        </div>
    `).join('');
    
    timelineContainer.style.display = 'block';
    document.getElementById('transactionDetails').style.display = 'block';
}

function showNotFound() {
    document.getElementById('statusIcon').textContent = '❌';
    document.getElementById('statusTitle').textContent = 'Transaction Not Found';
    document.getElementById('statusDescription').textContent = 'No transaction found with the provided reference number';
    document.getElementById('transactionDetails').style.display = 'none';
    document.getElementById('transactionTimeline').style.display = 'none';
}

function getStatusTitle(status) {
    const titles = {
        'pending': 'Payment Pending',
        'processing': 'Processing Payment',
        'completed': 'Payment Completed',
        'failed': 'Payment Failed'
    };
    return titles[status] || 'Unknown Status';
}

function getStatusDescription(status) {
    const descriptions = {
        'pending': 'Payment is being processed and will be completed shortly',
        'processing': 'Payment verification is in progress',
        'completed': 'Payment has been successfully processed and confirmed',
        'failed': 'Payment processing failed. Please contact support'
    };
    return descriptions[status] || 'Payment status unknown';
}

function formatPaymentMethod(method) {
    const methods = {
        'mobile_money': 'Mobile Money',
        'credit_card': 'Credit/Debit Card',
        'debit_card': 'Debit Card',
        'cash': 'Cash',
        'government_subsidy': 'Government Subsidy'
    };
    return methods[method] || method;
}

function formatStatus(status) {
    return status.charAt(0).toUpperCase() + status.slice(1);
}

// Auto-search if transaction reference is provided
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const ref = urlParams.get('ref');
    
    if (ref) {
        searchTransaction();
    }
});

// Simulate real-time updates
function addRealTimeUpdate(message, type = 'info') {
    const updateLog = document.getElementById('updateLog');
    const updateItem = document.createElement('div');
    updateItem.className = 'update-item';
    updateItem.innerHTML = `
        <div class="update-icon">${type === 'success' ? '✅' : '🔍'}</div>
        <div class="update-content">
            <div class="update-title">System Update</div>
            <div class="update-description">${message}</div>
        </div>
    `;
    
    updateLog.appendChild(updateItem);
    updateLog.scrollTop = updateLog.scrollHeight;
    
    // Remove old updates if too many
    const updates = updateLog.querySelectorAll('.update-item');
    if (updates.length > 10) {
        updateLog.removeChild(updates[0]);
    }
}

// Simulate periodic updates
setInterval(() => {
    addRealTimeUpdate('Transaction tracking system active - ' . new Date().toLocaleTimeString());
}, 10000);
</script>

<style>
/* Transaction Tracking Styles */
.transaction-search {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input {
    flex: 1;
}

.status-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 25px;
    border-radius: 8px;
    border-left: 4px solid #007bff;
    margin-bottom: 20px;
}

.status-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.status-icon {
    font-size: 2.5rem;
}

.status-info {
    flex: 1;
}

.status-title {
    font-size: 1.5rem;
    font-weight: bold;
    color: #212529;
    margin-bottom: 5px;
}

.status-description {
    color: #6c757d;
    line-height: 1.4;
}

.transaction-details {
    background: rgba(0, 123, 255, 0.1);
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.2);
}

.detail-item:last-child {
    border-bottom: none;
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

.transaction-timeline {
    position: relative;
    padding: 20px 0;
    margin-bottom: 20px;
}

.timeline {
    position: relative;
    padding-left: 40px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 20px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #007bff;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -25px;
    top: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #6c757d;
    border: 2px solid #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: white;
}

.timeline-content {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-left: 50px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.timeline-date {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.timeline-title {
    font-weight: bold;
    color: #212529;
    margin-bottom: 5px;
}

.timeline-description {
    color: #6c757d;
    line-height: 1.4;
}

.timeline-item.active .timeline-marker {
    background: #007bff;
}

.real-time-updates {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    max-height: 300px;
    overflow-y: auto;
}

.update-log {
    max-height: 250px;
    overflow-y: auto;
}

.update-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px;
    margin-bottom: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 6px;
    animation: slideInRight 0.3s ease;
}

.update-icon {
    font-size: 1.2rem;
    flex-shrink: 0;
}

.update-content {
    flex: 1;
}

.update-title {
    font-weight: bold;
    color: #212529;
    margin-bottom: 3px;
}

.update-description {
    color: #6c757d;
    font-size: 0.9rem;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Responsive */
@media (max-width: 768px) {
    .search-form {
        flex-direction: column;
    }
    
    .status-header {
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .timeline {
        padding-left: 20px;
    }
    
    .timeline-content {
        margin-left: 30px;
    }
}
</style>

<?php render_footer(); ?>
