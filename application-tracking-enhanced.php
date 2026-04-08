<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/flash.php';

// Enhanced Application Status Tracking System for Lesotho Passport
class EnhancedApplicationTracking {
    private $pdo;
    
    private $applicationStages = [
        'received' => [
            'name' => 'Application Received',
            'description' => 'Your application has been received and is being processed.',
            'icon' => '📋',
            'color' => '#9ca3af',
            'estimated_time' => '0-1 days'
        ],
        'processing' => [
            'name' => 'Under Processing',
            'description' => 'Your application is being reviewed by our team.',
            'icon' => '⏳',
            'color' => '#fbbf24',
            'estimated_time' => '1-3 days'
        ],
        'biometric_scheduled' => [
            'name' => 'Biometric Scheduled',
            'description' => 'Your biometric appointment has been scheduled.',
            'icon' => '📅',
            'color' => '#60a5fa',
            'estimated_time' => '3-5 days'
        ],
        'biometric_captured' => [
            'name' => 'Biometric Captured',
            'description' => 'Your biometric data has been successfully captured.',
            'icon' => '👆',
            'color' => '#818cf8',
            'estimated_time' => '5-7 days'
        ],
        'under_review' => [
            'name' => 'Final Review',
            'description' => 'Your application is undergoing final review and verification.',
            'icon' => '🔍',
            'color' => '#a78bfa',
            'estimated_time' => '7-10 days'
        ],
        'approved' => [
            'name' => 'Application Approved',
            'description' => 'Your application has been approved and passport is being prepared.',
            'icon' => '✅',
            'color' => '#4ade80',
            'estimated_time' => '10-12 days'
        ],
        'ready_for_collection' => [
            'name' => 'Ready for Collection',
            'description' => 'Your passport is ready for collection at the designated office.',
            'icon' => '📬',
            'color' => '#34d399',
            'estimated_time' => '12-14 days'
        ],
        'collected' => [
            'name' => 'Passport Collected',
            'description' => 'Your passport has been successfully collected.',
            'icon' => '✨',
            'color' => '#10b981',
            'estimated_time' => 'Completed'
        ],
        'rejected' => [
            'name' => 'Application Rejected',
            'description' => 'Your application has been rejected. Please check rejection details.',
            'icon' => '❌',
            'color' => '#ef4444',
            'estimated_time' => 'N/A'
        ],
        'cancelled' => [
            'name' => 'Application Cancelled',
            'description' => 'Your application has been cancelled.',
            'icon' => '🚫',
            'color' => '#6b7280',
            'estimated_time' => 'N/A'
        ]
    ];
    
    public function __construct() {
        $this->pdo = db();
    }
    
