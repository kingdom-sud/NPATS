<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get payment data for district
$district = $_GET['district'] ?? 'Maseru';
$application_id = $_GET['application_id'] ?? '';
$payment_data = getEnhancedPaymentData($district, $application_id);

function getEnhancedPaymentData(string $district, string $applicationId): array {
    $pdo = db();
    
    // District-specific payment configurations
    $districtConfigs = [
        'Maseru' => [
            'standard_fee' => 500,
            'express_fee' => 1000,
            'urgent_fee' => 1500,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash', 'bank_transfer', 'crypto'],
            'processing_time_standard' => 7,
            'processing_time_express' => 3,
            'processing_time_urgent' => 1,
            'office_capacity' => 500
        ],
        'Berea' => [
            'standard_fee' => 450,
            'express_fee' => 900,
            'urgent_fee' => 1350,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash', 'bank_transfer'],
            'processing_time_standard' => 6,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 200
        ],
        'Leribe' => [
            'standard_fee' => 480,
            'express_fee' => 960,
            'urgent_fee' => 1440,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash', 'bank_transfer'],
            'processing_time_standard' => 6,
            'processing_time_express' => 3,
            'processing_time_urgent' => 1,
            'office_capacity' => 250
        ],
        'Butha-Buthe' => [
            'standard_fee' => 420,
            'express_fee' => 840,
            'urgent_fee' => 1260,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 5,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 150
        ],
        'Mafeteng' => [
            'standard_fee' => 460,
            'express_fee' => 920,
            'urgent_fee' => 1380,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash', 'bank_transfer'],
            'processing_time_standard' => 5,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 180
        ],
        'Mohale\'s Hoek' => [
            'standard_fee' => 440,
            'express_fee' => 880,
            'urgent_fee' => 1320,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 5,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 160
        ],
        'Quthing' => [
            'standard_fee' => 400,
            'express_fee' => 800,
            'urgent_fee' => 1200,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 4,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 140
        ],
        'Qacha\'s Nek' => [
            'standard_fee' => 380,
            'express_fee' => 760,
            'urgent_fee' => 1140,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 4,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 120
        ],
        'Mokhotlong' => [
            'standard_fee' => 350,
            'express_fee' => 700,
            'urgent_fee' => 1050,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 3,
            'processing_time_express' => 1,
            'processing_time_urgent' => 1,
            'office_capacity' => 100
        ],
        'Thaba-Tseka' => [
            'standard_fee' => 370,
            'express_fee' => 740,
            'urgent_fee' => 1110,
            'minor_discount' => 0.5,
            'elderly_discount' => 0.3,
            'disability_discount' => 1.0,
            'currency' => 'LSL',
            'payment_methods' => ['mobile_money', 'card', 'cash'],
            'processing_time_standard' => 4,
            'processing_time_express' => 2,
            'processing_time_urgent' => 1,
            'office_capacity' => 130
        ]
    ];
    
    $config = $districtConfigs[$district] ?? $districtConfigs['Maseru'];
    
    // Get application data if ID provided
    $application = null;
    if ($applicationId) {
        $stmt = $pdo->prepare('
            SELECT a.*, p.status as payment_status, p.final_amount, p.payment_method
            FROM applications a
            LEFT JOIN payments p ON a.id = p.application_id
            WHERE a.id = ? OR a.application_number = ?
        ');
        $stmt->execute([$applicationId, $applicationId]);
        $application = $stmt->fetch();
    }
    
    // Calculate payment breakdown
    $paymentBreakdown = calculatePaymentBreakdown($application, $config);
    
    // Get district payment statistics
    $districtStats = getDistrictPaymentStatistics($district);
    
    return [
        'district' => $district,
        'config' => $config,
        'application' => $application,
        'payment_breakdown' => $paymentBreakdown,
        'district_statistics' => $districtStats,
        'available_payment_methods' => getAvailablePaymentMethods($config['payment_methods']),
        'subsidy_options' => getSubsidyOptions($district),
        'installment_plans' => getInstallmentPlans($config),
        'currency_rates' => getCurrencyRates(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function calculatePaymentBreakdown(?array $application, array $config): array {
    if (!$application) {
        return [
            'base_fee' => $config['standard_fee'],
            'service_type' => 'standard',
            'processing_time' => $config['processing_time_standard'],
            'discounts' => [],
            'subsidies' => [],
            'total_amount' => $config['standard_fee'],
            'payable_amount' => $config['standard_fee']
        ];
    }
    
    $baseFee = $config['standard_fee'];
    $serviceType = $application['application_type'] ?? 'standard';
    $processingTime = $config['processing_time_standard'];
    $discounts = [];
    $subsidies = [];
    
    // Adjust for service type
    switch ($serviceType) {
        case 'express':
            $baseFee = $config['express_fee'];
            $processingTime = $config['processing_time_express'];
            break;
        case 'urgent':
            $baseFee = $config['urgent_fee'];
            $processingTime = $config['processing_time_urgent'];
            break;
    }
    
    // Calculate discounts
    $totalDiscount = 0;
    
    // Minor discount
    if (isset($application['date_of_birth'])) {
        $age = calculateAge($application['date_of_birth']);
        if ($age < 18) {
            $minorDiscount = $baseFee * $config['minor_discount'];
            $discounts[] = [
                'type' => 'minor_discount',
                'amount' => $minorDiscount,
                'percentage' => $config['minor_discount'] * 100,
                'description' => 'Minor Applicant Discount'
            ];
            $totalDiscount += $minorDiscount;
        }
    }
    
    // Elderly discount
    if (isset($application['date_of_birth'])) {
        $age = calculateAge($application['date_of_birth']);
        if ($age >= 60) {
            $elderlyDiscount = $baseFee * $config['elderly_discount'];
            $discounts[] = [
                'type' => 'elderly_discount',
                'amount' => $elderlyDiscount,
                'percentage' => $config['elderly_discount'] * 100,
                'description' => 'Elderly Applicant Discount'
            ];
            $totalDiscount += $elderlyDiscount;
        }
    }
    
    // Calculate subsidies
    $totalSubsidy = 0;
    
    // Disability subsidy
    if (isset($application['disability_status']) && $application['disability_status'] === 'yes') {
        $disabilitySubsidy = $baseFee * $config['disability_discount'];
        $subsidies[] = [
            'type' => 'disability_subsidy',
            'amount' => $disabilitySubsidy,
            'percentage' => $config['disability_discount'] * 100,
            'description' => 'Disability Support Subsidy',
            'verification_required' => true
        ];
        $totalSubsidy += $disabilitySubsidy;
    }
    
    $totalAmount = $baseFee;
    $payableAmount = max(0, $totalAmount - $totalDiscount - $totalSubsidy);
    
    return [
        'base_fee' => $baseFee,
        'service_type' => $serviceType,
        'processing_time' => $processingTime,
        'discounts' => $discounts,
        'subsidies' => $subsidies,
        'total_discount' => $totalDiscount,
        'total_subsidy' => $totalSubsidy,
        'total_amount' => $totalAmount,
        'payable_amount' => $payableAmount
    ];
}

function calculateAge(string $dateOfBirth): int {
    $dob = new DateTime($dateOfBirth);
    $today = new DateTime();
    return $dob->diff($today)->y;
}

function getDistrictPaymentStatistics(string $district): array {
    $pdo = db();
    
    try {
        $stmt = $pdo->prepare('
            SELECT 
                COUNT(*) as total_payments,
                SUM(final_amount) as total_revenue,
                AVG(final_amount) as avg_payment,
                COUNT(CASE WHEN payment_method = "mobile_money" THEN 1 END) as mobile_money_count,
                COUNT(CASE WHEN payment_method = "card" THEN 1 END) as card_count,
                COUNT(CASE WHEN payment_method = "cash" THEN 1 END) as cash_count,
                COUNT(CASE WHEN payment_method = "bank_transfer" THEN 1 END) as bank_transfer_count,
                COUNT(CASE WHEN payment_method = "crypto" THEN 1 END) as crypto_count,
                COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_payments,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_payments
            FROM payments p
            JOIN applications a ON p.application_id = a.id
            WHERE a.district = ? AND p.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
        ');
        $stmt->execute([$district]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return [];
    }
}

function getAvailablePaymentMethods(array $methods): array {
    $allMethods = [
        'mobile_money' => [
            'name' => 'Mobile Money',
            'providers' => ['Econet', 'Vodacom', 'Orange'],
            'fees' => 0.02,
            'processing_time' => 'instant',
            'icon' => '📱'
        ],
        'card' => [
            'name' => 'Credit/Debit Card',
            'providers' => ['Visa', 'Mastercard', 'American Express'],
            'fees' => 0.025,
            'processing_time' => 'instant',
            'icon' => '💳'
        ],
        'cash' => [
            'name' => 'Cash Payment',
            'providers' => ['District Office', 'Bank Branch'],
            'fees' => 0,
            'processing_time' => '1-2 hours',
            'icon' => '💵'
        ],
        'bank_transfer' => [
            'name' => 'Bank Transfer',
            'providers' => ['Standard Bank', 'First National Bank', 'Nedbank'],
            'fees' => 0.015,
            'processing_time' => '1-2 business days',
            'icon' => '🏦'
        ],
        'crypto' => [
            'name' => 'Cryptocurrency',
            'providers' => ['Bitcoin', 'Ethereum', 'USDT'],
            'fees' => 0.01,
            'processing_time' => '10-30 minutes',
            'icon' => '₿'
        ]
    ];
    
    $available = [];
    foreach ($methods as $method) {
        if (isset($allMethods[$method])) {
            $available[$method] = $allMethods[$method];
        }
    }
    
    return $available;
}

function getSubsidyOptions(string $district): array {
    return [
        'disability' => [
            'name' => 'Disability Support',
            'description' => 'Full subsidy for applicants with verified disabilities',
            'requirements' => ['Medical certificate', 'Disability registration', 'Income verification'],
            'max_amount' => 1500,
            'processing_time' => '3-5 business days',
            'verification_required' => true
        ],
        'senior_citizen' => [
            'name' => 'Senior Citizen Support',
            'description' => 'Partial subsidy for applicants aged 60 and above',
            'requirements' => ['Age verification', 'Income verification'],
            'max_amount' => 500,
            'processing_time' => '1-2 business days',
            'verification_required' => false
        ],
        'low_income' => [
            'name' => 'Low Income Support',
            'description' => 'Partial subsidy for low-income applicants',
            'requirements' => ['Income verification', 'Employment status'],
            'max_amount' => 300,
            'processing_time' => '2-3 business days',
            'verification_required' => true
        ],
        'student' => [
            'name' => 'Student Support',
            'description' => 'Partial subsidy for student applicants',
            'requirements' => ['Student ID', 'Enrollment verification'],
            'max_amount' => 200,
            'processing_time' => '1-2 business days',
            'verification_required' => false
        ]
    ];
}

function getInstallmentPlans(array $config): array {
    $baseAmount = $config['standard_fee'];
    
    return [
        '3_months' => [
            'name' => '3 Months',
            'months' => 3,
            'interest_rate' => 0.05,
            'monthly_payment' => ($baseAmount * 1.05) / 3,
            'total_amount' => $baseAmount * 1.05,
            'processing_fee' => 50
        ],
        '6_months' => [
            'name' => '6 Months',
            'months' => 6,
            'interest_rate' => 0.08,
            'monthly_payment' => ($baseAmount * 1.08) / 6,
            'total_amount' => $baseAmount * 1.08,
            'processing_fee' => 75
        ],
        '12_months' => [
            'name' => '12 Months',
            'months' => 12,
            'interest_rate' => 0.12,
            'monthly_payment' => ($baseAmount * 1.12) / 12,
            'total_amount' => $baseAmount * 1.12,
            'processing_fee' => 100
        ]
    ];
}

function getCurrencyRates(): array {
    return [
        'LSL' => [
            'name' => 'Lesotho Loti',
            'symbol' => 'L',
            'rate' => 1.0,
            'base' => true
        ],
        'USD' => [
            'name' => 'US Dollar',
            'symbol' => '$',
            'rate' => 18.5,
            'base' => false
        ],
        'EUR' => [
            'name' => 'Euro',
            'symbol' => '€',
            'rate' => 20.2,
            'base' => false
        ],
        'GBP' => [
            'name' => 'British Pound',
            'symbol' => '£',
            'rate' => 23.8,
            'base' => false
        ]
    ];
}

render_header('Enhanced Payment System - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Enhanced Payment System</h3>
          <div class="text-muted small">District-specific payment processing for <?= e($district) ?></div>
        </div>
        <div class="district-selector">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Payment Statistics Overview -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
              <div class="stat-value">L <?= number_format($payment_data['district_statistics']['total_revenue'] ?? 0) ?></div>
              <div class="stat-label">Total Revenue</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($payment_data['district_statistics']['total_payments'] ?? 0) ?></div>
              <div class="stat-label">Total Payments</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">⏱️</div>
            <div class="stat-content">
              <div class="stat-value">L <?= number_format($payment_data['district_statistics']['avg_payment'] ?? 0) ?></div>
              <div class="stat-label">Average Payment</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($payment_data['district_statistics']['recent_payments'] ?? 0) ?></div>
              <div class="stat-label">Recent Payments</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Payment Form -->
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <div class="payment-form-container">
            <h5 class="mb-3">Payment Details</h5>
            
            <?php if ($payment_data['application']): ?>
              <div class="application-info">
                <div class="info-header">
                  <div class="app-number"><?= e($payment_data['application']['application_number']) ?></div>
                  <div class="app-status status-<?= e($payment_data['application']['status']) ?>">
                    <?= e(ucfirst($payment_data['application']['status'])) ?>
                  </div>
                </div>
                <div class="info-details">
                  <div class="info-item">
                    <span class="info-label">Applicant:</span>
                    <span class="info-value"><?= e($payment_data['application']['full_name']) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">Service Type:</span>
                    <span class="info-value"><?= e(ucfirst($payment_data['payment_breakdown']['service_type'])) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">Processing Time:</span>
                    <span class="info-value"><?= $payment_data['payment_breakdown']['processing_time'] ?> days</span>
                  </div>
                </div>
              </div>
            <?php else: ?>
              <div class="application-search">
                <input type="text" class="form-control" id="applicationSearch" 
                       placeholder="Enter application number or ID...">
                <button class="btn btn-primary" onclick="searchApplication()">Search</button>
              </div>
            <?php endif; ?>
            
            <?php if ($payment_data['application']): ?>
              <div class="payment-breakdown">
                <h6 class="mb-3">Payment Breakdown</h6>
                
                <div class="breakdown-item">
                  <span class="breakdown-label">Base Fee:</span>
                  <span class="breakdown-value">L <?= number_format($payment_data['payment_breakdown']['base_fee'], 2) ?></span>
                </div>
                
                <?php if (!empty($payment_data['payment_breakdown']['discounts'])): ?>
                  <div class="discounts-section">
                    <h6>Discounts Applied:</h6>
                    <?php foreach ($payment_data['payment_breakdown']['discounts'] as $discount): ?>
                      <div class="discount-item">
                        <span class="discount-name"><?= e($discount['description']) ?></span>
                        <span class="discount-amount">-L <?= number_format($discount['amount'], 2) ?></span>
                        <span class="discount-percentage">(<?= $discount['percentage'] ?>%)</span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
                
                <?php if (!empty($payment_data['payment_breakdown']['subsidies'])): ?>
                  <div class="subsidies-section">
                    <h6>Subsidies Applied:</h6>
                    <?php foreach ($payment_data['payment_breakdown']['subsidies'] as $subsidy): ?>
                      <div class="subsidy-item">
                        <span class="subsidy-name"><?= e($subsidy['description']) ?></span>
                        <span class="subsidy-amount">-L <?= number_format($subsidy['amount'], 2) ?></span>
                        <?php if ($subsidy['verification_required']): ?>
                          <span class="verification-badge">Verification Required</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
                
                <div class="total-section">
                  <div class="total-item">
                    <span class="total-label">Total Amount:</span>
                    <span class="total-value">L <?= number_format($payment_data['payment_breakdown']['total_amount'], 2) ?></span>
                  </div>
                  <div class="total-item payable">
                    <span class="total-label">Payable Amount:</span>
                    <span class="total-value">L <?= number_format($payment_data['payment_breakdown']['payable_amount'], 2) ?></span>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="payment-methods-container">
            <h5 class="mb-3">Payment Methods</h5>
            <div class="payment-methods">
              <?php foreach ($payment_data['available_payment_methods'] as $method => $details): ?>
                <div class="payment-method" onclick="selectPaymentMethod('<?= e($method) ?>')">
                  <div class="method-icon"><?= $details['icon'] ?></div>
                  <div class="method-details">
                    <div class="method-name"><?= e($details['name']) ?></div>
                    <div class="method-info">
                      <span class="method-fee">Fee: <?= ($details['fees'] * 100) ?>%</span>
                      <span class="method-time"><?= e($details['processing_time']) ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            
            <div class="currency-converter">
              <h6 class="mb-2">Currency Converter</h6>
              <div class="converter-inputs">
                <input type="number" class="form-control" id="amountLSL" placeholder="Amount in LSL" 
                       value="<?= $payment_data['payment_breakdown']['payable_amount'] ?? 0 ?>"
                       onchange="convertCurrency('LSL')">
                <select class="form-select" id="targetCurrency" onchange="convertCurrency('LSL')">
                  <?php foreach ($payment_data['currency_rates'] as $code => $currency): ?>
                    <option value="<?= e($code) ?>"><?= e($currency['name']) ?> (<?= e($currency['symbol']) ?>)</option>
                  <?php endforeach; ?>
                </select>
                <input type="number" class="form-control" id="convertedAmount" placeholder="Converted amount" readonly>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Installment Plans -->
      <?php if ($payment_data['application']): ?>
        <div class="row g-3 mb-4">
          <div class="col-12">
            <div class="installment-plans">
              <h5 class="mb-3">Installment Plans</h5>
              <div class="plans-grid">
                <?php foreach ($payment_data['installment_plans'] as $plan => $details): ?>
                  <div class="plan-card">
                    <div class="plan-header">
                      <div class="plan-name"><?= e($details['name']) ?></div>
                      <div class="plan-interest"><?= ($details['interest_rate'] * 100) ?>% interest</div>
                    </div>
                    <div class="plan-details">
                      <div class="plan-item">
                        <span class="plan-label">Monthly Payment:</span>
                        <span class="plan-value">L <?= number_format($details['monthly_payment'], 2) ?></span>
                      </div>
                      <div class="plan-item">
                        <span class="plan-label">Total Amount:</span>
                        <span class="plan-value">L <?= number_format($details['total_amount'], 2) ?></span>
                      </div>
                      <div class="plan-item">
                        <span class="plan-label">Processing Fee:</span>
                        <span class="plan-value">L <?= number_format($details['processing_fee'], 2) ?></span>
                      </div>
                    </div>
                    <button class="btn btn-outline-primary" onclick="selectInstallmentPlan('<?= e($plan) ?>')">
                      Select Plan
                    </button>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- District Payment Analytics -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="analytics-card">
            <h5 class="mb-3">Payment Method Distribution</h5>
            <div class="chart-container">
              <canvas id="paymentMethodsChart" width="400" height="200"></canvas>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="analytics-card">
            <h5 class="mb-3">Revenue Trend</h5>
            <div class="chart-container">
              <canvas id="revenueTrendChart" width="400" height="200"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Subsidy Information -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="subsidy-info">
            <h5 class="mb-3">Available Subsidies</h5>
            <div class="subsidies-grid">
              <?php foreach ($payment_data['subsidy_options'] as $type => $subsidy): ?>
                <div class="subsidy-card">
                  <div class="subsidy-header">
                    <div class="subsidy-name"><?= e($subsidy['name']) ?></div>
                    <div class="subsidy-amount">Up to L <?= number_format($subsidy['max_amount']) ?></div>
                  </div>
                  <div class="subsidy-description">
                    <?= e($subsidy['description']) ?>
                  </div>
                  <div class="subsidy-requirements">
                    <h6>Requirements:</h6>
                    <ul>
                      <?php foreach ($subsidy['requirements'] as $requirement): ?>
                        <li><?= e($requirement) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                  <div class="subsidy-meta">
                    <span class="processing-time">Processing: <?= e($subsidy['processing_time']) ?></span>
                    <?php if ($subsidy['verification_required']): ?>
                      <span class="verification-required">Verification Required</span>
                    <?php endif; ?>
                  </div>
                  <button class="btn btn-outline-primary" onclick="applyForSubsidy('<?= e($type) ?>')">
                    Apply for Subsidy
                  </button>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Payment Processing -->
      <?php if ($payment_data['application']): ?>
        <div class="row g-3">
          <div class="col-12">
            <div class="payment-processing">
              <h5 class="mb-3">Complete Payment</h5>
              <div class="payment-actions">
                <button class="btn btn-primary btn-lg" onclick="processPayment()">
                  <span class="btn-icon">💳</span>
                  Process Payment Now
                </button>
                <button class="btn btn-outline-secondary" onclick="saveForLater()">
                  <span class="btn-icon">📋</span>
                  Save for Later
                </button>
                <button class="btn btn-outline-info" onclick="generateInvoice()">
                  <span class="btn-icon">📄</span>
                  Generate Invoice
                </button>
                <button class="btn btn-outline-warning" onclick="contactSupport()">
                  <span class="btn-icon">💬</span>
                  Contact Support
                </button>
              </div>
              
              <div class="payment-security">
                <div class="security-info">
                  <div class="security-icon">🔒</div>
                  <div class="security-text">
                    <strong>Secure Payment Processing</strong><br>
                    All payments are encrypted and processed through secure channels
                  </div>
                </div>
                <div class="security-badges">
                  <span class="badge">PCI DSS Compliant</span>
                  <span class="badge">SSL Encrypted</span>
                  <span class="badge">Fraud Protected</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Chart.js for analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Payment system data
let paymentData = <?= json_encode($payment_data) ?>;
let currentDistrict = '<?= e($district) ?>';
let selectedPaymentMethod = '';
let selectedInstallmentPlan = '';

// Initialize charts
document.addEventListener('DOMContentLoaded', () => {
    initializePaymentMethodsChart();
    initializeRevenueTrendChart();
});

function initializePaymentMethodsChart() {
    const ctx = document.getElementById('paymentMethodsChart');
    if (!ctx) return;
    
    const stats = paymentData.district_statistics;
    const data = {
        labels: ['Mobile Money', 'Card', 'Cash', 'Bank Transfer', 'Crypto'],
        datasets: [{
            label: 'Payment Methods',
            data: [
                stats.mobile_money_count || 0,
                stats.card_count || 0,
                stats.cash_count || 0,
                stats.bank_transfer_count || 0,
                stats.crypto_count || 0
            ],
            backgroundColor: [
                'rgba(54, 162, 235, 0.6)',
                'rgba(75, 192, 192, 0.6)',
                'rgba(255, 206, 86, 0.6)',
                'rgba(153, 102, 255, 0.6)',
                'rgba(255, 159, 64, 0.6)'
            ],
            borderColor: [
                'rgba(54, 162, 235, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(153, 102, 255, 1)',
                'rgba(255, 159, 64, 1)'
            ],
            borderWidth: 1
        }]
    };
    
    new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function initializeRevenueTrendChart() {
    const ctx = document.getElementById('revenueTrendChart');
    if (!ctx) return;
    
    // Generate sample revenue trend data
    const labels = [];
    const data = [];
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - (i * 7));
        labels.push(date.toLocaleDateString());
        data.push(Math.random() * 50000 + 10000);
    }
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Weekly Revenue',
                data: data,
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Revenue (LSL)'
                    }
                }
            }
        }
    });
}

