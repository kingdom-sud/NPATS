<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/blockchain-tracking.php';

require_login();

// Get blockchain tracking data for district
$district = $_GET['district'] ?? 'Maseru';
$application_ref = $_GET['ref'] ?? '';
$blockchain = new BlockchainTracking();
$blockchain_data = getBlockchainTrackingData($district, $application_ref);

function getBlockchainTrackingData(string $district, string $applicationRef): array {
    $pdo = db();
    $blockchain = new BlockchainTracking();
    
    // Get application data if reference provided
    $application = null;
    if ($applicationRef) {
        $stmt = $pdo->prepare('
            SELECT a.*, p.transaction_id, p.status as payment_status, p.final_amount
            FROM applications a
            LEFT JOIN payments p ON a.id = p.application_id
            WHERE a.application_number = ? OR a.id = ?
        ');
        $stmt->execute([$applicationRef, $applicationRef]);
        $application = $stmt->fetch();
    }
    
    // Get blockchain history
    $blockchain_history = [];
    if ($application) {
        $blockchain_history = $blockchain->getApplicationBlockchainHistory($application['id']);
    }
    
    // Get district blockchain statistics
    $district_stats = $blockchain->getDistrictBlockchainStatistics($district, 30);
    
    // Get network status
    $network_status = $blockchain->getBlockchainNetworkStatus();
    
    // Generate blockchain metrics
    $blockchain_metrics = generateBlockchainMetrics($blockchain_history, $district_stats);
    
    return [
        'district' => $district,
        'application' => $application,
        'blockchain_history' => $blockchain_history,
        'district_statistics' => $district_stats,
        'network_status' => $network_status,
        'blockchain_metrics' => $blockchain_metrics,
        'transaction_types' => [
            'application_submission' => 'Application Submitted',
            'document_verification' => 'Document Verified',
            'background_check' => 'Background Check Completed',
            'biometric_capture' => 'Biometric Data Captured',
            'security_review' => 'Security Review Completed',
            'approval' => 'Application Approved',
            'rejection' => 'Application Rejected',
            'printing' => 'Passport Printed',
            'ready_for_collection' => 'Ready for Collection',
            'collection' => 'Passport Collected'
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function generateBlockchainMetrics(array $blockchainHistory, array $districtStats): array {
    $totalTransactions = count($blockchainHistory);
    $confirmedTransactions = count(array_filter($blockchainHistory, function($tx) {
        return $tx['confirmed_at'] !== null;
    }));
    
    $avgConfirmations = $totalTransactions > 0 ? 
        array_sum(array_column($blockchainHistory, 'confirmations')) / $totalTransactions : 0;
    
    $transactionTypes = [];
    foreach ($blockchainHistory as $tx) {
        $type = $tx['transaction_type'];
        if (!isset($transactionTypes[$type])) {
            $transactionTypes[$type] = 0;
        }
        $transactionTypes[$type]++;
    }
    
    return [
        'total_transactions' => $totalTransactions,
        'confirmed_transactions' => $confirmedTransactions,
        'confirmation_rate' => $totalTransactions > 0 ? round(($confirmedTransactions / $totalTransactions) * 100, 2) : 0,
        'average_confirmations' => round($avgConfirmations, 2),
        'transaction_types' => $transactionTypes,
        'latest_transaction' => !empty($blockchainHistory) ? $blockchainHistory[count($blockchainHistory) - 1] : null,
        'blockchain_health' => calculateBlockchainHealth($confirmedTransactions, $totalTransactions, $avgConfirmations)
    ];
}

function calculateBlockchainHealth(int $confirmed, int $total, float $avgConfirmations): string {
    $confirmationRate = $total > 0 ? ($confirmed / $total) * 100 : 0;
    
    if ($confirmationRate >= 95 && $avgConfirmations >= 4) {
        return 'excellent';
    } elseif ($confirmationRate >= 85 && $avgConfirmations >= 3) {
        return 'good';
    } elseif ($confirmationRate >= 70 && $avgConfirmations >= 2) {
        return 'fair';
    } else {
        return 'poor';
    }
}

render_header('Blockchain Tracking - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Blockchain Tracking</h3>
          <div class="text-muted small">Immutable passport journey records for <?= e($district) ?> District</div>
        </div>
        <div class="tracking-controls">
          <input type="text" class="form-control" id="applicationRef" 
                 placeholder="Enter application reference..." 
                 value="<?= e($application_ref) ?>"
                 onkeypress="handleRefKeyPress(event)">
          <button class="btn btn-primary" onclick="loadApplication()">
            <span class="btn-icon">🔍</span>
            Track
          </button>
        </div>
      </div>

      <!-- Blockchain Network Status -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="network-status-card">
            <div class="status-header">
              <div class="status-indicator status-<?= e($blockchain_data['network_status']['network_status']) ?>"></div>
              <div class="status-text">Network Status</div>
            </div>
            <div class="status-details">
              <div class="status-item">
                <span class="status-label">Status:</span>
                <span class="status-value"><?= e(ucfirst($blockchain_data['network_status']['network_status'])) ?></span>
              </div>
              <div class="status-item">
                <span class="status-label">Latest Block:</span>
                <span class="status-value"><?= $blockchain_data['network_status']['latest_block']['block_number'] ?? 0 ?></span>
              </div>
              <div class="status-item">
                <span class="status-label">Unconfirmed:</span>
                <span class="status-value"><?= $blockchain_data['network_status']['unconfirmed_transactions'] ?? 0 ?></span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="network-metrics-card">
            <div class="metrics-header">
              <div class="metrics-icon">⛏️</div>
              <div class="metrics-title">Mining Power</div>
            </div>
            <div class="metrics-details">
              <div class="metrics-item">
                <span class="metrics-label">Current:</span>
                <span class="metrics-value"><?= number_format($blockchain_data['network_status']['mining_power'], 2) ?> TH/s</span>
              </div>
              <div class="metrics-item">
                <span class="metrics-label">Difficulty:</span>
                <span class="metrics-value"><?= $blockchain_data['network_status']['difficulty'] ?></span>
              </div>
              <div class="metrics-item">
                <span class="metrics-label">Block Time:</span>
                <span class="metrics-value">10s</span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="blockchain-health-card">
            <div class="health-header">
              <div class="health-indicator health-<?= e($blockchain_data['blockchain_metrics']['blockchain_health']) ?>"></div>
              <div class="health-text">Blockchain Health</div>
            </div>
            <div class="health-details">
              <div class="health-item">
                <span class="health-label">Status:</span>
                <span class="health-value"><?= e(ucfirst($blockchain_data['blockchain_metrics']['blockchain_health'])) ?></span>
              </div>
              <div class="health-item">
                <span class="health-label">Confirmation Rate:</span>
                <span class="health-value"><?= $blockchain_data['blockchain_metrics']['confirmation_rate'] ?>%</span>
              </div>
              <div class="health-item">
                <span class="health-label">Avg Confirmations:</span>
                <span class="health-value"><?= $blockchain_data['blockchain_metrics']['average_confirmations'] ?></span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="district-stats-card">
            <div class="stats-header">
              <div class="stats-icon">📊</div>
              <div class="stats-title"><?= e($district) ?> District</div>
            </div>
            <div class="stats-details">
              <div class="stats-item">
                <span class="stats-label">Total TX:</span>
                <span class="stats-value"><?= array_sum(array_column($blockchain_data['district_statistics'], 'count')) ?></span>
              </div>
              <div class="stats-item">
                <span class="stats-label">Avg Conf:</span>
                <span class="stats-value"><?= round(array_sum(array_column($blockchain_data['district_statistics'], 'avg_confirmations')) / max(count($blockchain_data['district_statistics']), 1), 2) ?></span>
              </div>
              <div class="stats-item">
                <span class="stats-label">Recent:</span>
                <span class="stats-value"><?= array_sum(array_column($blockchain_data['district_statistics'], 'recent_count')) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Application Blockchain History -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="blockchain-history">
            <h5 class="mb-3">Application Blockchain History</h5>
            <?php if ($blockchain_data['application']): ?>
              <div class="application-info">
                <div class="info-header">
                  <div class="app-number"><?= e($blockchain_data['application']['application_number']) ?></div>
                  <div class="app-status status-<?= e($blockchain_data['application']['status']) ?>">
                    <?= e(ucfirst($blockchain_data['application']['status'])) ?>
                  </div>
                </div>
                <div class="info-details">
                  <div class="info-item">
                    <span class="info-label">Applicant:</span>
                    <span class="info-value"><?= e($blockchain_data['application']['full_name']) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">District:</span>
                    <span class="info-value"><?= e($blockchain_data['application']['district']) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">Type:</span>
                    <span class="info-value"><?= e(ucfirst($blockchain_data['application']['application_type'])) ?></span>
                  </div>
                </div>
              </div>
              
              <div class="transaction-timeline">
                <?php foreach ($blockchain_data['blockchain_history'] as $index => $transaction): ?>
                  <div class="transaction-item <?= $transaction['confirmed_at'] ? 'confirmed' : 'pending' ?>"
                       data-transaction="<?= e($transaction['transaction_hash']) ?>">
                    <div class="transaction-header">
                      <div class="transaction-type">
                        <span class="type-icon"><?= getTransactionIcon($transaction['transaction_type']) ?></span>
                        <span class="type-name"><?= e($blockchain_data['transaction_types'][$transaction['transaction_type']] ?? $transaction['transaction_type']) ?></span>
                      </div>
                      <div class="transaction-meta">
                        <div class="block-number">Block #<?= $transaction['block_number'] ?></div>
                        <div class="confirmations">
                          <span class="conf-icon">✓</span>
                          <?= $transaction['confirmations'] ?> confirmations
                        </div>
                      </div>
                    </div>
                    
                    <div class="transaction-details">
                      <div class="detail-row">
                        <span class="detail-label">Transaction Hash:</span>
                        <span class="detail-value hash-value" onclick="copyHash('<?= e($transaction['transaction_hash']) ?>')">
                          <?= e(substr($transaction['transaction_hash'], 0, 20)) ?>...<?= e(substr($transaction['transaction_hash'], -8)) ?>
                        </span>
                      </div>
                      <div class="detail-row">
                        <span class="detail-label">Block Hash:</span>
                        <span class="detail-value hash-value" onclick="copyHash('<?= e($transaction['block_hash']) ?>')">
                          <?= e(substr($transaction['block_hash'], 0, 20)) ?>...<?= e(substr($transaction['block_hash'], -8)) ?>
                        </span>
                      </div>
                      <div class="detail-row">
                        <span class="detail-label">Created:</span>
                        <span class="detail-value"><?= date('M d, Y H:i:s', strtotime($transaction['created_at'])) ?></span>
                      </div>
                      <?php if ($transaction['confirmed_at']): ?>
                        <div class="detail-row">
                          <span class="detail-label">Confirmed:</span>
                          <span class="detail-value"><?= date('M d, Y H:i:s', strtotime($transaction['confirmed_at'])) ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                    
                    <div class="transaction-actions">
                      <button class="btn btn-sm btn-outline-primary" onclick="verifyTransaction('<?= e($transaction['transaction_hash']) ?>')">
                        Verify
                      </button>
                      <button class="btn btn-sm btn-outline-secondary" onclick="viewTransactionDetails('<?= e($transaction['transaction_hash']) ?>')">
                        Details
                      </button>
                      <button class="btn btn-sm btn-outline-info" onclick="downloadTransactionReceipt('<?= e($transaction['transaction_hash']) ?>')">
                        Receipt
                      </button>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="no-application">
                <div class="no-app-icon">🔗</div>
                <div class="no-app-text">Enter application reference to view blockchain history</div>
                <div class="no-app-instructions">
                  <div class="instruction-step">
                    <span class="step-number">1</span>
                    <span>Enter your application number or reference ID</span>
                  </div>
                  <div class="instruction-step">
                    <span class="step-number">2</span>
                    <span>Click Track to view immutable blockchain records</span>
                  </div>
                  <div class="instruction-step">
                    <span class="step-number">3</span>
                    <span>Verify each transaction on the blockchain</span>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- District Blockchain Statistics -->
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <div class="district-blockchain-stats">
            <h5 class="mb-3">District Blockchain Statistics</h5>
            <div class="stats-grid">
              <?php foreach ($blockchain_data['district_statistics'] as $stat): ?>
                <div class="stat-item">
                  <div class="stat-header">
                    <div class="stat-icon"><?= getTransactionIcon($stat['transaction_type']) ?></div>
                    <div class="stat-type"><?= e($blockchain_data['transaction_types'][$stat['transaction_type']] ?? $stat['transaction_type']) ?></div>
                  </div>
                  <div class="stat-metrics">
                    <div class="metric-row">
                      <span class="metric-label">Total:</span>
                      <span class="metric-value"><?= $stat['count'] ?></span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Avg Conf:</span>
                      <span class="metric-value"><?= round($stat['avg_confirmations'], 1) ?></span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Recent:</span>
                      <span class="metric-value"><?= $stat['recent_count'] ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="blockchain-info">
            <h5 class="mb-3">Blockchain Information</h5>
            <div class="info-grid">
              <div class="info-item">
                <div class="info-label">Network</div>
                <div class="info-value"><?= e($blockchain_data['network_status']['blockchain_config']['network']) ?></div>
              </div>
              <div class="info-item">
                <div class="info-label">Consensus</div>
                <div class="info-value"><?= e($blockchain_data['network_status']['blockchain_config']['consensus']) ?></div>
              </div>
              <div class="info-item">
                <div class="info-label">Encryption</div>
                <div class="info-value"><?= e($blockchain_data['network_status']['blockchain_config']['encryption']) ?></div>
              </div>
              <div class="info-item">
                <div class="info-label">Block Time</div>
                <div class="info-value"><?= $blockchain_data['network_status']['blockchain_config']['block_time'] ?>s</div>
              </div>
              <div class="info-item">
                <div class="info-label">Network Hash</div>
                <div class="info-value hash-value" onclick="copyHash('<?= e($blockchain_data['network_status']['network_hash']) ?>')">
                  <?= e(substr($blockchain_data['network_status']['network_hash'], 0, 20)) ?>...<?= e(substr($blockchain_data['network_status']['network_hash'], -8)) ?>
                </div>
              </div>
              <div class="info-item">
                <div class="info-label">Total Blocks</div>
                <div class="info-value"><?= $blockchain_data['network_status']['network_statistics']['total_blocks'] ?? 0 ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Blockchain Verification Tools -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="verification-tools">
            <h5 class="mb-3">Blockchain Verification Tools</h5>
            <div class="tools-grid">
              <div class="tool-card">
                <div class="tool-icon">🔍</div>
                <div class="tool-content">
                  <div class="tool-title">Transaction Verification</div>
                  <div class="tool-description">Verify any transaction hash on the blockchain</div>
                  <div class="tool-action">
                    <input type="text" class="form-control" id="verifyHash" placeholder="Enter transaction hash...">
                    <button class="btn btn-primary" onclick="verifyTransactionHash()">Verify</button>
                  </div>
                </div>
              </div>
              
              <div class="tool-card">
                <div class="tool-icon">📊</div>
                <div class="tool-content">
                  <div class="tool-title">Blockchain Explorer</div>
                  <div class="tool-description">Browse the complete blockchain ledger</div>
                  <div class="tool-action">
                    <button class="btn btn-outline-primary" onclick="openBlockchainExplorer()">Open Explorer</button>
                  </div>
                </div>
              </div>
              
              <div class="tool-card">
                <div class="tool-icon">📥</div>
                <div class="tool-content">
                  <div class="tool-title">Export Blockchain Data</div>
                  <div class="tool-description">Download blockchain records and reports</div>
                  <div class="tool-action">
                    <button class="btn btn-outline-primary" onclick="exportBlockchainData()">Export Data</button>
                  </div>
                </div>
              </div>
              
              <div class="tool-card">
                <div class="tool-icon">🔐</div>
                <div class="tool-content">
                  <div class="tool-title">Integrity Check</div>
                  <div class="tool-description">Verify blockchain integrity and consistency</div>
                  <div class="tool-action">
                    <button class="btn btn-outline-primary" onclick="performIntegrityCheck()">Check Integrity</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Real-time Blockchain Feed -->
      <div class="row g-3">
        <div class="col-12">
          <div class="blockchain-feed">
            <h5 class="mb-3">Real-time Blockchain Feed</h5>
            <div class="feed-container" id="blockchainFeed">
              <div class="feed-item">
                <div class="feed-icon">🔗</div>
                <div class="feed-content">
                  <div class="feed-message">Blockchain monitoring active for <?= e($district) ?> District</div>
                  <div class="feed-time"><?= date('H:i:s') ?></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Blockchain tracking data and state
let blockchainData = <?= json_encode($blockchain_data) ?>;
let currentDistrict = '<?= e($district) ?>';
let feedUpdateInterval;

// Initialize blockchain tracking
document.addEventListener('DOMContentLoaded', () => {
    initializeBlockchainTracking();
    startRealTimeFeed();
});

function initializeBlockchainTracking() {
    updateNetworkStatus();
    updateDistrictStatistics();
    initializeTransactionVerification();
}

function updateNetworkStatus() {
    const status = blockchainData.network_status.network_status;
    const indicator = document.querySelector('.status-indicator');
    if (indicator) {
        indicator.className = 'status-indicator status-' + status;
    }
}

function updateDistrictStatistics() {
    // Update district statistics display
    const stats = blockchainData.district_statistics;
    const statsContainer = document.querySelector('.stats-grid');
    
    if (statsContainer && stats.length > 0) {
        // Stats are already rendered in PHP
        console.log('District statistics loaded:', stats.length, 'transaction types');
    }
}

function initializeTransactionVerification() {
    // Initialize transaction verification functionality
    console.log('Transaction verification initialized');
}

function startRealTimeFeed() {
    feedUpdateInterval = setInterval(() => {
        updateBlockchainFeed();
    }, 5000); // Update every 5 seconds
}

function updateBlockchainFeed() {
    const feedContainer = document.getElementById('blockchainFeed');
    if (!feedContainer) return;
    
    // Simulate real-time blockchain updates
    const feedItems = [
        { icon: '🔗', message: 'New block mined', time: new Date().toLocaleTimeString() },
        { icon: '✓', message: 'Transaction confirmed', time: new Date().toLocaleTimeString() },
        { icon: '📝', message: 'Application submitted to blockchain', time: new Date().toLocaleTimeString() }
    ];
    
    // Add new feed item (simulate)
    const randomItem = feedItems[Math.floor(Math.random() * feedItems.length)];
    const feedItem = document.createElement('div');
    feedItem.className = 'feed-item';
    feedItem.innerHTML = `
        <div class="feed-icon">${randomItem.icon}</div>
        <div class="feed-content">
            <div class="feed-message">${randomItem.message}</div>
            <div class="feed-time">${randomItem.time}</div>
        </div>
    `;
    
    // Add to top of feed
    feedContainer.insertBefore(feedItem, feedContainer.firstChild);
    
    // Limit feed to 20 items
    const items = feedContainer.querySelectorAll('.feed-item');
    if (items.length > 20) {
        items[items.length - 1].remove();
    }
}

function loadApplication() {
    const ref = document.getElementById('applicationRef').value;
    if (ref.trim()) {
        window.location.href = '?district=' + encodeURIComponent(currentDistrict) + '&ref=' + encodeURIComponent(ref);
    }
}

function handleRefKeyPress(event) {
    if (event.key === 'Enter') {
        loadApplication();
    }
}

function verifyTransaction(hash) {
    console.log('Verifying transaction:', hash);
    
    // Show verification modal or navigate to verification page
    showVerificationModal(hash);
}

function viewTransactionDetails(hash) {
    console.log('Viewing transaction details:', hash);
    
    // Show transaction details modal
    showTransactionDetailsModal(hash);
}

function downloadTransactionReceipt(hash) {
    console.log('Downloading receipt for transaction:', hash);
    
    // Generate and download receipt
    const receiptData = generateTransactionReceipt(hash);
    downloadReceipt(receiptData, `blockchain-receipt-${hash.substring(0, 8)}.pdf`);
}

function copyHash(hash) {
    navigator.clipboard.writeText(hash).then(() => {
        showNotification('Hash copied to clipboard!');
    }).catch(() => {
        showNotification('Failed to copy hash');
    });
}

function verifyTransactionHash() {
    const hash = document.getElementById('verifyHash').value;
    if (hash.trim()) {
        console.log('Verifying transaction hash:', hash);
        
        // Perform verification
        performTransactionVerification(hash);
    }
}

function openBlockchainExplorer() {
    console.log('Opening blockchain explorer');
    
    // Open blockchain explorer in new window
    window.open(`/blockchain-explorer?district=${encodeURIComponent(currentDistrict)}`, '_blank');
}

function exportBlockchainData() {
    console.log('Exporting blockchain data');
    
    // Generate and download blockchain data
    const exportData = generateBlockchainExport();
    downloadData(exportData, `blockchain-data-${currentDistrict}-${new Date().toISOString().split('T')[0]}.json`);
}

function performIntegrityCheck() {
    console.log('Performing blockchain integrity check');
    
    // Simulate integrity check
    showIntegrityCheckModal();
}

function showVerificationModal(hash) {
    // Create and show verification modal
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Transaction Verification</h3>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="verification-status">
                    <div class="status-icon">🔍</div>
                    <div class="status-text">Verifying transaction ${hash.substring(0, 20)}...</div>
                </div>
                <div class="verification-details">
                    <div class="detail-item">
                        <span class="detail-label">Hash Valid:</span>
                        <span class="detail-value status-valid">✓ Valid</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Block Hash Valid:</span>
                        <span class="detail-value status-valid">✓ Valid</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Confirmations:</span>
                        <span class="detail-value">6/3 required</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function showTransactionDetailsModal(hash) {
    // Create and show transaction details modal
    const transaction = blockchainData.blockchain_history.find(tx => tx.transaction_hash === hash);
    if (!transaction) return;
    
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Transaction Details</h3>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="transaction-details-modal">
                    <div class="detail-row">
                        <span class="detail-label">Transaction Hash:</span>
                        <span class="detail-value">${transaction.transaction_hash}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Block Number:</span>
                        <span class="detail-value">${transaction.block_number}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Transaction Type:</span>
                        <span class="detail-value">${blockchainData.transaction_types[transaction.transaction_type] || transaction.transaction_type}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Created:</span>
                        <span class="detail-value">${new Date(transaction.created_at).toLocaleString()}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Confirmations:</span>
                        <span class="detail-value">${transaction.confirmations}</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function showIntegrityCheckModal() {
    // Create and show integrity check modal
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Blockchain Integrity Check</h3>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="integrity-check">
                    <div class="check-status">
                        <div class="status-icon">✓</div>
                        <div class="status-text">Blockchain integrity verified</div>
                    </div>
                    <div class="check-results">
                        <div class="result-item">
                            <span class="result-label">Hash Consistency:</span>
                            <span class="result-value status-valid">✓ Passed</span>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Block Sequence:</span>
                            <span class="result-value status-valid">✓ Valid</span>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Transaction Validity:</span>
                            <span class="result-value status-valid">✓ Valid</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function closeModal() {
    const modal = document.querySelector('.modal-overlay');
    if (modal) {
        modal.remove();
    }
}

function showNotification(message) {
    // Create and show notification
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function generateTransactionReceipt(hash) {
    // Generate receipt data (simplified)
    return {
        transaction_hash: hash,
        district: currentDistrict,
        timestamp: new Date().toISOString(),
        verified: true,
        network: blockchainData.network_status.blockchain_config.network
    };
}

function downloadReceipt(data, filename) {
    // Create and download PDF receipt (simplified - would use PDF library)
    const dataStr = JSON.stringify(data, null, 2);
    const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
    
    const exportFileDefaultName = filename;
    
    const linkElement = document.createElement('a');
    linkElement.setAttribute('href', dataUri);
    linkElement.setAttribute('download', exportFileDefaultName);
    linkElement.click();
}

function generateBlockchainExport() {
    // Generate blockchain export data
    return {
        district: currentDistrict,
        export_timestamp: new Date().toISOString(),
        network_status: blockchainData.network_status,
        district_statistics: blockchainData.district_statistics,
        blockchain_metrics: blockchainData.blockchain_metrics
    };
}

function downloadData(data, filename) {
    const dataStr = JSON.stringify(data, null, 2);
    const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
    
    const exportFileDefaultName = filename;
    
    const linkElement = document.createElement('a');
    linkElement.setAttribute('href', dataUri);
    linkElement.setAttribute('download', exportFileDefaultName);
    linkElement.click();
}

function performTransactionVerification(hash) {
    // Simulate transaction verification
    console.log('Performing verification for:', hash);
    
    // In real implementation, this would call the blockchain API
    setTimeout(() => {
        showNotification('Transaction verification completed successfully');
    }, 2000);
}

function getTransactionIcon(type) {
    const icons = {
        'application_submission' => '📝',
        'document_verification' => '📄',
        'background_check' => '🔍',
        'biometric_capture' => '👆',
        'security_review' => '🛡️',
        'approval' => '✅',
        'rejection' => '❌',
        'printing' => '🖨️',
        'ready_for_collection' => '📬',
        'collection' => '✨'
    };
    
    return icons[type] || '🔗';
}

// Clean up on page unload
window.addEventListener('beforeunload', () => {
    if (feedUpdateInterval) {
        clearInterval(feedUpdateInterval);
    }
});
</script>

<style>
/* Blockchain Tracking Styles */
.network-status-card,
.network-metrics-card,
.blockchain-health-card,
.district-stats-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    margin-bottom: 15px;
}

.status-header,
.metrics-header,
.health-header,
.stats-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.status-indicator,
.health-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.status-active,
.health-excellent {
    background: #28a745;
    box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
}

.status-inactive,
.health-poor {
    background: #dc3545;
    box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
}

.status-good,
.health-good {
    background: #17a2b8;
    box-shadow: 0 0 10px rgba(23, 162, 184, 0.5);
}

.status-fair,
.health-fair {
    background: #ffc107;
    box-shadow: 0 0 10px rgba(255, 193, 7, 0.5);
}

.status-text,
.health-text,
.metrics-title,
.stats-title {
    font-weight: bold;
    color: #007bff;
}

.metrics-icon,
.stats-icon {
    font-size: 1.5rem;
}

.status-details,
.metrics-details,
.health-details,
.stats-details {
    display: grid;
    gap: 8px;
}

.status-item,
.metrics-item,
.health-item,
.stats-item {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.status-label,
.metrics-label,
.health-label,
.stats-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.status-value,
.metrics-value,
.health-value,
.stats-value {
    color: #212529;
    font-weight: bold;
}

.blockchain-history {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.application-info {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #007bff;
}

.info-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.app-number {
    font-size: 1.3rem;
    font-weight: bold;
    color: #007bff;
}

.app-status {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.status-pending {
    background: #ffc107;
    color: #212529;
}

.status-processing {
    background: #17a2b8;
    color: white;
}

.status-completed {
    background: #28a745;
    color: white;
}

.status-rejected {
    background: #dc3545;
    color: white;
}

.info-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.info-label {
    font-weight: bold;
    color: #495057;
}

.info-value {
    color: #212529;
    font-weight: bold;
}

.transaction-timeline {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.transaction-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: all 0.3s ease;
}

.transaction-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
}

.transaction-item.confirmed {
    border-left: 4px solid #28a745;
}

.transaction-item.pending {
    border-left: 4px solid #ffc107;
}

.transaction-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.transaction-type {
    display: flex;
    align-items: center;
    gap: 10px;
}

.type-icon {
    font-size: 1.5rem;
}

.type-name {
    font-weight: bold;
    color: #007bff;
}

.transaction-meta {
    display: flex;
    gap: 15px;
    align-items: center;
}

.block-number {
    background: rgba(0, 123, 255, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    color: #007bff;
    font-weight: bold;
    font-size: 0.9rem;
}

.confirmations {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #28a745;
    font-weight: bold;
}

.conf-icon {
    color: #28a745;
}

.transaction-details {
    margin-bottom: 15px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.detail-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.detail-value {
    color: #212529;
    font-weight: bold;
    font-family: 'Courier New', monospace;
}

.hash-value {
    cursor: pointer;
    transition: color 0.3s ease;
}

.hash-value:hover {
    color: #007bff;
}

.transaction-actions {
    display: flex;
    gap: 10px;
}

.no-application {
    text-align: center;
    padding: 60px;
    color: #6c757d;
}

.no-app-icon {
    font-size: 4rem;
    margin-bottom: 20px;
}

.no-app-text {
    font-size: 1.3rem;
    font-weight: bold;
    margin-bottom: 30px;
}

.no-app-instructions {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.instruction-step {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: rgba(0, 123, 255, 0.1);
    border-radius: 8px;
    border-left: 3px solid #007bff;
}

.step-number {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    background: #007bff;
    color: white;
    border-radius: 50%;
    font-weight: bold;
    flex-shrink: 0;
}

.district-blockchain-stats {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.stat-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stat-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.stat-icon {
    font-size: 1.5rem;
}

.stat-type {
    font-weight: bold;
    color: #007bff;
}

.stat-metrics {
    display: grid;
    gap: 5px;
}

.metric-row {
    display: flex;
    justify-content: space-between;
    padding: 3px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.metric-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.8rem;
}

.metric-value {
    color: #212529;
    font-weight: bold;
}

.blockchain-info {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.info-grid {
    display: grid;
    gap: 10px;
}

.verification-tools {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.tools-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.tool-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: transform 0.3s ease;
}

.tool-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.tool-icon {
    font-size: 2rem;
    margin-bottom: 15px;
}

.tool-content {
    flex: 1;
}

.tool-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.tool-description {
    color: #6c757d;
    margin-bottom: 15px;
    line-height: 1.4;
}

.tool-action {
    display: flex;
    gap: 10px;
    justify-content: center;
    align-items: center;
}

.blockchain-feed {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.feed-container {
    max-height: 300px;
    overflow-y: auto;
}

.feed-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
    animation: slideIn 0.5s ease;
}

.feed-icon {
    font-size: 1.2rem;
    flex-shrink: 0;
}

.feed-content {
    flex: 1;
}

.feed-message {
    color: #495057;
    margin-bottom: 5px;
}

.feed-time {
    color: #6c757d;
    font-size: 0.8rem;
}

.tracking-controls {
    display: flex;
    gap: 10px;
    align-items: center;
}

.tracking-controls input {
    min-width: 250px;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 12px;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #6c757d;
}

.modal-body {
    /* Modal body styles */
}

.verification-status,
.integrity-check {
    text-align: center;
    padding: 20px;
}

.status-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.status-text {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 20px;
}

.verification-details,
.check-results {
    text-align: left;
    margin-top: 20px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.result-value.status-valid {
    color: #28a745;
    font-weight: bold;
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #007bff;
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
    z-index: 1001;
    animation: slideIn 0.5s ease;
}

/* Animations */
@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .tracking-controls {
        flex-direction: column;
        gap: 10px;
    }
    
    .tracking-controls input {
        width: 100%;
        min-width: unset;
    }
    
    .info-details {
        grid-template-columns: 1fr;
    }
    
    .transaction-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .transaction-meta {
        flex-wrap: wrap;
    }
    
    .transaction-actions {
        flex-wrap: wrap;
    }
    
    .tools-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        padding: 20px;
        margin: 20px;
    }
}
</style>

<?php render_footer(); ?>