    /**
     * Get application tracking information
     */
    public function getApplicationTracking($applicationId) {
        try {
            // Get application details
            $stmt = $this->pdo->prepare("
                SELECT a.*, ba.appointment_date, ba.appointment_time, ba.guardian_required,
                       ba.guardian_name, ba.guardian_contact, ba.status as biometric_status,
                       ep.transaction_id, ep.payment_status, ep.total_fee, ep.payment_method
                FROM applications a
                LEFT JOIN biometric_appointments ba ON a.biometric_appointment_id = ba.appointment_id
                LEFT JOIN enhanced_payments ep ON a.payment_transaction_id = ep.transaction_id
                WHERE a.id = ? OR a.application_number = ?
            ");
            
            $stmt->execute([$applicationId, $applicationId]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$application) {
                return ['success' => false, 'message' => 'Application not found'];
            }
            
            // Get status history
            $historyStmt = $this->pdo->prepare("
                SELECT * FROM application_status_history
                WHERE application_id = ?
                ORDER BY changed_at DESC
            ");
            
            $historyStmt->execute([$application['id']]);
            $statusHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get notifications
            $notificationsStmt = $this->pdo->prepare("
                SELECT * FROM application_notifications
                WHERE application_id = ?
                ORDER BY created_at DESC
                LIMIT 10
            ");
            
            $notificationsStmt->execute([$application['id']]);
            $notifications = $notificationsStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate progress
            $currentStage = $application['status'];
            $progress = $this->calculateProgress($currentStage);
            
            // Get next steps
            $nextSteps = $this->getNextSteps($currentStage, $application);
            
            return [
                'success' => true,
                'application' => [
                    'id' => $application['id'],
                    'application_number' => $application['application_number'],
                    'full_name' => $application['full_name'],
                    'email' => $application['email'],
                    'phone' => $application['phone'],
                    'applicant_type' => $application['applicant_type'],
                    'application_type' => $application['application_type'],
                    'passport_type' => $application['passport_type'],
                    'district' => $application['district'],
                    'urgency' => $application['urgency'],
                    'disability_status' => $application['disability_status'],
                    'current_status' => $currentStage,
                    'created_at' => $application['created_at'],
                    'updated_at' => $application['updated_at'],
                    'expiry_date' => $application['expiry_date'],
                    'total_fee' => $application['total_fee'],
                    'payment_status' => $application['payment_status'],
                    'payment_method' => $application['payment_method'],
                    'biometric_appointment' => [
                        'date' => $application['appointment_date'],
                        'time' => $application['appointment_time'],
                        'guardian_required' => $application['guardian_required'],
                        'guardian_name' => $application['guardian_name'],
                        'guardian_contact' => $application['guardian_contact']
                    ]
                ],
                'tracking' => [
                    'current_stage' => $this->applicationStages[$currentStage] ?? null,
                    'progress' => $progress,
                    'status_history' => $statusHistory,
                    'notifications' => $notifications,
                    'next_steps' => $nextSteps,
                    'estimated_completion' => $this->estimateCompletion($currentStage, $application['created_at'])
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Tracking error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error loading tracking information'];
        }
    }
    
    /**
     * Update application status with tracking
     */
    public function updateApplicationStatus($applicationId, $newStatus, $notes = '', $notifyUser = true) {
        try {
            // Get current status
            $currentStmt = $this->pdo->prepare("SELECT status FROM applications WHERE id = ?");
            $currentStmt->execute([$applicationId]);
            $currentStatus = $currentStmt->fetchColumn();
            
            if ($currentStatus === $newStatus) {
                return ['success' => false, 'message' => 'Status is already set to ' . $newStatus];
            }
            
            // Start transaction
            $this->pdo->beginTransaction();
            
            // Update application status
            $updateStmt = $this->pdo->prepare("
                UPDATE applications 
                SET status = ?, status_notes = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $updateStmt->execute([$newStatus, $notes, $applicationId]);
            
            // Log status change
            $logStmt = $this->pdo->prepare("
                INSERT INTO application_status_history 
                (application_id, old_status, new_status, change_notes, changed_by, changed_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $logStmt->execute([
                $applicationId,
                $currentStatus,
                $newStatus,
                $notes,
                $_SESSION['user_id'] ?? null
            ]);
            
            // Create notification
            if ($notifyUser) {
                $this->createStatusNotification($applicationId, $newStatus, $currentStatus);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'message' => 'Application status updated successfully',
                'old_status' => $currentStatus,
                'new_status' => $newStatus
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Status update error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error updating status'];
        }
    }
    
    /**
     * Get user's applications
     */
    public function getUserApplications($userId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT a.*, ba.appointment_date, ba.appointment_time,
                       ep.transaction_id, ep.payment_status, ep.total_fee
                FROM applications a
                LEFT JOIN biometric_appointments ba ON a.biometric_appointment_id = ba.appointment_id
                LEFT JOIN enhanced_payments ep ON a.payment_transaction_id = ep.transaction_id
                WHERE a.user_id = ?
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $stmt->execute([$userId, $limit, $offset]);
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format applications with stage information
            foreach ($applications as &$app) {
                $app['stage_info'] = $this->applicationStages[$app['status']] ?? null;
                $app['progress'] = $this->calculateProgress($app['status']);
                $app['estimated_completion'] = $this->estimateCompletion($app['status'], $app['created_at']);
            }
            
            return [
                'success' => true,
                'applications' => $applications,
                'total' => count($applications)
            ];
            
        } catch (Exception $e) {
            error_log("User applications error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error loading applications'];
        }
    }
    
    /**
     * Create status notification
     */
    private function createStatusNotification($applicationId, $newStatus, $oldStatus) {
        $stageInfo = $this->applicationStages[$newStatus] ?? null;
        
        if (!$stageInfo) {
            return false;
        }
        
        $notificationMessage = $this->generateNotificationMessage($newStatus, $oldStatus);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO application_notifications 
            (application_id, notification_type, message, created_at)
            VALUES (?, 'status_change', ?, NOW())
        ");
        
        return $stmt->execute([$applicationId, $notificationMessage]);
    }
    
    /**
     * Generate notification message
     */
    private function generateNotificationMessage($newStatus, $oldStatus) {
        $stageInfo = $this->applicationStages[$newStatus];
        
        switch ($newStatus) {
            case 'received':
                return 'Your passport application has been received and is being processed.';
            case 'processing':
                return 'Your application is now under review by our processing team.';
            case 'biometric_scheduled':
                return 'Your biometric appointment has been scheduled. Please check your appointment details.';
            case 'biometric_captured':
                return 'Your biometric data has been successfully captured.';
            case 'under_review':
                return 'Your application is undergoing final review and verification.';
            case 'approved':
                return 'Congratulations! Your passport application has been approved.';
            case 'ready_for_collection':
                return 'Your passport is ready for collection at the designated office.';
            case 'collected':
                return 'Your passport has been successfully collected.';
            case 'rejected':
                return 'Your application has been rejected. Please check the rejection details.';
            case 'cancelled':
                return 'Your application has been cancelled.';
            default:
                return $stageInfo['description'] ?? 'Application status updated.';
        }
    }
    
    /**
     * Calculate progress percentage
     */
    private function calculateProgress($currentStatus) {
        $stageOrder = [
            'received', 'processing', 'biometric_scheduled', 'biometric_captured',
            'under_review', 'approved', 'ready_for_collection', 'collected'
        ];
        
        $currentIndex = array_search($currentStatus, $stageOrder);
        
        if ($currentIndex === false) {
            // Handle negative statuses
            if (in_array($currentStatus, ['rejected', 'cancelled'])) {
                return 0;
            }
            return 50; // Default for unknown statuses
        }
        
        return round((($currentIndex + 1) / count($stageOrder)) * 100);
    }
    
    /**
     * Get next steps for current stage
     */
    private function getNextSteps($currentStatus, $application) {
        $nextSteps = [];
        
        switch ($currentStatus) {
            case 'received':
                $nextSteps = [
                    'Wait for initial processing review',
                    'Check email for any document requests',
                    'Prepare for biometric scheduling'
                ];
                break;
                
            case 'processing':
                $nextSteps = [
                    'Application under review',
                    'Biometric appointment will be scheduled soon',
                    'Keep contact information updated'
                ];
                break;
                
            case 'biometric_scheduled':
                $nextSteps = [
                    'Attend biometric appointment on scheduled date',
                    'Bring required identification documents',
                    $application['applicant_type'] === 'minor' ? 'Guardian must accompany minor' : null
                ];
                break;
                
            case 'biometric_captured':
                $nextSteps = [
                    'Biometric data captured successfully',
                    'Application under final review',
                    'Wait for approval notification'
                ];
                break;
                
            case 'under_review':
                $nextSteps = [
                    'Final verification in progress',
                    'Background checks being conducted',
                    'Passport preparation upon approval'
                ];
                break;
                
            case 'approved':
                $nextSteps = [
                    'Application approved successfully',
                    'Passport being prepared',
                    'Notification will be sent when ready for collection'
                ];
                break;
                
            case 'ready_for_collection':
                $nextSteps = [
                    'Passport ready for collection',
                    'Visit designated passport office',
                    $application['applicant_type'] === 'minor' ? 'Guardian must accompany minor' : null,
                    'Bring identification and receipt'
                ];
                break;
                
            case 'rejected':
                $nextSteps = [
                    'Review rejection reasons',
                    'Address any issues identified',
                    'Submit new application if eligible'
                ];
                break;
                
            case 'cancelled':
                $nextSteps = [
                    'Application cancelled',
                    'Submit new application if needed',
                    'Contact support for assistance'
                ];
                break;
        }
        
        return array_filter($nextSteps);
    }
    
    /**
     * Estimate completion date
     */
    private function estimateCompletion($currentStatus, $createdAt) {
        $stageInfo = $this->applicationStages[$currentStatus] ?? null;
        
        if (!$stageInfo) {
            return null;
        }
        
        $estimatedTime = $stageInfo['estimated_time'];
        
        if ($estimatedTime === 'Completed' || $estimatedTime === 'N/A') {
            return $estimatedTime;
        }
        
        // Calculate estimated completion date
        $createdDate = new DateTime($createdAt);
        $daysToAdd = $this->parseEstimatedTime($estimatedTime);
        $completionDate = (clone $createdDate)->add(new DateInterval("P{$daysToAdd}D"));
        
        return $completionDate->format('Y-m-d');
    }
    
    /**
     * Parse estimated time string to days
     */
    private function parseEstimatedTime($estimatedTime) {
        if (strpos($estimatedTime, '-') !== false) {
            $parts = explode('-', $estimatedTime);
            return (intval($parts[0]) + intval($parts[1])) / 2;
        }
        
        return intval($estimatedTime);
    }
    
    /**
     * Create tracking tables
     */
    public function createTrackingTables() {
        $sql1 = "
            CREATE TABLE IF NOT EXISTS application_status_history (
                id INT AUTO_INCREMENT PRIMARY KEY,
                application_id INT NOT NULL,
                old_status VARCHAR(50) NULL,
                new_status VARCHAR(50) NOT NULL,
                change_notes TEXT NULL,
                changed_by INT NULL,
                changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_application_id (application_id),
                INDEX idx_changed_at (changed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $sql2 = "
            CREATE TABLE IF NOT EXISTS application_notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                application_id INT NOT NULL,
                notification_type ENUM('status_change', 'payment_received', 'document_request', 'appointment_reminder') NOT NULL,
                message TEXT NOT NULL,
                is_read BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_application_id (application_id),
                INDEX idx_notification_type (notification_type),
                INDEX idx_is_read (is_read),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        try {
            $this->pdo->exec($sql1);
            $this->pdo->exec($sql2);
            return true;
        } catch (Exception $e) {
            error_log("Error creating tracking tables: " . $e->getMessage());
            return false;
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $tracking = new EnhancedApplicationTracking();
    
    switch ($_POST['action']) {
        case 'get_tracking':
            $applicationId = $_POST['application_id'] ?? '';
            
            $result = $tracking->getApplicationTracking($applicationId);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'update_status':
            $applicationId = $_POST['application_id'] ?? '';
            $newStatus = $_POST['new_status'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $notifyUser = ($_POST['notify_user'] ?? 'true') === 'true';
            
            $result = $tracking->updateApplicationStatus($applicationId, $newStatus, $notes, $notifyUser);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'get_user_applications':
            $userId = $_SESSION['user_id'] ?? 0;
            $limit = intval($_POST['limit'] ?? 10);
            $offset = intval($_POST['offset'] ?? 0);
            
            $result = $tracking->getUserApplications($userId, $limit, $offset);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
    }
}

// Create tracking tables if they don't exist
$tracking = new EnhancedApplicationTracking();
$tracking->createTrackingTables();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Tracking - NPATS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/futuristic.css">
    <link rel="stylesheet" href="css/glassmorphism.css">
    <link rel="stylesheet" href="css/passport-policy-styles.css">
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
                        <span class="brand__tag">Application Tracking</span>
                    </span>
                </a>
                
                <div class="nav__links">
                    <a class="nav__link" href="dashboard.html">Dashboard</a>
                    <a class="nav__link" href="application.html">Application</a>
                    <a class="nav__link" href="payment-enhanced-v2.php">Payment</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="main">
        <section class="section" id="tracking">
            <div class="container">
                <header class="section__header">
                    <h1 class="section__title">Application Tracking</h1>
                    <p class="section__subtitle">Track your passport application status in real-time</p>
                </header>

                <!-- Search Form -->
                <article class="panel glass">
                    <header class="panel__header">
                        <h3 class="panel__title">Track Application</h3>
                    </header>
                    
                    <form class="form form--inline" id="trackingForm">
                        <div class="field">
                            <label class="label" for="applicationId">Application Number</label>
                            <input class="input" type="text" id="applicationId" placeholder="Enter application number" required>
                        </div>
                        
                        <div class="form__actions">
                            <button type="button" class="btn btn--primary btn--glow" onclick="trackApplication()">
                                Track Application
                            </button>
                            <button type="button" class="btn btn--ghost" onclick="loadMyApplications()">
                                My Applications
                            </button>
                        </div>
                    </form>
                </article>

                <!-- Tracking Results -->
                <div id="trackingResults" style="display: none;">
                    <!-- Application Overview -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Application Overview</h3>
                        </header>
                        
                        <div class="application-overview" id="applicationOverview">
                            <!-- Application details will be loaded here -->
                        </div>
                    </article>

                    <!-- Progress Timeline -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Application Progress</h3>
                        </header>
                        
                        <div class="progress-timeline" id="progressTimeline">
                            <!-- Timeline will be loaded here -->
                        </div>
                    </article>

                    <!-- Next Steps -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Next Steps</h3>
                        </header>
                        
                        <div class="next-steps" id="nextSteps">
                            <!-- Next steps will be loaded here -->
                        </div>
                    </article>

                    <!-- Notifications -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Notifications</h3>
                        </header>
                        
                        <div class="notifications-list" id="notificationsList">
                            <!-- Notifications will be loaded here -->
                        </div>
                    </article>
                </div>

                <!-- My Applications -->
                <div id="myApplications" style="display: none;">
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">My Applications</h3>
                        </header>
                        
                        <div class="applications-grid" id="applicationsGrid">
                            <div class="loading">Loading applications...</div>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <script>
        let currentApplication = null;
        
        function trackApplication() {
            const applicationId = document.getElementById('applicationId').value.trim();
            
            if (!applicationId) {
                showNotification('Please enter an application number', 'error');
                return;
            }
            
            // Show loading state
            document.getElementById('trackingResults').style.display = 'block';
            document.getElementById('myApplications').style.display = 'none';
            document.getElementById('applicationOverview').innerHTML = '<div class="loading">Loading application details...</div>';
            
            fetch('application-tracking-enhanced.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_tracking',
                    application_id: applicationId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentApplication = data;
                    displayApplicationTracking(data);
                } else {
                    document.getElementById('applicationOverview').innerHTML = `<div class="error">${data.message}</div>`;
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Tracking error:', error);
                document.getElementById('applicationOverview').innerHTML = '<div class="error">Error loading application details</div>';
                showNotification('Error loading application details', 'error');
            });
        }
        
        function displayApplicationTracking(data) {
            const app = data.application;
            const tracking = data.tracking;
            
            // Display application overview
            displayApplicationOverview(app);
            
            // Display progress timeline
            displayProgressTimeline(tracking);
            
            // Display next steps
            displayNextSteps(tracking.next_steps);
            
            // Display notifications
            displayNotifications(tracking.notifications);
        }
        
        function displayApplicationOverview(application) {
            const overview = document.getElementById('applicationOverview');
            
            overview.innerHTML = `
                <div class="overview-grid">
                    <div class="overview-item">
                        <label>Application Number:</label>
                        <span>${application.application_number}</span>
                    </div>
                    <div class="overview-item">
                        <label>Applicant Name:</label>
                        <span>${application.full_name}</span>
                    </div>
                    <div class="overview-item">
                        <label>Email:</label>
                        <span>${application.email}</span>
                    </div>
                    <div class="overview-item">
                        <label>Phone:</label>
                        <span>${application.phone}</span>
                    </div>
                    <div class="overview-item">
                        <label>Application Type:</label>
                        <span>${application.application_type}</span>
                    </div>
                    <div class="overview-item">
                        <label>Passport Type:</label>
                        <span>${application.passport_type}</span>
                    </div>
                    <div class="overview-item">
                        <label>Current Status:</label>
                        <span class="status-badge" style="background-color: ${tracking.current_stage?.color || '#9ca3af'}">
                            ${tracking.current_stage?.icon || '📋'} ${tracking.current_stage?.name || 'Unknown'}
                        </span>
                    </div>
                    <div class="overview-item">
                        <label>Progress:</label>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${tracking.progress}%"></div>
                            <span class="progress-text">${tracking.progress}%</span>
                        </div>
                    </div>
                    <div class="overview-item">
                        <label>Applied:</label>
                        <span>${new Date(application.created_at).toLocaleDateString()}</span>
                    </div>
                    <div class="overview-item">
                        <label>Estimated Completion:</label>
                        <span>${tracking.estimated_completion || 'Calculating...'}</span>
                    </div>
                    <div class="overview-item">
                        <label>Total Fee:</label>
                        <span>M${application.total_fee || 0}</span>
                    </div>
                    <div class="overview-item">
                        <label>Payment Status:</label>
                        <span class="payment-status ${application.payment_status}">
                            ${application.payment_status || 'Pending'}
                        </span>
                    </div>
                </div>
                
                ${application.biometric_appointment.date ? `
                <div class="biometric-appointment">
                    <h4>Biometric Appointment</h4>
                    <div class="appointment-details">
                        <p><strong>Date:</strong> ${application.biometric_appointment.date}</p>
                        <p><strong>Time:</strong> ${application.biometric_appointment.time}</p>
                        ${application.biometric_appointment.guardian_required ? `
                        <p><strong>Guardian Required:</strong> Yes</p>
                        <p><strong>Guardian Name:</strong> ${application.biometric_appointment.guardian_name}</p>
                        <p><strong>Guardian Contact:</strong> ${application.biometric_appointment.guardian_contact}</p>
                        ` : ''}
                    </div>
                </div>
                ` : ''}
            `;
        }
        
        function displayProgressTimeline(tracking) {
            const timeline = document.getElementById('progressTimeline');
            const stages = [
                'received', 'processing', 'biometric_scheduled', 'biometric_captured',
                'under_review', 'approved', 'ready_for_collection', 'collected'
            ];
            
            let timelineHTML = '<div class="timeline">';
            
            stages.forEach((stage, index) => {
                const stageInfo = tracking.current_stage;
                const isCompleted = index < stages.indexOf(tracking.current_stage?.key || '');
                const isCurrent = stage === (tracking.current_stage?.key || '');
                
                timelineHTML += `
                    <div class="timeline-item ${isCompleted ? 'completed' : ''} ${isCurrent ? 'current' : ''}">
                        <div class="timeline-marker">
                            <div class="timeline-icon">${getStageIcon(stage)}</div>
                        </div>
                        <div class="timeline-content">
                            <h4>${getStageName(stage)}</h4>
                            <p>${getStageDescription(stage)}</p>
                            <div class="timeline-time">${getStageTime(stage)}</div>
                        </div>
                    </div>
                `;
            });
            
            timelineHTML += '</div>';
            timeline.innerHTML = timelineHTML;
        }
        
        function displayNextSteps(nextSteps) {
            const nextStepsDiv = document.getElementById('nextSteps');
            
            if (!nextSteps || nextSteps.length === 0) {
                nextStepsDiv.innerHTML = '<p class="muted">No next steps available</p>';
                return;
            }
            
            let stepsHTML = '<div class="steps-list">';
            nextSteps.forEach(step => {
                stepsHTML += `
                    <div class="step-item">
                        <div class="step-icon">→</div>
                        <div class="step-text">${step}</div>
                    </div>
                `;
            });
            
            stepsHTML += '</div>';
            nextStepsDiv.innerHTML = stepsHTML;
        }
        
        function displayNotifications(notifications) {
            const notificationsList = document.getElementById('notificationsList');
            
            if (!notifications || notifications.length === 0) {
                notificationsList.innerHTML = '<p class="muted">No notifications</p>';
                return;
            }
            
            let notificationsHTML = '<div class="notifications-container">';
            notifications.forEach(notification => {
                notificationsHTML += `
                    <div class="notification-item ${notification.is_read ? 'read' : 'unread'}">
                        <div class="notification-content">
                            <p>${notification.message}</p>
                            <div class="notification-time">${new Date(notification.created_at).toLocaleString()}</div>
                        </div>
                    </div>
                `;
            });
            
            notificationsHTML += '</div>';
            notificationsList.innerHTML = notificationsHTML;
        }
        
        function loadMyApplications() {
            document.getElementById('trackingResults').style.display = 'none';
            document.getElementById('myApplications').style.display = 'block';
            
            fetch('application-tracking-enhanced.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_user_applications'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMyApplications(data.applications);
                } else {
                    document.getElementById('applicationsGrid').innerHTML = '<div class="error">Error loading applications</div>';
                }
            })
            .catch(error => {
                console.error('Error loading applications:', error);
                document.getElementById('applicationsGrid').innerHTML = '<div class="error">Error loading applications</div>';
            });
        }
        
        function displayMyApplications(applications) {
            const grid = document.getElementById('applicationsGrid');
            
            if (!applications || applications.length === 0) {
                grid.innerHTML = '<div class="no-results">No applications found</div>';
                return;
            }
            
            let applicationsHTML = '';
            applications.forEach(app => {
                applicationsHTML += `
                    <div class="application-card status-${app.status}" onclick="trackApplicationById('${app.application_number}')">
                        <div class="application-header">
                            <h4>${app.full_name}</h4>
                            <span class="application-status">${app.stage_info?.name || app.status}</span>
                        </div>
                        <div class="application-details">
                            <p><strong>Application Number:</strong> ${app.application_number}</p>
                            <p><strong>Applied:</strong> ${new Date(app.created_at).toLocaleDateString()}</p>
                            <p><strong>Progress:</strong> ${app.progress}%</p>
                            <p><strong>Estimated Completion:</strong> ${app.estimated_completion || 'Calculating...'}</p>
                        </div>
                        <div class="application-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: ${app.progress}%"></div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            grid.innerHTML = applicationsHTML;
        }
        
        function trackApplicationById(applicationNumber) {
            document.getElementById('applicationId').value = applicationNumber;
            trackApplication();
        }
        
        function getStageIcon(stage) {
            const icons = {
                'received': '📋',
                'processing': '⏳',
                'biometric_scheduled': '📅',
                'biometric_captured': '👆',
                'under_review': '🔍',
                'approved': '✅',
                'ready_for_collection': '📬',
                'collected': '✨'
            };
            return icons[stage] || '📋';
        }
        
        function getStageName(stage) {
            const names = {
                'received': 'Application Received',
                'processing': 'Under Processing',
                'biometric_scheduled': 'Biometric Scheduled',
                'biometric_captured': 'Biometric Captured',
                'under_review': 'Final Review',
                'approved': 'Application Approved',
                'ready_for_collection': 'Ready for Collection',
                'collected': 'Passport Collected'
            };
            return names[stage] || stage;
        }
        
        function getStageDescription(stage) {
            const descriptions = {
                'received': 'Your application has been received and is being processed.',
                'processing': 'Your application is being reviewed by our team.',
                'biometric_scheduled': 'Your biometric appointment has been scheduled.',
                'biometric_captured': 'Your biometric data has been successfully captured.',
                'under_review': 'Your application is undergoing final review and verification.',
                'approved': 'Your application has been approved and passport is being prepared.',
                'ready_for_collection': 'Your passport is ready for collection.',
                'collected': 'Your passport has been successfully collected.'
            };
            return descriptions[stage] || 'Application stage.';
        }
        
        function getStageTime(stage) {
            const times = {
                'received': '0-1 days',
                'processing': '1-3 days',
                'biometric_scheduled': '3-5 days',
                'biometric_captured': '5-7 days',
                'under_review': '7-10 days',
                'approved': '10-12 days',
                'ready_for_collection': '12-14 days',
                'collected': 'Completed'
            };
            return times[stage] || 'Processing';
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
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', () => {
            // Check for application ID in URL
            const urlParams = new URLSearchParams(window.location.search);
            const applicationId = urlParams.get('application_id');
            
            if (applicationId) {
                document.getElementById('applicationId').value = applicationId;
                trackApplication();
            }
        });
    </script>
</body>
</html>