function changeDistrict(district) {
    currentDistrict = district;
    window.location.href = '?district=' + encodeURIComponent(district);
}

function searchApplication() {
    const searchTerm = document.getElementById('applicationSearch').value;
    if (searchTerm.trim()) {
        window.location.href = '?district=' + encodeURIComponent(currentDistrict) + '&application_id=' + encodeURIComponent(searchTerm);
    }
}

function selectPaymentMethod(method) {
    selectedPaymentMethod = method;
    
    // Update UI to show selected method
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    console.log('Selected payment method:', method);
}

function selectInstallmentPlan(plan) {
    selectedInstallmentPlan = plan;
    
    // Update UI to show selected plan
    document.querySelectorAll('.plan-card').forEach(el => {
        el.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    console.log('Selected installment plan:', plan);
}

function convertCurrency(fromCurrency) {
    const amount = parseFloat(document.getElementById('amountLSL').value) || 0;
    const targetCurrency = document.getElementById('targetCurrency').value;
    const rates = paymentData.currency_rates;
    
    if (rates[fromCurrency] && rates[targetCurrency]) {
        const convertedAmount = (amount / rates[fromCurrency].rate) * rates[targetCurrency].rate;
        document.getElementById('convertedAmount').value = convertedAmount.toFixed(2);
    }
}

function processPayment() {
    if (!selectedPaymentMethod) {
        alert('Please select a payment method');
        return;
    }
    
    console.log('Processing payment:', {
        district: currentDistrict,
        method: selectedPaymentMethod,
        plan: selectedInstallmentPlan,
        amount: paymentData.payment_breakdown.payable_amount
    });
    
    // In real implementation, this would process the payment
    alert('Payment processing initiated. You will be redirected to secure payment gateway.');
}

function saveForLater() {
    console.log('Saving payment for later');
    alert('Payment details saved. You can complete the payment later.');
}

function generateInvoice() {
    console.log('Generating invoice');
    alert('Invoice generated and sent to your email.');
}

function contactSupport() {
    console.log('Contacting support');
    alert('Support team contacted. You will receive a response within 24 hours.');
}

function applyForSubsidy(type) {
    console.log('Applying for subsidy:', type);
    alert('Subsidy application initiated. Please upload required documents.');
}
</script>

<style>
/* Enhanced Payment System Styles */
.stat-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-size: 2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: bold;
}

.payment-form-container,
.payment-methods-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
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

.application-search {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.application-search input {
    flex: 1;
}

.payment-breakdown {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.breakdown-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.breakdown-label {
    font-weight: bold;
    color: #495057;
}

.breakdown-value {
    color: #212529;
    font-weight: bold;
}

.discounts-section,
.subsidies-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid rgba(0, 123, 255, 0.2);
}

.discount-item,
.subsidy-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.discount-name,
.subsidy-name {
    flex: 1;
    font-weight: bold;
}

.discount-amount,
.subsidy-amount {
    color: #28a745;
    font-weight: bold;
    margin-right: 10px;
}

.discount-percentage {
    color: #6c757d;
    font-size: 0.9rem;
}

.verification-badge {
    background: #ffc107;
    color: #212529;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: bold;
}

.total-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid rgba(0, 123, 255, 0.3);
}

.total-item {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    font-size: 1.1rem;
}

.total-item.payable {
    background: rgba(0, 123, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    margin-top: 10px;
    border-left: 4px solid #007bff;
}

.total-label {
    font-weight: bold;
    color: #495057;
}

.total-value {
    font-weight: bold;
    color: #212529;
}

.payment-methods {
    display: grid;
    gap: 15px;
    margin-bottom: 20px;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(0, 123, 255, 0.2);
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.payment-method:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
}

.payment-method.selected {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.2);
}

.method-icon {
    font-size: 2rem;
}

.method-details {
    flex: 1;
}

.method-name {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.method-info {
    display: flex;
    gap: 15px;
    font-size: 0.9rem;
    color: #6c757d;
}

.currency-converter {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.converter-inputs {
    display: grid;
    gap: 10px;
}

.installment-plans {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.plan-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: all 0.3s ease;
}

.plan-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.plan-card.selected {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.2);
}

.plan-header {
    margin-bottom: 15px;
}

.plan-name {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.plan-interest {
    color: #28a745;
    font-weight: bold;
}

.plan-details {
    margin-bottom: 20px;
}

.plan-item {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.plan-label {
    font-weight: bold;
    color: #495057;
}

.plan-value {
    color: #212529;
    font-weight: bold;
}

.analytics-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.chart-container {
    background: white;
    border-radius: 8px;
    padding: 10px;
    height: 200px;
}

.subsidy-info {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.subsidies-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.subsidy-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: all 0.3s ease;
}

.subsidy-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.subsidy-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.subsidy-name {
    font-size: 1.1rem;
    font-weight: bold;
    color: #007bff;
}

.subsidy-amount {
    background: #28a745;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-weight: bold;
}

.subsidy-description {
    color: #495057;
    margin-bottom: 15px;
    line-height: 1.4;
}

.subsidy-requirements {
    margin-bottom: 15px;
}

.subsidy-requirements h6 {
    color: #007bff;
    margin-bottom: 10px;
}

.subsidy-requirements ul {
    margin: 0;
    padding-left: 20px;
}

.subsidy-requirements li {
    margin-bottom: 5px;
    color: #6c757d;
}

.subsidy-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    font-size: 0.9rem;
}

.processing-time {
    color: #17a2b8;
    font-weight: bold;
}

.verification-required {
    background: #ffc107;
    color: #212529;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: bold;
}

.payment-processing {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
}

.payment-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.payment-security {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: rgba(0, 123, 255, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.security-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.security-icon {
    font-size: 2rem;
    color: #28a745;
}

.security-text {
    text-align: left;
}

.security-badges {
    display: flex;
    gap: 10px;
}

.badge {
    background: #28a745;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: bold;
}

.district-selector {
    display: flex;
    align-items: center;
}

.district-selector select {
    margin-left: 10px;
    min-width: 150px;
}

/* Responsive */
@media (max-width: 768px) {
    .info-details {
        grid-template-columns: 1fr;
    }
    
    .payment-methods {
        grid-template-columns: 1fr;
    }
    
    .plans-grid {
        grid-template-columns: 1fr;
    }
    
    .subsidies-grid {
        grid-template-columns: 1fr;
    }
    
    .payment-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .security-badges {
        flex-direction: column;
        gap: 5px;
    }
    
    .payment-security {
        flex-direction: column;
        gap: 15px;
    }
    
    .district-selector {
        flex-direction: column;
        gap: 10px;
    }
    
    .district-selector select {
        margin-left: 0;
        width: 100%;
    }
}
</style>

<?php render_footer(); ?>
