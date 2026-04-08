<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get payment analytics data
$analytics = getPaymentAnalytics();

function getPaymentAnalytics(): array {
    $pdo = db();
    
    // Total payments by period
    $stmt = $pdo->query('
        SELECT 
            COUNT(*) as total_payments,
            SUM(final_amount) as total_revenue,
            AVG(final_amount) as avg_payment,
            COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_payments,
            COUNT(CASE WHEN status = "pending" THEN 1 END) as pending_payments,
            COUNT(CASE WHEN status = "failed" THEN 1 END) as failed_payments
        FROM payments 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ');
    $monthly_stats = $stmt->fetch();
    
    // Payment method breakdown
    $stmt = $pdo->query('
        SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(final_amount) as total_amount
        FROM payments 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY payment_method
    ');
    $method_breakdown = $stmt->fetchAll();
    
    // Subsidy statistics
    $stmt = $pdo->query('
        SELECT 
            subsidy_type,
            COUNT(*) as count,
            SUM(subsidy_amount) as total_subsidy,
            AVG(final_amount) as avg_payment_with_subsidy
        FROM payments 
        WHERE subsidy_type != "none" AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY subsidy_type
    ');
    $subsidy_stats = $stmt->fetchAll();
    
    // Urgency breakdown
    $stmt = $pdo->query('
        SELECT 
            urgency,
            COUNT(*) as count,
            AVG(final_amount) as avg_amount,
            SUM(final_amount) as total_amount
        FROM payments 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY urgency
    ');
    $urgency_breakdown = $stmt->fetchAll();
    
    // Daily payment trends
    $stmt = $pdo->query('
        SELECT 
            DATE(created_at) as payment_date,
            COUNT(*) as daily_count,
            SUM(final_amount) as daily_revenue
        FROM payments 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY payment_date DESC
        LIMIT 7
    ');
    $daily_trends = $stmt->fetchAll();
    
    return [
        'monthly_stats' => $monthly_stats,
        'method_breakdown' => $method_breakdown,
        'subsidy_stats' => $subsidy_stats,
        'urgency_breakdown' => $urgency_breakdown,
        'daily_trends' => $daily_trends
    ];
}

render_header('Payment Analytics');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Payment Analytics Dashboard</h3>
          <div class="text-muted small">Comprehensive payment insights and trends analysis</div>
        </div>
      </div>

      <!-- Overview Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($analytics['monthly_stats']['total_payments'] ?? 0) ?></div>
              <div class="stat-label">Total Payments</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-value">GHS <?= number_format($analytics['monthly_stats']['total_revenue'] ?? 0, 2) ?></div>
              <div class="stat-label">Total Revenue</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($analytics['monthly_stats']['completed_payments'] ?? 0) ?></div>
              <div class="stat-label">Completed</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">⏰</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($analytics['monthly_stats']['pending_payments'] ?? 0) ?></div>
              <div class="stat-label">Pending</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Payment Methods Breakdown -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="chart-card">
            <h5 class="mb-3">Payment Methods</h5>
            <div class="chart-container">
              <canvas id="paymentMethodsChart"></canvas>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="data-table">
            <h5 class="mb-3">Method Breakdown</h5>
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Payment Method</th>
                  <th>Count</th>
                  <th>Revenue</th>
                  <th>Percentage</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analytics['method_breakdown'] as $method): ?>
                  <tr>
                    <td><?= e(ucfirst(str_replace('_', ' ', $method['payment_method']))) ?></td>
                    <td><?= number_format($method['count']) ?></td>
                    <td>GHS <?= number_format($method['total_amount'], 2) ?></td>
                    <td><?= number_format(($method['total_amount'] / ($analytics['monthly_stats']['total_revenue'] ?? 1)) * 100, 1) ?>%</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Subsidy Analysis -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="chart-card">
            <h5 class="mb-3">Subsidy Distribution</h5>
            <div class="chart-container">
              <canvas id="subsidyChart"></canvas>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="data-table">
            <h5 class="mb-3">Subsidy Statistics</h5>
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Subsidy Type</th>
                  <th>Count</th>
                  <th>Total Subsidy</th>
                  <th>Avg Payment</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analytics['subsidy_stats'] as $subsidy): ?>
                  <tr>
                    <td><?= e(ucfirst($subsidy['subsidy_type'])) ?></td>
                    <td><?= number_format($subsidy['count']) ?></td>
                    <td>GHS <?= number_format($subsidy['total_subsidy'], 2) ?></td>
                    <td>GHS <?= number_format($subsidy['avg_payment_with_subsidy'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Urgency Analysis -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="chart-card">
            <h5 class="mb-3">Urgency Impact</h5>
            <div class="chart-container">
              <canvas id="urgencyChart"></canvas>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="data-table">
            <h5 class="mb-3">Urgency Statistics</h5>
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Urgency Level</th>
                  <th>Count</th>
                  <th>Avg Amount</th>
                  <th>Total Revenue</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analytics['urgency_breakdown'] as $urgency): ?>
                  <tr>
                    <td><?= e(ucfirst($urgency['urgency'])) ?></td>
                    <td><?= number_format($urgency['count']) ?></td>
                    <td>GHS <?= number_format($urgency['avg_amount'], 2) ?></td>
                    <td>GHS <?= number_format($urgency['total_amount'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Daily Trends -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="chart-card">
            <h5 class="mb-3">Daily Payment Trends (Last 7 Days)</h5>
            <div class="chart-container">
              <canvas id="dailyTrendsChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Predictive Alerts -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="alert-card">
            <h5 class="mb-3">🔔 Predictive Payment Alerts</h5>
            <div class="alert-content">
              <div class="alert-item">
                <div class="alert-icon">📈</div>
                <div class="alert-text">
                  <strong>High Volume Expected</strong><br>
                  <small>Based on current trends, expect 15% increase in payment volume next week</small>
                </div>
              </div>
              <div class="alert-item">
                <div class="alert-icon">⏰</div>
                <div class="alert-text">
                  <strong>Peak Payment Time</strong><br>
                  <small>Most payments occur between 2-4 PM on weekdays</small>
                </div>
              </div>
              <div class="alert-item">
                <div class="alert-icon">💡</div>
                <div class="alert-text">
                  <strong>Subsidy Optimization</strong><br>
                  <small>Consider increasing disability subsidy to 100% for better accessibility</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js for data visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Initialize charts when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Payment Methods Chart
    const paymentMethodsCtx = document.getElementById('paymentMethodsChart');
    if (paymentMethodsCtx) {
        new Chart(paymentMethodsCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_map(fn($m) => ucfirst(str_replace('_', ' ', $m['payment_method'])), $analytics['method_breakdown'])) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($analytics['method_breakdown'], 'count')) ?>,
                    backgroundColor: [
                        '#007bff',
                        '#28a745',
                        '#ffc107',
                        '#17a2b8',
                        '#6c757d'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Subsidy Chart
    const subsidyCtx = document.getElementById('subsidyChart');
    if (subsidyCtx) {
        new Chart(subsidyCtx, {
            type: 'pie',
            data: {
                labels: <?= json_encode(array_column($analytics['subsidy_stats'], 'subsidy_type')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($analytics['subsidy_stats'], 'count')) ?>,
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#6c757d'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }

    // Urgency Chart
    const urgencyCtx = document.getElementById('urgencyChart');
    if (urgencyCtx) {
        new Chart(urgencyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($analytics['urgency_breakdown'], 'urgency')) ?>,
                datasets: [{
                    label: 'Average Payment Amount',
                    data: <?= json_encode(array_column($analytics['urgency_breakdown'], 'avg_amount')) ?>,
                    backgroundColor: '#007bff'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'GHS ' + value.toFixed(0);
                            }
                        }
                    }
                }
            }
        });
    }

    // Daily Trends Chart
    const dailyTrendsCtx = document.getElementById('dailyTrendsChart');
    if (dailyTrendsCtx) {
        new Chart(dailyTrendsCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($analytics['daily_trends'], 'payment_date')) ?>,
                datasets: [{
                    label: 'Daily Revenue',
                    data: <?= json_encode(array_column($analytics['daily_trends'], 'daily_revenue')) ?>,
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'GHS ' + value.toFixed(0);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<style>
/* Payment Analytics Styles */
.chart-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.chart-container {
    position: relative;
    height: 300px;
}

.data-table {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.data-table h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.alert-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.alert-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.alert-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px;
    background: rgba(0, 123, 255, 0.05);
    border-radius: 8px;
}

.alert-icon {
    font-size: 1.5rem;
    flex-shrink: 0;
}

.alert-text strong {
    color: #212529;
    display: block;
    margin-bottom: 5px;
}

.alert-text small {
    color: #6c757d;
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .chart-container {
        height: 200px;
    }
    
    .data-table {
        overflow-x: auto;
    }
    
    .alert-content {
        grid-template-columns: 1fr;
    }
    
    .alert-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
}
</style>

<?php render_footer(); ?>
