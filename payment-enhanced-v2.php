<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/flash.php';

// Enhanced Payment Module for Lesotho Passport System
class EnhancedPaymentSystem {
    private $pdo;
    
    // Lesotho Passport Fees (M - Maloti)
    private $fees = [
        'first_time' => ['adult' => 500, 'minor' => 300],
        'renewal' => ['adult' => 400, 'minor' => 250],
        'lost' => ['adult' => 600, 'minor' => 400],
        'stolen' => ['adult' => 600, 'minor' => 400]
    ];
    
    private $urgencySurcharge = 0.5; // 50% for urgent processing
    private $disabilitySubsidy = ['partial' => 0.5, 'full' => 1.0]; // Percentage discount
    
    public function __construct() {
        $this->pdo = db();
    }
    
    /**
     * Calculate total fee based on application parameters
     */
    public function calculateFee($applicationType, $applicantType, $urgency = 'normal', $disabilityStatus = 'none') {
        $baseFee = $this->fees[$applicationType][$applicantType] ?? 0;
        
        // Calculate urgency surcharge
        $urgencyFee = ($urgency === 'urgent') ? $baseFee * $this->urgencySurcharge : 0;
        
        // Calculate disability subsidy
        $disabilitySubsidy = 0;
        if ($disabilityStatus !== 'none' && isset($this->disabilitySubsidy[$disabilityStatus])) {
            $disabilitySubsidy = $baseFee * $this->disabilitySubsidy[$disabilityStatus];
        }
        
        $totalFee = max(0, $baseFee + $urgencyFee - $disabilitySubsidy);
        
        return [
            'base_fee' => $baseFee,
            'urgency_fee' => $urgencyFee,
            'disability_subsidy' => $disabilitySubsidy,
            'total_fee' => $totalFee,
            'currency' => 'M',
            'breakdown' => [
                'Base Fee' => "M{$baseFee}",
                'Urgency Surcharge' => $urgencyFee > 0 ? "M{$urgencyFee}" : "M0",
                'Disability Subsidy' => $disabilitySubsidy > 0 ? "-M{$disabilitySubsidy}" : "M0",
                'Total' => "M{$totalFee}"
            ]
        ];
    }
    
