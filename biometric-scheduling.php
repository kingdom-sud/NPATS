<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/flash.php';

// Biometric Appointment Scheduling System for Lesotho Passport Offices
class BiometricSchedulingSystem {
    private $pdo;
    private $districts = [
        'maseru' => 'Maseru',
        'berea' => 'Berea', 
        'leribe' => 'Leribe',
        'butha-buthe' => 'Butha-Buthe',
        'mafeteng' => 'Mafeteng',
        'mohales-hoek' => 'Mohale\'s Hoek',
        'quthing' => 'Quthing',
        'qachas-nek' => 'Qacha\'s Nek',
        'mokhotlong' => 'Mokhotlong',
        'thaba-tseka' => 'Thaba-Tseka'
    ];
    
    private $officeHours = [
        'weekday' => ['08:00', '16:30'],
        'saturday' => ['08:00', '12:00'],
        'sunday' => ['closed']
    ];
    
    private $appointmentDuration = 30; // 30 minutes per appointment
    private $maxAppointmentsPerDay = 40; // Maximum appointments per office per day
    
    public function __construct() {
        $this->pdo = db();
    }
    
    /**
     * Get available appointment slots for a district and date
     */
    public function getAvailableSlots($district, $date) {
        try {
            // Validate district
            if (!isset($this->districts[$district])) {
                return ['success' => false, 'message' => 'Invalid district'];
            }
            
            // Check if date is valid (not in past, not Sunday)
            $appointmentDate = new DateTime($date);
            $today = new DateTime();
            
            if ($appointmentDate < $today) {
                return ['success' => false, 'message' => 'Cannot book appointments in the past'];
            }
            
            $dayOfWeek = $appointmentDate->format('l');
            if ($dayOfWeek === 'Sunday') {
                return ['success' => false, 'message' => 'Offices are closed on Sundays'];
            }
            
            // Get office hours for the day
            $officeHours = $this->getOfficeHours($dayOfWeek);
            
            // Get existing appointments for the date
            $stmt = $this->pdo->prepare("
                SELECT appointment_time, duration_minutes
                FROM biometric_appointments 
                WHERE district = ? AND appointment_date = ? AND status != 'cancelled'
                ORDER BY appointment_time
            ");
            
            $stmt->execute([$district, $date]);
            $existingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Generate available time slots
            $availableSlots = $this->generateTimeSlots($officeHours, $existingAppointments);
            
            return [
                'success' => true,
                'district' => $this->districts[$district],
                'date' => $date,
                'day_of_week' => $dayOfWeek,
                'office_hours' => $officeHours,
                'available_slots' => $availableSlots,
                'total_slots' => count($availableSlots),
                'booked_slots' => count($existingAppointments)
            ];
            
        } catch (Exception $e) {
            error_log("Error getting available slots: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Book biometric appointment
     */
    public function bookAppointment($appointmentData) {
        try {
            // Validate appointment data
            $validation = $this->validateAppointmentData($appointmentData);
            if (!$validation['valid']) {
                return ['success' => false, 'message' => $validation['message']];
            }
            
            // Check if slot is still available
            $slotCheck = $this->checkSlotAvailability(
                $appointmentData['district'],
                $appointmentData['date'],
                $appointmentData['time']
            );
            
            if (!$slotCheck['available']) {
                return ['success' => false, 'message' => $slotCheck['message']];
            }
            
            // Generate appointment ID
            $appointmentId = 'BIO_' . uniqid() . '_' . time();
            
            // Insert appointment record
            $stmt = $this->pdo->prepare("
                INSERT INTO biometric_appointments 
                (appointment_id, application_id, user_id, applicant_name, 
                 applicant_type, district, appointment_date, appointment_time, 
                 duration_minutes, status, guardian_required, guardian_name, 
                 guardian_contact, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $success = $stmt->execute([
                $appointmentId,
                $appointmentData['application_id'],
                $_SESSION['user_id'] ?? null,
                $appointmentData['applicant_name'],
                $appointmentData['applicant_type'],
                $appointmentData['district'],
                $appointmentData['date'],
                $appointmentData['time'],
                $this->appointmentDuration,
                'scheduled',
                $appointmentData['applicant_type'] === 'minor' ? 1 : 0,
                $appointmentData['guardian_name'] ?? null,
                $appointmentData['guardian_contact'] ?? null
            ]);
            
            if ($success) {
                // Update application status
                $this->updateApplicationBiometricStatus($appointmentData['application_id'], 'scheduled', $appointmentId);
                
                // Send confirmation notification
                $this->sendAppointmentConfirmation($appointmentData, $appointmentId);
                
                // Log appointment booking
                $this->logAppointmentActivity($appointmentId, 'booked', $appointmentData);
                
                return [
                    'success' => true,
                    'appointment_id' => $appointmentId,
                    'message' => 'Biometric appointment scheduled successfully',
                    'confirmation_details' => [
                        'district' => $this->districts[$appointmentData['district']],
                        'date' => $appointmentData['date'],
                        'time' => $appointmentData['time'],
                        'duration' => $this->appointmentDuration . ' minutes',
                        'guardian_required' => $appointmentData['applicant_type'] === 'minor'
                    ]
                ];
            } else {
                return ['success' => false, 'message' => 'Failed to schedule appointment'];
            }
            
        } catch (Exception $e) {
            error_log("Error booking appointment: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Get appointment details
     */
    public function getAppointmentDetails($appointmentId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ba.*, a.full_name, a.email, a.phone
                FROM biometric_appointments ba
                JOIN applications a ON ba.application_id = a.id
                WHERE ba.appointment_id = ?
            ");
            
            $stmt->execute([$appointmentId]);
            $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            return [
                'success' => true,
                'appointment' => [
                    'appointment_id' => $appointment['appointment_id'],
                    'application_id' => $appointment['application_id'],
                    'applicant_name' => $appointment['applicant_name'],
                    'applicant_type' => $appointment['applicant_type'],
                    'district' => $this->districts[$appointment['district']],
                    'appointment_date' => $appointment['appointment_date'],
                    'appointment_time' => $appointment['appointment_time'],
                    'duration_minutes' => $appointment['duration_minutes'],
                    'status' => $appointment['status'],
                    'guardian_required' => $appointment['guardian_required'],
                    'guardian_name' => $appointment['guardian_name'],
                    'guardian_contact' => $appointment['guardian_contact'],
                    'created_at' => $appointment['created_at'],
                    'updated_at' => $appointment['updated_at']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Error getting appointment details: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Cancel appointment
     */
    public function cancelAppointment($appointmentId, $reason = '') {
        try {
            // Get appointment details first
            $appointmentResult = $this->getAppointmentDetails($appointmentId);
            if (!$appointmentResult['success']) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            $appointment = $appointmentResult['appointment'];
            
            // Check if appointment can be cancelled (not completed)
            if ($appointment['status'] === 'completed') {
                return ['success' => false, 'message' => 'Cannot cancel completed appointment'];
            }
            
            // Update appointment status
            $stmt = $this->pdo->prepare("
                UPDATE biometric_appointments 
                SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW()
                WHERE appointment_id = ?
            ");
            
            $success = $stmt->execute([$reason, $appointmentId]);
            
            if ($success) {
                // Update application status
                $this->updateApplicationBiometricStatus($appointment['application_id'], 'cancelled');
                
                // Send cancellation notification
                $this->sendAppointmentCancellation($appointment, $reason);
                
                // Log cancellation
                $this->logAppointmentActivity($appointmentId, 'cancelled', ['reason' => $reason]);
                
                return [
                    'success' => true,
                    'message' => 'Appointment cancelled successfully'
                ];
            } else {
                return ['success' => false, 'message' => 'Failed to cancel appointment'];
            }
            
        } catch (Exception $e) {
            error_log("Error cancelling appointment: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Get user appointments
     */
    public function getUserAppointments($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ba.*, a.full_name, a.email
                FROM biometric_appointments ba
                JOIN applications a ON ba.application_id = a.id
                WHERE ba.user_id = ?
                ORDER BY ba.appointment_date DESC, ba.appointment_time DESC
                LIMIT 10
            ");
            
            $stmt->execute([$userId]);
            $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format appointments with district names
            foreach ($appointments as &$appointment) {
                $appointment['district_name'] = $this->districts[$appointment['district']] ?? $appointment['district'];
            }
            
            return [
                'success' => true,
                'appointments' => $appointments,
                'total' => count($appointments)
            ];
            
        } catch (Exception $e) {
            error_log("Error getting user appointments: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Get district analytics
     */
    public function getDistrictAnalytics($district, $dateFrom = null, $dateTo = null) {
        try {
            $dateCondition = "";
            $params = [$district];
            
            if ($dateFrom && $dateTo) {
                $dateCondition = "AND appointment_date BETWEEN ? AND ?";
                $params[] = $dateFrom;
                $params[] = $dateTo;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    DATE(appointment_date) as date,
                    COUNT(*) as total_appointments,
                    COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_appointments,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_appointments,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_appointments,
                    COUNT(CASE WHEN applicant_type = 'minor' THEN 1 END) as minor_appointments,
                    COUNT(CASE WHEN applicant_type = 'adult' THEN 1 END) as adult_appointments,
                    AVG(duration_minutes) as avg_duration
                FROM biometric_appointments
                WHERE district = ? $dateCondition
                GROUP BY DATE(appointment_date)
                ORDER BY date DESC
                LIMIT 30
            ");
            
            $stmt->execute($params);
            $analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'district' => $this->districts[$district] ?? $district,
                'analytics' => $analytics,
                'summary' => $this->calculateSummaryStats($analytics)
            ];
            
        } catch (Exception $e) {
            error_log("Error getting district analytics: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    /**
     * Private helper methods
     */
    private function getOfficeHours($dayOfWeek) {
        switch (strtolower($dayOfWeek)) {
            case 'saturday':
                return $this->officeHours['saturday'];
            case 'sunday':
                return $this->officeHours['sunday'];
            default:
                return $this->officeHours['weekday'];
        }
    }
    
    private function generateTimeSlots($officeHours, $existingAppointments) {
        $slots = [];
        
        if ($officeHours[0] === 'closed') {
            return $slots;
        }
        
        $startTime = new DateTime($officeHours[0]);
        $endTime = new DateTime($officeHours[1]);
        $interval = new DateInterval('PT' . $this->appointmentDuration . 'M');
        
        // Generate all possible slots
        $currentSlot = clone $startTime;
        $slotIndex = 0;
        
        while ($currentSlot < $endTime && $slotIndex < $this->maxAppointmentsPerDay) {
            $slotTime = $currentSlot->format('H:i');
            
            // Check if slot conflicts with existing appointments
            $isAvailable = true;
            foreach ($existingAppointments as $existing) {
                $existingStart = new DateTime($existing['appointment_time']);
                $existingEnd = (clone $existingStart)->add(new DateInterval('PT' . $existing['duration_minutes'] . 'M'));
                
                if ($currentSlot >= $existingStart && $currentSlot < $existingEnd) {
                    $isAvailable = false;
                    break;
                }
            }
            
            if ($isAvailable) {
                $slots[] = [
                    'time' => $slotTime,
                    'available' => true,
                    'slot_index' => $slotIndex
                ];
            } else {
                $slots[] = [
                    'time' => $slotTime,
                    'available' => false,
                    'slot_index' => $slotIndex
                ];
            }
            
            $currentSlot->add($interval);
            $slotIndex++;
        }
        
        return $slots;
    }
    
    private function validateAppointmentData($data) {
        $requiredFields = ['application_id', 'applicant_name', 'applicant_type', 'district', 'date', 'time'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return ['valid' => false, 'message' => "Missing required field: {$field}"];
            }
        }
        
        // Validate district
        if (!isset($this->districts[$data['district']])) {
            return ['valid' => false, 'message' => 'Invalid district'];
        }
        
        // Validate date format
        if (!DateTime::createFromFormat('Y-m-d', $data['date'])) {
            return ['valid' => false, 'message' => 'Invalid date format'];
        }
        
        // Validate time format
        if (!DateTime::createFromFormat('H:i', $data['time'])) {
            return ['valid' => false, 'message' => 'Invalid time format'];
        }
        
        // Validate guardian information for minors
        if ($data['applicant_type'] === 'minor') {
            if (!isset($data['guardian_name']) || empty($data['guardian_name'])) {
                return ['valid' => false, 'message' => 'Guardian name is required for minor applicants'];
            }
            if (!isset($data['guardian_contact']) || empty($data['guardian_contact'])) {
                return ['valid' => false, 'message' => 'Guardian contact is required for minor applicants'];
            }
        }
        
        return ['valid' => true, 'message' => 'Validation passed'];
    }
    
    private function checkSlotAvailability($district, $date, $time) {
        $slots = $this->getAvailableSlots($district, $date);
        
        if (!$slots['success']) {
            return ['available' => false, 'message' => $slots['message']];
        }
        
        foreach ($slots['available_slots'] as $slot) {
            if ($slot['time'] === $time && $slot['available']) {
                return ['available' => true, 'message' => 'Slot available'];
            }
        }
        
        return ['available' => false, 'message' => 'Time slot not available'];
    }
    
    private function updateApplicationBiometricStatus($applicationId, $status, $appointmentId = null) {
        $stmt = $this->pdo->prepare("
            UPDATE applications 
            SET biometric_status = ?, biometric_appointment_id = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        return $stmt->execute([$status, $appointmentId, $applicationId]);
    }
    
    private function sendAppointmentConfirmation($appointmentData, $appointmentId) {
        // Simulate sending confirmation email/SMS
        $message = "Your biometric appointment has been scheduled:\n\n";
        $message .= "Appointment ID: {$appointmentId}\n";
        $message .= "Applicant: {$appointmentData['applicant_name']}\n";
        $message .= "District: {$this->districts[$appointmentData['district']]}\n";
        $message .= "Date: {$appointmentData['date']}\n";
        $message .= "Time: {$appointmentData['time']}\n";
        $message .= "Duration: {$this->appointmentDuration} minutes\n";
        
        if ($appointmentData['applicant_type'] === 'minor') {
            $message .= "\nNote: Guardian must accompany minor applicant.\n";
            $message .= "Guardian: {$appointmentData['guardian_name']}\n";
        }
        
        // Log confirmation (in production, this would send actual email/SMS)
        error_log("Appointment confirmation sent: {$message}");
    }
    
    private function sendAppointmentCancellation($appointment, $reason) {
        // Simulate sending cancellation notification
        $message = "Your biometric appointment has been cancelled:\n\n";
        $message .= "Appointment ID: {$appointment['appointment_id']}\n";
        $message .= "Date: {$appointment['appointment_date']}\n";
        $message .= "Time: {$appointment['appointment_time']}\n";
        $message .= "Reason: {$reason}\n";
        
        // Log cancellation (in production, this would send actual email/SMS)
        error_log("Appointment cancellation sent: {$message}");
    }
    
    private function logAppointmentActivity($appointmentId, $activity, $details = []) {
        $stmt = $this->pdo->prepare("
            INSERT INTO appointment_activity_log 
            (appointment_id, activity_type, activity_details, created_at, user_id)
            VALUES (?, ?, ?, NOW(), ?)
        ");
        
        return $stmt->execute([
            $appointmentId,
            $activity,
            json_encode($details),
            $_SESSION['user_id'] ?? null
        ]);
    }
    
    private function calculateSummaryStats($analytics) {
        if (empty($analytics)) {
            return [];
        }
        
        $totalAppointments = array_sum(array_column($analytics, 'total_appointments'));
        $completedAppointments = array_sum(array_column($analytics, 'completed_appointments'));
        $cancelledAppointments = array_sum(array_column($analytics, 'cancelled_appointments'));
        $minorAppointments = array_sum(array_column($analytics, 'minor_appointments'));
        $adultAppointments = array_sum(array_column($analytics, 'adult_appointments'));
        
        return [
            'total_appointments' => $totalAppointments,
            'completed_appointments' => $completedAppointments,
            'cancelled_appointments' => $cancelledAppointments,
            'completion_rate' => $totalAppointments > 0 ? round(($completedAppointments / $totalAppointments) * 100, 2) : 0,
            'minor_appointments' => $minorAppointments,
            'adult_appointments' => $adultAppointments,
            'avg_duration' => array_sum(array_column($analytics, 'avg_duration')) / count($analytics)
        ];
    }
    
    /**
     * Create biometric scheduling tables
     */
    public function createBiometricTables() {
        $sql1 = "
            CREATE TABLE IF NOT EXISTS biometric_appointments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                appointment_id VARCHAR(64) UNIQUE NOT NULL,
                application_id INT NOT NULL,
                user_id INT NULL,
                applicant_name VARCHAR(255) NOT NULL,
                applicant_type ENUM('adult', 'minor') NOT NULL,
                district VARCHAR(50) NOT NULL,
                appointment_date DATE NOT NULL,
                appointment_time TIME NOT NULL,
                duration_minutes INT DEFAULT 30,
                status ENUM('scheduled', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
                guardian_required BOOLEAN DEFAULT FALSE,
                guardian_name VARCHAR(255) NULL,
                guardian_contact VARCHAR(100) NULL,
                cancellation_reason TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_appointment_id (appointment_id),
                INDEX idx_application_id (application_id),
                INDEX idx_user_id (user_id),
                INDEX idx_district (district),
                INDEX idx_appointment_date (appointment_date),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $sql2 = "
            CREATE TABLE IF NOT EXISTS appointment_activity_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                appointment_id VARCHAR(64) NOT NULL,
                activity_type ENUM('booked', 'completed', 'cancelled', 'rescheduled', 'no_show') NOT NULL,
                activity_details JSON NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                user_id INT NULL,
                INDEX idx_appointment_id (appointment_id),
                INDEX idx_activity_type (activity_type),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        try {
            $this->pdo->exec($sql1);
            $this->pdo->exec($sql2);
            return true;
        } catch (Exception $e) {
            error_log("Error creating biometric tables: " . $e->getMessage());
            return false;
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $schedulingSystem = new BiometricSchedulingSystem();
    
    switch ($_POST['action']) {
        case 'get_available_slots':
            $district = $_POST['district'] ?? '';
            $date = $_POST['date'] ?? '';
            
            $result = $schedulingSystem->getAvailableSlots($district, $date);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'book_appointment':
            $result = $schedulingSystem->bookAppointment($_POST);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'cancel_appointment':
            $appointmentId = $_POST['appointment_id'] ?? '';
            $reason = $_POST['reason'] ?? '';
            
            $result = $schedulingSystem->cancelAppointment($appointmentId, $reason);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'get_appointment_details':
            $appointmentId = $_POST['appointment_id'] ?? '';
            
            $result = $schedulingSystem->getAppointmentDetails($appointmentId);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'get_user_appointments':
            $userId = $_SESSION['user_id'] ?? 0;
            
            $result = $schedulingSystem->getUserAppointments($userId);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
            
        case 'get_district_analytics':
            $district = $_POST['district'] ?? '';
            $dateFrom = $_POST['date_from'] ?? null;
            $dateTo = $_POST['date_to'] ?? null;
            
            $result = $schedulingSystem->getDistrictAnalytics($district, $dateFrom, $dateTo);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
    }
}

// Create biometric scheduling tables if they don't exist
$schedulingSystem = new BiometricSchedulingSystem();
$schedulingSystem->createBiometricTables();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biometric Appointment Scheduling - NPATS</title>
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
                        <span class="brand__tag">Biometric Scheduling</span>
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
        <section class="section" id="scheduling">
            <div class="container">
                <header class="section__header">
                    <h1 class="section__title">Biometric Appointment Scheduling</h1>
                    <p class="section__subtitle">Schedule your biometric capture appointment at any Lesotho passport office</p>
                </header>

                <div class="grid grid--2">
                    <!-- Appointment Booking Panel -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">Book Appointment</h3>
                        </header>
                        
                        <form id="appointmentForm" class="form">
                            <div class="field">
                                <label class="label" for="district">Passport Office District</label>
                                <select class="select" id="district" required onchange="loadAvailableSlots()">
                                    <option value="">Select district</option>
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
                                <label class="label" for="appointment_date">Appointment Date</label>
                                <input class="input" type="date" id="appointment_date" required onchange="loadAvailableSlots()">
                                <div class="help muted">Select date for biometric appointment</div>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="applicant_name">Applicant Name</label>
                                <input class="input" type="text" id="applicant_name" required readonly>
                                <div class="help muted">Auto-populated from application</div>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="applicant_type">Applicant Type</label>
                                <input class="input" type="text" id="applicant_type" required readonly>
                                <div class="help muted">Auto-populated from application</div>
                            </div>
                            
                            <div class="field" id="guardianFields" style="display: none;">
                                <label class="label" for="guardian_name">Guardian Name *</label>
                                <input class="input" type="text" id="guardian_name" placeholder="Enter guardian's full name">
                                <div class="help muted">Required for minor applicants</div>
                            </div>
                            
                            <div class="field" id="guardianContactFields" style="display: none;">
                                <label class="label" for="guardian_contact">Guardian Contact *</label>
                                <input class="input" type="tel" id="guardian_contact" placeholder="+233 XX XXX XXXX">
                                <div class="help muted">Guardian phone number for verification</div>
                            </div>
                            
                            <div class="field">
                                <label class="label" for="application_id">Application ID</label>
                                <input class="input" type="text" id="application_id" required readonly>
                                <div class="help muted">Application ID from submitted application</div>
                            </div>
                            
                            <!-- Available Time Slots -->
                            <div class="time-slots" id="timeSlots" style="display: none;">
                                <h4>Available Time Slots</h4>
                                <div class="slots-grid" id="slotsGrid">
                                    <!-- Time slots will be loaded here -->
                                </div>
                                <div class="office-hours" id="officeHours">
                                    <!-- Office hours will be displayed here -->
                                </div>
                            </div>
                            
                            <div class="form__actions">
                                <button type="button" class="btn btn--primary btn--glow" onclick="bookAppointment()" id="bookBtn" disabled>
                                    Book Appointment
                                </button>
                                <button type="button" class="btn btn--ghost" onclick="resetForm()">
                                    Reset
                                </button>
                            </div>
                        </form>
                    </article>

                    <!-- My Appointments Panel -->
                    <article class="panel glass">
                        <header class="panel__header">
                            <h3 class="panel__title">My Appointments</h3>
                        </header>
                        
                        <div class="appointments-list" id="appointmentsList">
                            <div class="loading">Loading appointments...</div>
                        </div>
                        
                        <div class="form__actions">
                            <button type="button" class="btn btn--secondary" onclick="loadMyAppointments()">
                                Refresh
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <script>
        let selectedTimeSlot = null;
        let appointmentData = {};
        
        // Load application data from URL parameters
        function loadApplicationData() {
            const urlParams = new URLSearchParams(window.location.search);
            const applicationId = urlParams.get('application_id');
            const applicantName = urlParams.get('applicant_name');
            const applicantType = urlParams.get('applicant_type');
            
            if (applicationId) {
                document.getElementById('application_id').value = applicationId;
                appointmentData.application_id = applicationId;
            }
            
            if (applicantName) {
                document.getElementById('applicant_name').value = applicantName;
                appointmentData.applicant_name = applicantName;
            }
            
            if (applicantType) {
                document.getElementById('applicant_type').value = applicantType;
                appointmentData.applicant_type = applicantType;
                
                // Show guardian fields for minors
                if (applicantType === 'minor') {
                    document.getElementById('guardianFields').style.display = 'block';
                    document.getElementById('guardianContactFields').style.display = 'block';
                }
            }
        }
        
        function loadAvailableSlots() {
            const district = document.getElementById('district').value;
            const date = document.getElementById('appointment_date').value;
            
            if (!district || !date) return;
            
            // Show loading state
            document.getElementById('timeSlots').style.display = 'block';
            document.getElementById('slotsGrid').innerHTML = '<div class="loading">Loading available slots...</div>';
            
            fetch('biometric-scheduling.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_available_slots',
                    district: district,
                    date: date
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayAvailableSlots(data);
                } else {
                    document.getElementById('slotsGrid').innerHTML = `<div class="error">${data.message}</div>`;
                }
            })
            .catch(error => {
                console.error('Error loading slots:', error);
                document.getElementById('slotsGrid').innerHTML = '<div class="error">Error loading available slots</div>';
            });
        }
        
        function displayAvailableSlots(data) {
            const slotsGrid = document.getElementById('slotsGrid');
            const officeHours = document.getElementById('officeHours');
            
            // Display office hours
            officeHours.innerHTML = `
                <h5>Office Hours</h5>
                <p><strong>Day:</strong> ${data.day_of_week}</p>
                <p><strong>Hours:</strong> ${data.office_hours[0]} - ${data.office_hours[1]}</p>
                <p><strong>Total Slots:</strong> ${data.total_slots} available</p>
            `;
            
            // Display time slots
            if (data.available_slots.length === 0) {
                slotsGrid.innerHTML = '<div class="no-slots">No available slots for this date</div>';
                document.getElementById('bookBtn').disabled = true;
                return;
            }
            
            let slotsHTML = '<div class="slots-container">';
            data.available_slots.forEach(slot => {
                const slotClass = slot.available ? 'slot available' : 'slot unavailable';
                const onclick = slot.available ? `onclick="selectTimeSlot('${slot.time}')"` : '';
                
                slotsHTML += `
                    <div class="${slotClass}" ${onclick}>
                        <div class="slot-time">${slot.time}</div>
                        <div class="slot-status">${slot.available ? 'Available' : 'Booked'}</div>
                    </div>
                `;
            });
            
            slotsHTML += '</div>';
            slotsGrid.innerHTML = slotsHTML;
        }
        
        function selectTimeSlot(time) {
            // Remove previous selection
            document.querySelectorAll('.slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            // Add selection to clicked slot
            event.currentTarget.classList.add('selected');
            selectedTimeSlot = time;
            
            // Enable booking button
            document.getElementById('bookBtn').disabled = false;
        }
        
        function bookAppointment() {
            if (!selectedTimeSlot) {
                showNotification('Please select a time slot', 'error');
                return;
            }
            
            // Collect form data
            appointmentData.district = document.getElementById('district').value;
            appointmentData.date = document.getElementById('appointment_date').value;
            appointmentData.time = selectedTimeSlot;
            
            if (appointmentData.applicant_type === 'minor') {
                appointmentData.guardian_name = document.getElementById('guardian_name').value;
                appointmentData.guardian_contact = document.getElementById('guardian_contact').value;
            }
            
            // Validate required fields
            if (!appointmentData.guardian_name && appointmentData.applicant_type === 'minor') {
                showNotification('Guardian name is required for minor applicants', 'error');
                return;
            }
            
            if (!appointmentData.guardian_contact && appointmentData.applicant_type === 'minor') {
                showNotification('Guardian contact is required for minor applicants', 'error');
                return;
            }
            
            // Show loading state
            document.getElementById('bookBtn').disabled = true;
            document.getElementById('bookBtn').innerHTML = '<span class="spinner"></span> Booking...';
            
            fetch('biometric-scheduling.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'book_appointment',
                    ...appointmentData
                })
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('bookBtn').disabled = false;
                document.getElementById('bookBtn').innerHTML = 'Book Appointment';
                
                if (data.success) {
                    showNotification('Appointment booked successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = `appointment-confirmation.php?appointment_id=${data.appointment_id}`;
                    }, 2000);
                } else {
                    showNotification(data.message || 'Failed to book appointment', 'error');
                }
            })
            .catch(error => {
                document.getElementById('bookBtn').disabled = false;
                document.getElementById('bookBtn').innerHTML = 'Book Appointment';
                showNotification('Error booking appointment', 'error');
                console.error('Booking error:', error);
            });
        }
        
        function loadMyAppointments() {
            document.getElementById('appointmentsList').innerHTML = '<div class="loading">Loading appointments...</div>';
            
            fetch('biometric-scheduling.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_user_appointments'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMyAppointments(data.appointments);
                } else {
                    document.getElementById('appointmentsList').innerHTML = '<div class="error">Error loading appointments</div>';
                }
            })
            .catch(error => {
                console.error('Error loading appointments:', error);
                document.getElementById('appointmentsList').innerHTML = '<div class="error">Error loading appointments</div>';
            });
        }
        
        function displayMyAppointments(appointments) {
            const appointmentsList = document.getElementById('appointmentsList');
            
            if (appointments.length === 0) {
                appointmentsList.innerHTML = '<div class="no-appointments">No appointments scheduled</div>';
                return;
            }
            
            let appointmentsHTML = '<div class="appointments-container">';
            appointments.forEach(appointment => {
                const statusClass = appointment.status === 'scheduled' ? 'scheduled' : 
                                   appointment.status === 'completed' ? 'completed' : 
                                   appointment.status === 'cancelled' ? 'cancelled' : 'no-show';
                
                appointmentsHTML += `
                    <div class="appointment-card ${statusClass}">
                        <div class="appointment-header">
                            <h4>${appointment.applicant_name}</h4>
                            <span class="appointment-status">${appointment.status}</span>
                        </div>
                        <div class="appointment-details">
                            <p><strong>Date:</strong> ${appointment.appointment_date}</p>
                            <p><strong>Time:</strong> ${appointment.appointment_time}</p>
                            <p><strong>District:</strong> ${appointment.district_name}</p>
                            <p><strong>Duration:</strong> ${appointment.duration_minutes} minutes</p>
                            ${appointment.guardian_required ? `<p><strong>Guardian Required:</strong> Yes</p>` : ''}
                        </div>
                        <div class="appointment-actions">
                            ${appointment.status === 'scheduled' ? 
                                `<button class="btn btn--small btn--secondary" onclick="cancelAppointment('${appointment.appointment_id}')">Cancel</button>` : 
                                ''}
                        </div>
                    </div>
                `;
            });
            
            appointmentsHTML += '</div>';
            appointmentsList.innerHTML = appointmentsHTML;
        }
        
        function cancelAppointment(appointmentId) {
            if (!confirm('Are you sure you want to cancel this appointment?')) {
                return;
            }
            
            const reason = prompt('Please provide a reason for cancellation:');
            
            fetch('biometric-scheduling.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'cancel_appointment',
                    appointment_id: appointmentId,
                    reason: reason || ''
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Appointment cancelled successfully', 'success');
                    loadMyAppointments(); // Refresh appointments list
                } else {
                    showNotification(data.message || 'Failed to cancel appointment', 'error');
                }
            })
            .catch(error => {
                showNotification('Error cancelling appointment', 'error');
                console.error('Cancellation error:', error);
            });
        }
        
        function resetForm() {
            document.getElementById('appointmentForm').reset();
            document.getElementById('timeSlots').style.display = 'none';
            document.getElementById('bookBtn').disabled = true;
            selectedTimeSlot = null;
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
            loadApplicationData();
            loadMyAppointments();
        });
    </script>
</body>
</html>