    /**
     * Process payment with multiple payment methods
     */
    public function processPayment($applicationId, $feeData, $paymentMethod, $paymentDetails = []) {
        try {
            // Generate transaction ID
            $transactionId = 'PAY_' . uniqid() . '_' . time();
            
            // Validate payment data
            $validationResult = $this->validatePaymentData($feeData, $paymentMethod);
            if (!$validationResult['valid']) {
                return ['success' => false, 'message' => $validationResult['message']];
            }
            
            // Start transaction
            $this->pdo->beginTransaction();
            
            // Insert payment record
            $stmt = $this->pdo->prepare("
                INSERT INTO enhanced_payments 
                (transaction_id, application_id, base_fee, urgency_fee, disability_subsidy, 
                 total_fee, payment_method, payment_status, payment_details, 
                 created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $paymentStatus = $this->processPaymentMethod($paymentMethod, $paymentDetails);
            
            $stmt->execute([
                $transactionId,
                $applicationId,
                $feeData['base_fee'],
                $feeData['urgency_fee'],
                $feeData['disability_subsidy'],
                $feeData['total_fee'],
                $paymentMethod,
                $paymentStatus,
                json_encode($paymentDetails)
            ]);
            
            // Update application status
            $this->updateApplicationPaymentStatus($applicationId, $transactionId, $paymentStatus);
            
            // Log transaction
            $this->logPaymentTransaction($transactionId, $applicationId, $feeData, $paymentMethod, $paymentStatus);
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'payment_status' => $paymentStatus,
                'receipt_url' => "payment-receipt.php?transaction_id={$transactionId}",
                'message' => 'Payment processed successfully'
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Payment processing error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Payment processing failed. Please try again.'];
        }
    }
    
    /**
     * Validate payment data
     */
    private function validatePaymentData($feeData, $paymentMethod) {
        // Validate fee data
        if (!isset($feeData['total_fee']) || $feeData['total_fee'] <= 0) {
            return ['valid' => false, 'message' => 'Invalid fee amount'];
        }
        
        // Validate payment method
        $validMethods = ['mobile_money', 'credit_card', 'debit_card', 'bank_transfer', 'cash', 'subsidy'];
        if (!in_array($paymentMethod, $validMethods)) {
            return ['valid' => false, 'message' => 'Invalid payment method'];
        }
        
        return ['valid' => true, 'message' => 'Validation passed'];
    }
    
    /**
     * Process specific payment method
     */
    private function processPaymentMethod($paymentMethod, $paymentDetails) {
        switch ($paymentMethod) {
            case 'mobile_money':
                return $this->processMobileMoney($paymentDetails);
            case 'credit_card':
            case 'debit_card':
                return $this->processCardPayment($paymentDetails);
            case 'bank_transfer':
                return $this->processBankTransfer($paymentDetails);
            case 'cash':
                return $this->processCashPayment($paymentDetails);
            case 'subsidy':
                return $this->processSubsidyPayment($paymentDetails);
            default:
                return 'pending';
        }
    }
    
    /**
     * Process mobile money payment
     */
    private function processMobileMoney($details) {
        // Simulate mobile money processing
        $phoneNumber = $details['phone_number'] ?? '';
        $provider = $details['provider'] ?? '';
        $amount = $details['amount'] ?? 0;
        
        // Validate mobile money details
        if (empty($phoneNumber) || empty($provider)) {
            return 'failed';
        }
        
        // Simulate API call to mobile money provider
        // In production, this would integrate with actual mobile money APIs
        
        return 'completed';
    }
    
    /**
     * Process card payment
     */
    private function processCardPayment($details) {
        // Simulate card processing
        $cardNumber = $details['card_number'] ?? '';
        $expiry = $details['expiry'] ?? '';
        $cvv = $details['cvv'] ?? '';
        $amount = $details['amount'] ?? 0;
        
        // Validate card details
        if (empty($cardNumber) || empty($expiry) || empty($cvv)) {
            return 'failed';
        }
        
        // Simulate payment gateway integration
        // In production, this would integrate with actual payment gateways
        
        return 'completed';
    }
    
    /**
     * Process bank transfer
     */
    private function processBankTransfer($details) {
        // Simulate bank transfer processing
        $accountNumber = $details['account_number'] ?? '';
        $bankName = $details['bank_name'] ?? '';
        $amount = $details['amount'] ?? 0;
        
        // Validate bank details
        if (empty($accountNumber) || empty($bankName)) {
            return 'failed';
        }
        
        return 'pending'; // Bank transfers typically pending confirmation
    }
    
    /**
     * Process cash payment
     */
    private function processCashPayment($details) {
        // Cash payments are processed at passport office
        $office = $details['office'] ?? '';
        $receiptNumber = $details['receipt_number'] ?? '';
        
        if (empty($office) || empty($receiptNumber)) {
            return 'failed';
        }
        
        return 'completed';
    }
    
    /**
     * Process subsidy payment
     */
    private function processSubsidyPayment($details) {
        // Subsidy payments are processed by government
        $subsidyCode = $details['subsidy_code'] ?? '';
        $authority = $details['authority'] ?? '';
        
        if (empty($subsidyCode) || empty($authority)) {
            return 'failed';
        }
        
        return 'completed';
    }
    
    /**
     * Update application payment status
     */
    private function updateApplicationPaymentStatus($applicationId, $transactionId, $paymentStatus) {
        $stmt = $this->pdo->prepare("
            UPDATE applications 
            SET payment_status = ?, payment_transaction_id = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        return $stmt->execute([$paymentStatus, $transactionId, $applicationId]);
    }
    
    /**
     * Log payment transaction
     */
    private function logPaymentTransaction($transactionId, $applicationId, $feeData, $paymentMethod, $status) {
        $stmt = $this->pdo->prepare("
            INSERT INTO payment_transactions 
            (transaction_id, application_id, fee_data, payment_method, status, 
             created_at, user_id)
            VALUES (?, ?, ?, ?, ?, NOW(), ?)
        ");
        
        return $stmt->execute([
            $transactionId,
            $applicationId,
            json_encode($feeData),
            $paymentMethod,
            $status,
            $_SESSION['user_id'] ?? null
        ]);
    }
    
    /**
     * Get payment receipt
     */
    public function getPaymentReceipt($transactionId) {
        $stmt = $this->pdo->prepare("
            SELECT ep.*, a.full_name, a.email, a.application_type, a.applicant_type
            FROM enhanced_payments ep
            JOIN applications a ON ep.application_id = a.id
            WHERE ep.transaction_id = ?
        ");
        
        $stmt->execute([$transactionId]);
        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$receipt) {
            return ['success' => false, 'message' => 'Receipt not found'];
        }
        
        return [
            'success' => true,
            'receipt' => [
                'transaction_id' => $receipt['transaction_id'],
                'application_id' => $receipt['application_id'],
                'applicant_name' => $receipt['full_name'],
                'email' => $receipt['email'],
                'application_type' => $receipt['application_type'],
                'applicant_type' => $receipt['applicant_type'],
                'base_fee' => $receipt['base_fee'],
                'urgency_fee' => $receipt['urgency_fee'],
                'disability_subsidy' => $receipt['disability_subsidy'],
                'total_fee' => $receipt['total_fee'],
                'payment_method' => $receipt['payment_method'],
                'payment_status' => $receipt['payment_status'],
                'created_at' => $receipt['created_at'],
                'breakdown' => json_decode($receipt['payment_details'], true) ?? []
            ]
        ];
    }
    
    /**
     * Get payment analytics
     */
    public function getPaymentAnalytics($dateFrom = null, $dateTo = null) {
        $dateCondition = "";
        $params = [];
        
        if ($dateFrom && $dateTo) {
            $dateCondition = "AND DATE(created_at) BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];
        }
        
        $stmt = $this->pdo->prepare("
            SELECT 
                payment_method,
                COUNT(*) as transaction_count,
                SUM(total_fee) as total_revenue,
                AVG(total_fee) as average_fee,
                COUNT(CASE WHEN payment_status = 'completed' THEN 1 END) as successful_payments,
                COUNT(CASE WHEN payment_status = 'failed' THEN 1 END) as failed_payments,
                DATE(created_at) as payment_date
            FROM enhanced_payments
            WHERE 1=1 $dateCondition
            GROUP BY payment_method, DATE(created_at)
            ORDER BY payment_date DESC
            LIMIT 30
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create payment tables
     */
    public function createPaymentTables() {
        $sql1 = "
            CREATE TABLE IF NOT EXISTS enhanced_payments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                transaction_id VARCHAR(64) UNIQUE NOT NULL,
                application_id INT NOT NULL,
                base_fee DECIMAL(10,2) NOT NULL,
                urgency_fee DECIMAL(10,2) DEFAULT 0,
                disability_subsidy DECIMAL(10,2) DEFAULT 0,
                total_fee DECIMAL(10,2) NOT NULL,
                payment_method ENUM('mobile_money', 'credit_card', 'debit_card', 'bank_transfer', 'cash', 'subsidy') NOT NULL,
                payment_status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
                payment_details JSON NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_transaction_id (transaction_id),
                INDEX idx_application_id (application_id),
                INDEX idx_payment_method (payment_method),
                INDEX idx_payment_status (payment_status),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $sql2 = "
            CREATE TABLE IF NOT EXISTS payment_transactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                transaction_id VARCHAR(64) NOT NULL,
                application_id INT NOT NULL,
                fee_data JSON NOT NULL,
                payment_method VARCHAR(50) NOT NULL,
                status VARCHAR(20) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                user_id INT NULL,
                INDEX idx_transaction_id (transaction_id),
                INDEX idx_application_id (application_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        try {
            $this->pdo->exec($sql1);
            $this->pdo->exec($sql2);
            return true;
        } catch (Exception $e) {
            error_log("Error creating payment tables: " . $e->getMessage());
            return false;
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $paymentSystem = new EnhancedPaymentSystem();
    
    switch ($_POST['action']) {
        case 'calculate_fee':
            $applicationType = $_POST['application_type'] ?? '';
            $applicantType = $_POST['applicant_type'] ?? '';
            $urgency = $_POST['urgency'] ?? 'normal';
            $disabilityStatus = $_POST['disability_status'] ?? 'none';
            
            $feeCalculation = $paymentSystem->calculateFee($applicationType, $applicantType, $urgency, $disabilityStatus);
            
            header('Content-Type: application/json');
            echo json_encode($feeCalculation);
            exit;
            
        case 'process_payment':
            $applicationId = $_POST['application_id'] ?? '';
            $paymentMethod = $_POST['payment_method'] ?? '';
            $paymentDetails = $_POST['payment_details'] ?? [];
            
            // Calculate fee
            $feeData = $paymentSystem->calculateFee(
                $_POST['application_type'] ?? '',
                $_POST['applicant_type'] ?? '',
                $_POST['urgency'] ?? 'normal',
                $_POST['disability_status'] ?? 'none'
            );
            
            $result = $paymentSystem->processPayment($applicationId, $feeData, $paymentMethod, $paymentDetails);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'get_receipt':
            $transactionId = $_POST['transaction_id'] ?? '';
            $receipt = $paymentSystem->getPaymentReceipt($transactionId);
            
            header('Content-Type: application/json');
            echo json_encode($receipt);
            exit;
    }
}

// Create enhanced payment tables if they don't exist
$paymentSystem = new EnhancedPaymentSystem();
$paymentSystem->createPaymentTables();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Payment - NPATS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/futuristic.css">
    <link rel="stylesheet" href="css/glassmorphism.css">
</head>
<body class="app">
    <div class="bg" aria-hidden="true">
        <div class="bg__gradient"></div>
        <div class="bg__grid"></div>
        <div class="bg__glow bg__glow--a"></div>
        <div class="bg__glow bg__glow--b"></div>
        <div class="bg__noise"></div>
    </div>

    <header class="header header--sticky">
        <nav class="nav">
            <div class="nav__container">
                <a class="brand" href="index.html">
                    <span class="brand__mark">
                        <span class="brand__orb"></span>
                        <span class="brand__pulse"></span>
                    </span>
                    <span class="brand__text">
                        <span class="brand__name">NPATS</span>
                        <span class="brand__tag">Enhanced Payment System</span>
                    </span>
                </a>
                
                <div class="nav__links">
                    <a class="nav__link" href="dashboard.html">Dashboard</a>
                    <a class="nav__link" href="application.html">Application</a>
                    <a class="nav__link" href="tracking.html">Tracking</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="main">
        <section class="section" id="payment">
            <div class="container">
                <header class="section__header">
                    <h1 class="section__title">Enhanced Payment Processing</h1>
                    <p class="section__subtitle">Secure payment processing with multiple payment methods and subsidy support</p>
                </header>

                <div class="grid grid--2">
                    <!-- Fee Calculation Panel -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Fee Calculation</h3>
                        </header>
                        
                        <div class="fee-calculator">
                            <div class="field">
                                <label class="label" for="application_type">Application Type</label>
                                <select class="select" id="application_type" onchange="calculateFee()">
                                    <option value="">Select type</option>
                                    <option value="first_time">First Time Application</option>
                                    <option value="renewal">Renewal</option>
                                    <option value="lost">Lost Passport</option>
                                    <option value="stolen">Stolen Passport</option>
                                </select>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="applicant_type">Applicant Type</label>
                                <select class="select" id="applicant_type" onchange="calculateFee()">
                                    <option value="">Select type</option>
                                    <option value="adult">Adult (16+ years)</option>
                                    <option value="minor">Minor (Under 16 years)</option>
                                </select>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="urgency">Processing Urgency</label>
                                <select class="select" id="urgency" onchange="calculateFee()">
                                    <option value="normal">Normal Processing (7-14 days)</option>
                                    <option value="urgent">Urgent Processing (+48h)</option>
                                </select>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="disability_status">Disability Status</label>
                                <select class="select" id="disability_status" onchange="calculateFee()">
                                    <option value="none">No Disability</option>
                                    <option value="partial">Partial Disability</option>
                                    <option value="full">Full Disability</option>
                                </select>
                            </div>
                            
                            <div class="fee-breakdown glass" id="feeBreakdown" style="display: none;">
                                <h4>Fee Breakdown</h4>
                                <div class="fee-item">
                                    <span class="fee-label">Base Fee:</span>
                                    <span class="fee-value" id="baseFee">M0</span>
                                </div>
                                <div class="fee-item" id="urgencyFeeItem" style="display: none;">
                                    <span class="fee-label">Urgency Surcharge (50%):</span>
                                    <span class="fee-value" id="urgencyFee">M0</span>
                                </div>
                                <div class="fee-item" id="disabilitySubsidyItem" style="display: none;">
                                    <span class="fee-label">Disability Subsidy:</span>
                                    <span class="fee-value discount" id="disabilitySubsidy">-M0</span>
                                </div>
                                <div class="fee-total">
                                    <span class="fee-label">Total Amount:</span>
                                    <span class="fee-value total" id="totalFee">M0</span>
                                </div>
                            </div>
                        </div>
                    </article>

                    <!-- Payment Method Selection -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Payment Method</h3>
                        </header>
                        
                        <form id="paymentForm" class="form">
                            <div class="payment-methods">
                                <div class="payment-method" onclick="selectPaymentMethod('mobile_money')">
                                    <div class="payment-method__icon">📱</div>
                                    <div class="payment-method__info">
                                        <h4>Mobile Money</h4>
                                        <p>Pay via EcoCash, M-Pesa, or other mobile money services</p>
                                    </div>
                                </div>
                                
                                <div class="payment-method" onclick="selectPaymentMethod('credit_card')">
                                    <div class="payment-method__icon">💳</div>
                                    <div class="payment-method__info">
                                        <h4>Credit/Debit Card</h4>
                                        <p>Pay with Visa, Mastercard, or other cards</p>
                                    </div>
                                </div>
                                
                                <div class="payment-method" onclick="selectPaymentMethod('bank_transfer')">
                                    <div class="payment-method__icon">🏦</div>
                                    <div class="payment-method__info">
                                        <h4>Bank Transfer</h4>
                                        <p>Direct bank transfer to designated account</p>
                                    </div>
                                </div>
                                
                                <div class="payment-method" onclick="selectPaymentMethod('cash')">
                                    <div class="payment-method__icon">💵</div>
                                    <div class="payment-method__info">
                                        <h4>Cash Payment</h4>
                                        <p>Pay in person at passport office</p>
                                    </div>
                                </div>
                                
                                <div class="payment-method" onclick="selectPaymentMethod('subsidy')">
                                    <div class="payment-method__icon">🏛️</div>
                                    <div class="payment-method__info">
                                        <h4>Government Subsidy</h4>
                                        <p>For eligible disabled applicants</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Mobile Money Form -->
                            <div class="payment-form" id="mobileMoneyForm" style="display: none;">
                                <h4>Mobile Money Payment</h4>
                                <div class="field">
                                    <label class="label" for="provider">Provider</label>
                                    <select class="select" id="provider">
                                        <option value="">Select provider</option>
                                        <option value="ecocash">EcoCash</option>
                                        <option value="mpesa">M-Pesa</option>
                                        <option value="vodafone">Vodafone Money</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label" for="phone_number">Phone Number</label>
                                    <input class="input" type="tel" id="phone_number" placeholder="+233 XX XXX XXXX">
                                </div>
                            </div>
                            
                            <!-- Card Payment Form -->
                            <div class="payment-form" id="cardForm" style="display: none;">
                                <h4>Card Payment</h4>
                                <div class="field">
                                    <label class="label" for="card_number">Card Number</label>
                                    <input class="input" type="text" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                                </div>
                                <div class="field">
                                    <label class="label" for="expiry">Expiry Date</label>
                                    <input class="input" type="text" id="expiry" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="field">
                                    <label class="label" for="cvv">CVV</label>
                                    <input class="input" type="text" id="cvv" placeholder="123" maxlength="4">
                                </div>
                            </div>
                            
                            <!-- Bank Transfer Form -->
                            <div class="payment-form" id="bankForm" style="display: none;">
                                <h4>Bank Transfer</h4>
                                <div class="field">
                                    <label class="label" for="bank_name">Bank Name</label>
                                    <input class="input" type="text" id="bank_name" placeholder="First National Bank">
                                </div>
                                <div class="field">
                                    <label class="label" for="account_number">Account Number</label>
                                    <input class="input" type="text" id="account_number" placeholder="1234567890">
                                </div>
                                <div class="bank-details">
                                    <p><strong>Account Name:</strong> NPATS Passport Services</p>
                                    <p><strong>Account Number:</strong> 1234567890</p>
                                    <p><strong>Bank:</strong> First National Bank of Lesotho</p>
                                    <p><strong>Branch:</strong> Maseru Main Branch</p>
                                </div>
                            </div>
                            
                            <!-- Cash Payment Form -->
                            <div class="payment-form" id="cashForm" style="display: none;">
                                <h4>Cash Payment</h4>
                                <div class="field">
                                    <label class="label" for="office">Passport Office</label>
                                    <select class="select" id="office">
                                        <option value="">Select office</option>
                                        <option value="maseru">Maseru</option>
                                        <option value="berea">Berea</option>
                                        <option value="leribe">Leribe</option>
                                        <option value="butha-buthe">Butha-Buthe</option>
                                        <option value="mafeteng">Mafeteng</option>
                                        <option value="mohales-hoek">Mohale's Hoek</option>
                                        <option value="quthing">Quthing</option>
                                        <option value="qachas-nek">Qacha's Nek</option>
                                        <option value="mokhotlong">Mokhotlong</option>
                                        <option value="thaba-tseka">Thaba-Tseka</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="label" for="receipt_number">Receipt Number</label>
                                    <input class="input" type="text" id="receipt_number" placeholder="Enter receipt number">
                                </div>
                            </div>
                            
                            <!-- Subsidy Form -->
                            <div class="payment-form" id="subsidyForm" style="display: none;">
                                <h4>Government Subsidy</h4>
                                <div class="field">
                                    <label class="label" for="subsidy_code">Subsidy Code</label>
                                    <input class="input" type="text" id="subsidy_code" placeholder="Enter government subsidy code">
                                </div>
                                <div class="field">
                                    <label class="label" for="authority">Authorizing Authority</label>
                                    <input class="input" type="text" id="authority" placeholder="Ministry of Home Affairs">
                                </div>
                            </div>
                            
                            <input type="hidden" id="selected_payment_method" name="payment_method">
                            <input type="hidden" id="application_id" name="application_id" value="<?php echo $_GET['application_id'] ?? ''; ?>">
                            
                            <div class="form__actions">
                                <button type="button" class="btn btn--primary btn--glow" onclick="processPayment()">
                                    Process Payment
                                </button>
                                <button type="button" class="btn btn--ghost" onclick="cancelPayment()">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <script>
        let selectedPaymentMethod = '';
        let currentFeeData = null;
        
        function calculateFee() {
            const applicationType = document.getElementById('application_type').value;
            const applicantType = document.getElementById('applicant_type').value;
            const urgency = document.getElementById('urgency').value;
            const disabilityStatus = document.getElementById('disability_status').value;
            
            if (!applicationType || !applicantType) return;
            
            fetch('payment-enhanced-v2.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'calculate_fee',
                    application_type: applicationType,
                    applicant_type: applicantType,
                    urgency: urgency,
                    disability_status: disabilityStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                currentFeeData = data;
                updateFeeDisplay(data);
            })
            .catch(error => {
                console.error('Fee calculation error:', error);
                showNotification('Error calculating fees', 'error');
            });
        }
        
        function updateFeeDisplay(data) {
            const feeBreakdown = document.getElementById('feeBreakdown');
            const baseFee = document.getElementById('baseFee');
            const urgencyFee = document.getElementById('urgencyFee');
            const disabilitySubsidy = document.getElementById('disabilitySubsidy');
            const totalFee = document.getElementById('totalFee');
            const urgencyFeeItem = document.getElementById('urgencyFeeItem');
            const disabilitySubsidyItem = document.getElementById('disabilitySubsidyItem');
            
            feeBreakdown.style.display = 'block';
            baseFee.textContent = `M${data.base_fee}`;
            urgencyFee.textContent = `M${data.urgency_fee}`;
            disabilitySubsidy.textContent = `-M${data.disability_subsidy}`;
            totalFee.textContent = `M${data.total_fee}`;
            
            urgencyFeeItem.style.display = data.urgency_fee > 0 ? 'flex' : 'none';
            disabilitySubsidyItem.style.display = data.disability_subsidy > 0 ? 'flex' : 'none';
        }
        
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            document.getElementById('selected_payment_method').value = method;
            
            // Hide all payment forms
            document.querySelectorAll('.payment-form').forEach(form => {
                form.style.display = 'none';
            });
            
            // Show selected payment form
            const formId = method + 'Form';
            const selectedForm = document.getElementById(formId);
            if (selectedForm) {
                selectedForm.style.display = 'block';
            }
            
            // Update payment method selection UI
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
        
        function processPayment() {
            if (!selectedPaymentMethod || !currentFeeData) {
                showNotification('Please select payment method and wait for fee calculation', 'error');
                return;
            }
            
            const paymentDetails = getPaymentDetails();
            
            fetch('payment-enhanced-v2.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'process_payment',
                    application_id: document.getElementById('application_id').value,
                    application_type: document.getElementById('application_type').value,
                    applicant_type: document.getElementById('applicant_type').value,
                    urgency: document.getElementById('urgency').value,
                    disability_status: document.getElementById('disability_status').value,
                    payment_method: selectedPaymentMethod,
                    payment_details: JSON.stringify(paymentDetails)
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Payment processed successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = data.receipt_url;
                    }, 2000);
                } else {
                    showNotification(data.message || 'Payment failed', 'error');
                }
            })
            .catch(error => {
                console.error('Payment processing error:', error);
                showNotification('Payment processing failed', 'error');
            });
        }
        
        function getPaymentDetails() {
            const details = {};
            
            switch (selectedPaymentMethod) {
                case 'mobile_money':
                    details.provider = document.getElementById('provider').value;
                    details.phone_number = document.getElementById('phone_number').value;
                    details.amount = currentFeeData.total_fee;
                    break;
                case 'credit_card':
                    details.card_number = document.getElementById('card_number').value;
                    details.expiry = document.getElementById('expiry').value;
                    details.cvv = document.getElementById('cvv').value;
                    details.amount = currentFeeData.total_fee;
                    break;
                case 'bank_transfer':
                    details.bank_name = document.getElementById('bank_name').value;
                    details.account_number = document.getElementById('account_number').value;
                    details.amount = currentFeeData.total_fee;
                    break;
                case 'cash':
                    details.office = document.getElementById('office').value;
                    details.receipt_number = document.getElementById('receipt_number').value;
                    details.amount = currentFeeData.total_fee;
                    break;
                case 'subsidy':
                    details.subsidy_code = document.getElementById('subsidy_code').value;
                    details.authority = document.getElementById('authority').value;
                    details.amount = currentFeeData.total_fee;
                    break;
            }
            
            return details;
        }
        
        function cancelPayment() {
            window.location.href = 'application.html';
        }
        
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification--${type}`;
            notification.innerHTML = `
                <div class="notification__content">
                    <span class="notification__icon">${type === 'success' ? '✓' : type === 'error' ? '✗' : 'ℹ'}</span>
                    <span class="notification__text">${message}</span>
                </div>
                <button class="notification__close" onclick="this.parentElement.remove()">×</button>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }
        
        // Initialize fee calculation on page load
        document.addEventListener('DOMContentLoaded', () => {
            calculateFee();
        });
    </script>
</body>
</html>
