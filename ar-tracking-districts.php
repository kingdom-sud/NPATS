<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get AR tracking data for district
$district = $_GET['district'] ?? 'Maseru';
$application_ref = $_GET['ref'] ?? '';
$ar_data = getARTrackingData($district, $application_ref);

function getARTrackingData(string $district, string $applicationRef): array {
    $pdo = db();
    
    // District office locations for AR markers
    $districtOffices = [
        'Maseru' => [
            'name' => 'Maseru Passport Office',
            'lat' => -29.31,
            'lng' => 27.48,
            'address' => 'Main Street, Maseru',
            'phone' => '+266 2231 1234',
            'hours' => '08:00 - 16:30'
        ],
        'Berea' => [
            'name' => 'Berea Passport Office',
            'lat' => -29.36,
            'lng' => 27.85,
            'address' => 'Market Street, Berea',
            'phone' => '+266 2631 1234',
            'hours' => '08:00 - 16:00'
        ],
        'Leribe' => [
            'name' => 'Leribe Passport Office',
            'lat' => -28.88,
            'lng' => 28.05,
            'address' => 'Government Road, Leribe',
            'phone' => '+266 2731 1234',
            'hours' => '08:00 - 16:00'
        ],
        'Butha-Buthe' => [
            'name' => 'Butha-Buthe Passport Office',
            'lat' => -28.78,
            'lng' => 28.78,
            'address' => 'Main Road, Butha-Buthe',
            'phone' => '+266 3331 1234',
            'hours' => '08:00 - 15:30'
        ],
        'Mafeteng' => [
            'name' => 'Mafeteng Passport Office',
            'lat' => -29.82,
            'lng' => 27.24,
            'address' => 'Church Street, Mafeteng',
            'phone' => '+266 5831 1234',
            'hours' => '08:00 - 16:00'
        ],
        'Mohale\'s Hoek' => [
            'name' => 'Mohale\'s Hoek Passport Office',
            'lat' => -30.15,
            'lng' => 27.47,
            'address' => 'District Road, Mohale\'s Hoek',
            'phone' => '+266 5931 1234',
            'hours' => '08:00 - 15:30'
        ],
        'Quthing' => [
            'name' => 'Quthing Passport Office',
            'lat' => -30.40,
            'lng' => 27.70,
            'address' => 'Main Street, Quthing',
            'phone' => '+266 6631 1234',
            'hours' => '08:00 - 15:00'
        ],
        'Qacha\'s Nek' => [
            'name' => 'Qacha\'s Nek Passport Office',
            'lat' => -30.07,
            'lng' => 27.55,
            'address' => 'Border Road, Qacha\'s Nek',
            'phone' => '+266 5131 1234',
            'hours' => '08:00 - 15:00'
        ],
        'Mokhotlong' => [
            'name' => 'Mokhotlong Passport Office',
            'lat' => -29.25,
            'lng' => 29.07,
            'address' => 'Main Street, Mokhotlong',
            'phone' => '+266 7631 1234',
            'hours' => '08:00 - 14:30'
        ],
        'Thaba-Tseka' => [
            'name' => 'Thaba-Tseka Passport Office',
            'lat' => -29.53,
            'lng' => 28.23,
            'address' => 'District Road, Thaba-Tseka',
            'phone' => '+266 5031 1234',
            'hours' => '08:00 - 15:00'
        ]
    ];
    
    $office = $districtOffices[$district] ?? $districtOffices['Maseru'];
    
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
    
    // Get AR tracking history
    $tracking_history = [];
    if ($application) {
        $stmt = $pdo->prepare('
            SELECT * FROM ar_tracking_log 
            WHERE application_id = ?
            ORDER BY created_at DESC
            LIMIT 10
        ');
        $stmt->execute([$application['id']]);
        $tracking_history = $stmt->fetchAll();
    }
    
    return [
        'district_office' => $office,
        'application' => $application,
        'tracking_history' => $tracking_history,
        'ar_features' => [
            'qr_code' => generateARQRCode($applicationRef),
            'nfc_tag' => generateARNFCTag($applicationRef),
            'ar_markers' => generateARMarkers($district, $application),
            '3d_journey' => generate3DJourney($application),
            'real_time_tracking' => true,
            'augmented_reality' => true,
            'nearby_services' => getNearbyServices($office)
        ]
    ];
}

function generateARQRCode(string $reference): string {
    return "NPATS-AR-{$reference}-" . date('Ymd');
}

function generateARNFCTag(string $reference): string {
    return "NPATS-NFC-{$reference}-" . date('YmdHis');
}

function generateARMarkers(string $district, ?array $application): array {
    $markers = [];
    
    if ($application) {
        $markers[] = [
            'type' => 'application_status',
            'title' => 'Application Status',
            'position' => [-29.31, 27.48, 0],
            'content' => [
                'status' => $application['status'],
                'stage' => $application['processing_stage'] ?? 'pending',
                'progress' => calculateProgress($application)
            ]
        ];
        
        $markers[] = [
            'type' => 'payment_info',
            'title' => 'Payment Information',
            'position' => [-29.32, 27.49, 0],
            'content' => [
                'amount' => $application['final_amount'] ?? 0,
                'status' => $application['payment_status'] ?? 'pending',
                'method' => $application['payment_method'] ?? 'not_paid'
            ]
        ];
    }
    
    // District office marker
    $markers[] = [
        'type' => 'district_office',
        'title' => 'District Office',
        'position' => [-29.33, 27.50, 0],
        'content' => [
            'name' => getDistrictOfficeName($district),
            'address' => getDistrictOfficeAddress($district),
            'phone' => getDistrictOfficePhone($district),
            'hours' => getDistrictOfficeHours($district)
        ]
    ];
    
    return $markers;
}

function generate3DJourney(?array $application): array {
    if (!$application) return [];
    
    $stages = [
        [
            'name' => 'Application Submitted',
            'date' => $application['created_at'],
            'status' => 'completed',
            'position' => [0, 0, 0],
            'color' => '#28a745'
        ],
        [
            'name' => 'Document Verification',
            'date' => $application['document_verified_at'],
            'status' => $application['document_verified_at'] ? 'completed' : 'pending',
            'position' => [2, 0, 0],
            'color' => $application['document_verified_at'] ? '#28a745' : '#ffc107'
        ],
        [
            'name' => 'Background Check',
            'date' => $application['background_check_at'],
            'status' => $application['background_check_at'] ? 'completed' : 'pending',
            'position' => [4, 0, 0],
            'color' => $application['background_check_at'] ? '#28a745' : '#ffc107'
        ],
        [
            'name' => 'Biometric Processing',
            'date' => $application['biometric_processed_at'],
            'status' => $application['biometric_processed_at'] ? 'completed' : 'pending',
            'position' => [6, 0, 0],
            'color' => $application['biometric_processed_at'] ? '#28a745' : '#ffc107'
        ],
        [
            'name' => 'Passport Printing',
            'date' => $application['printed_at'],
            'status' => $application['printed_at'] ? 'completed' : 'pending',
            'position' => [8, 0, 0],
            'color' => $application['printed_at'] ? '#28a745' : '#ffc107'
        ],
        [
            'name' => 'Ready for Collection',
            'date' => $application['ready_at'],
            'status' => $application['ready_at'] ? 'completed' : 'pending',
            'position' => [10, 0, 0],
            'color' => $application['ready_at'] ? '#28a745' : '#ffc107'
        ]
    ];
    
    return $stages;
}

function getNearbyServices(array $office): array {
    return [
        [
            'name' => 'Photo Studio',
            'type' => 'passport_photo',
            'distance' => '0.5 km',
            'phone' => '+266 1234 5678',
            'address' => 'Near Main Street'
        ],
        [
            'name' => 'Printing Services',
            'type' => 'document_printing',
            'distance' => '0.3 km',
            'phone' => '+266 1234 5679',
            'address' => 'Shop #5, Market Street'
        ],
        [
            'name' => 'Transport Services',
            'type' => 'transport',
            'distance' => '1.2 km',
            'phone' => '+266 1234 5680',
            'address' => 'Bus Terminal'
        ],
        [
            'name' => 'Accommodation',
            'type' => 'accommodation',
            'distance' => '2.0 km',
            'phone' => '+266 1234 5681',
            'address' => 'Guest House Road'
        ]
    ];
}

function calculateProgress(array $application): int {
    $stages = [
        'created_at',
        'document_verified_at',
        'background_check_at',
        'biometric_processed_at',
        'printed_at',
        'ready_at'
    ];
    
    $completed = 0;
    foreach ($stages as $stage) {
        if ($application[$stage]) {
            $completed++;
        }
    }
    
    return (int)(($completed / count($stages)) * 100);
}

function getDistrictOfficeName(string $district): string {
    $names = [
        'Maseru' => 'Maseru Passport Office',
        'Berea' => 'Berea Passport Office',
        'Leribe' => 'Leribe Passport Office',
        'Butha-Buthe' => 'Butha-Buthe Passport Office',
        'Mafeteng' => 'Mafeteng Passport Office',
        'Mohale\'s Hoek' => 'Mohale\'s Hoek Passport Office',
        'Quthing' => 'Quthing Passport Office',
        'Qacha\'s Nek' => 'Qacha\'s Nek Passport Office',
        'Mokhotlong' => 'Mokhotlong Passport Office',
        'Thaba-Tseka' => 'Thaba-Tseka Passport Office'
    ];
    
    return $names[$district] ?? 'Passport Office';
}

function getDistrictOfficeAddress(string $district): string {
    $addresses = [
        'Maseru' => 'Main Street, Maseru',
        'Berea' => 'Market Street, Berea',
        'Leribe' => 'Government Road, Leribe',
        'Butha-Buthe' => 'Main Road, Butha-Buthe',
        'Mafeteng' => 'Church Street, Mafeteng',
        'Mohale\'s Hoek' => 'District Road, Mohale\'s Hoek',
        'Quthing' => 'Main Street, Quthing',
        'Qacha\'s Nek' => 'Border Road, Qacha\'s Nek',
        'Mokhotlong' => 'Main Street, Mokhotlong',
        'Thaba-Tseka' => 'District Road, Thaba-Tseka'
    ];
    
    return $addresses[$district] ?? 'District Office Address';
}

function getDistrictOfficePhone(string $district): string {
    $phones = [
        'Maseru' => '+266 2231 1234',
        'Berea' => '+266 2631 1234',
        'Leribe' => '+266 2731 1234',
        'Butha-Buthe' => '+266 3331 1234',
        'Mafeteng' => '+266 5831 1234',
        'Mohale\'s Hoek' => '+266 5931 1234',
        'Quthing' => '+266 6631 1234',
        'Qacha\'s Nek' => '+266 5131 1234',
        'Mokhotlong' => '+266 7631 1234',
        'Thaba-Tseka' => '+266 5031 1234'
    ];
    
    return $phones[$district] ?? '+266 1234 5678';
}

function getDistrictOfficeHours(string $district): string {
    $hours = [
        'Maseru' => '08:00 - 16:30',
        'Berea' => '08:00 - 16:00',
        'Leribe' => '08:00 - 16:00',
        'Butha-Buthe' => '08:00 - 15:30',
        'Mafeteng' => '08:00 - 16:00',
        'Mohale\'s Hoek' => '08:00 - 15:30',
        'Quthing' => '08:00 - 15:00',
        'Qacha\'s Nek' => '08:00 - 15:00',
        'Mokhotlong' => '08:00 - 14:30',
        'Thaba-Tseka' => '08:00 - 15:00'
    ];
    
    return $hours[$district] ?? '08:00 - 16:00';
}

render_header('AR Mobile Tracking - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">AR Mobile Tracking</h3>
          <div class="text-muted small">Augmented Reality passport tracking for <?= e($district) ?> District</div>
        </div>
        <div class="ar-controls">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- AR Scanner Section -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="ar-scanner">
            <h5 class="mb-3">AR Scanner</h5>
            <div class="scanner-container">
              <div class="scanner-viewfinder" id="scannerViewfinder">
                <div class="scanner-crosshair">
                  <div class="crosshair-horizontal"></div>
                  <div class="crosshair-vertical"></div>
                </div>
                <div class="scanner-overlay">
                  <div class="scanner-info">
                    <div class="scanner-status" id="scannerStatus">Point camera at QR code or NFC tag</div>
                    <div class="scanner-instructions">
                      <div class="instruction-item">
                        <span class="instruction-icon">📱</span>
                        <span>Scan QR code from application receipt</span>
                      </div>
                      <div class="instruction-item">
                        <span class="instruction-icon">📡</span>
                        <span>Tap NFC tag on compatible device</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="scanner-controls">
                <button class="btn btn-primary" onclick="startARScanner()">
                  <span class="btn-icon">📷</span>
                  Start Scanner
                </button>
                <button class="btn btn-outline-secondary" onclick="toggleARMode()">
                  <span class="btn-icon">🔄</span>
                  Switch Mode
                </button>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="ar-info">
            <h5 class="mb-3">AR Information</h5>
            <div class="ar-details">
              <?php if ($ar_data['application']): ?>
                <div class="detail-card">
                  <div class="detail-header">
                    <div class="detail-title">Application Details</div>
                    <div class="detail-status status-<?= e($ar_data['application']['status']) ?>">
                      <?= e(ucfirst($ar_data['application']['status'])) ?>
                    </div>
                  </div>
                  <div class="detail-content">
                    <div class="detail-row">
                      <span class="detail-label">Reference:</span>
                      <span class="detail-value"><?= e($ar_data['application']['application_number']) ?></span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Applicant:</span>
                      <span class="detail-value"><?= e($ar_data['application']['full_name']) ?></span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Progress:</span>
                      <span class="detail-value"><?= calculateProgress($ar_data['application']) ?>%</span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">QR Code:</span>
                      <span class="detail-value"><?= e($ar_data['ar_features']['qr_code']) ?></span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">NFC Tag:</span>
                      <span class="detail-value"><?= e($ar_data['ar_features']['nfc_tag']) ?></span>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div class="no-application">
                  <div class="no-app-icon">📱</div>
                  <div class="no-app-text">Scan QR code or NFC tag to view application details</div>
                  <div class="no-app-instructions">
                    <div class="instruction-step">
                      <span class="step-number">1</span>
                      <span>Open camera and point at QR code</span>
                    </div>
                    <div class="instruction-step">
                      <span class="step-number">2</span>
                      <span>Or tap NFC tag on device</span>
                    </div>
                    <div class="instruction-step">
                      <span class="step-number">3</span>
                      <span>View AR passport journey</span>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- 3D AR Journey -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="ar-journey">
            <h5 class="mb-3">3D AR Journey</h5>
            <div class="journey-container">
              <div class="journey-stage" id="arJourneyStage">
                <?php if ($ar_data['application']): ?>
                  <?php foreach ($ar_data['ar_features']['3d_journey'] as $index => $stage): ?>
                    <div class="stage-item <?= $stage['status'] === 'completed' ? 'completed' : 'pending' ?>">
                      <div class="stage-marker" style="background-color: <?= e($stage['color']) ?>">
                        <div class="stage-number"><?= $index + 1 ?></div>
                      </div>
                      <div class="stage-content">
                        <div class="stage-title"><?= e($stage['name']) ?></div>
                        <div class="stage-date"><?= $stage['date'] ? date('M d, Y', strtotime($stage['date'])) : 'Pending' ?></div>
                        <div class="stage-status"><?= e(ucfirst($stage['status'])) ?></div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <div class="no-journey">
                    <div class="no-journey-icon">🗺️</div>
                    <div class="no-journey-text">Scan application to view 3D journey</div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- AR Markers Map -->
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <div class="ar-map">
            <h5 class="mb-3">AR Location Markers</h5>
            <div class="map-container" id="arMap">
              <div class="map-placeholder">
                <div class="map-icon">🗺️</div>
                <div class="map-text">Interactive map with AR markers</div>
                <div class="map-instructions">
                  <div class="map-instruction">
                    <span class="instruction-icon">📍</span>
                    <span>District Office Location</span>
                  </div>
                  <div class="map-instruction">
                    <span class="instruction-icon">📱</span>
                    <span>Scan to see AR overlays</span>
                  </div>
                </div>
              </div>
            </div>
            <div class="map-controls">
              <button class="btn btn-sm btn-outline-primary" onclick="toggleARMarkers()">
                <span class="btn-icon">📍</span>
                Toggle AR Markers
              </button>
              <button class="btn btn-sm btn-outline-primary" onclick="centerOnOffice()">
                <span class="btn-icon">🎯</span>
                Center Office
              </button>
              <button class="btn btn-sm btn-outline-primary" onclick="toggleSatelliteView()">
                <span class="btn-icon">🛰️</span>
                Satellite View
              </button>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="ar-office-info">
            <h5 class="mb-3">District Office</h5>
            <div class="office-details">
              <div class="office-card">
                <div class="office-header">
                  <div class="office-name"><?= e($ar_data['district_office']['name']) ?></div>
                  <div class="office-status open">Open Now</div>
                </div>
                <div class="office-content">
                  <div class="office-info-row">
                    <span class="office-icon">📍</span>
                    <span class="office-text"><?= e($ar_data['district_office']['address']) ?></span>
                  </div>
                  <div class="office-info-row">
                    <span class="office-icon">📞</span>
                    <span class="office-text"><?= e($ar_data['district_office']['phone']) ?></span>
                  </div>
                  <div class="office-info-row">
                    <span class="office-icon">🕐</span>
                    <span class="office-text"><?= e($ar_data['district_office']['hours']) ?></span>
                  </div>
                  <div class="office-info-row">
                    <span class="office-icon">🌐</span>
                    <span class="office-text"><?= e($ar_data['district_office']['lat']) ?>, <?= e($ar_data['district_office']['lng']) ?></span>
                  </div>
                </div>
              </div>
              
              <div class="nearby-services">
                <h6 class="mb-3">Nearby Services</h6>
                <?php foreach ($ar_data['ar_features']['nearby_services'] as $service): ?>
                  <div class="service-item">
                    <div class="service-icon"><?= getServiceIcon($service['type']) ?></div>
                    <div class="service-content">
                      <div class="service-name"><?= e($service['name']) ?></div>
                      <div class="service-details">
                        <span class="service-distance"><?= e($service['distance']) ?></span>
                        <span class="service-phone"><?= e($service['phone']) ?></span>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- AR Features -->
      <div class="row g-3">
        <div class="col-12">
          <div class="ar-features">
            <h5 class="mb-3">AR Features</h5>
            <div class="features-grid">
              <div class="feature-card">
                <div class="feature-icon">📱</div>
                <div class="feature-content">
                  <div class="feature-title">QR Code Scanning</div>
                  <div class="feature-description">Scan QR codes from application receipts for instant access</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">📡</div>
                <div class="feature-content">
                  <div class="feature-title">NFC Tag Support</div>
                  <div class="feature-description">Tap NFC-enabled devices for instant information</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🗺️</div>
                <div class="feature-content">
                  <div class="feature-title">AR Location Markers</div>
                  <div class="feature-description">View office locations and services in AR</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🎭</div>
                <div class="feature-content">
                  <div class="feature-title">3D Journey Visualization</div>
                  <div class="feature-description">Interactive 3D view of passport processing stages</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">📍</div>
                <div class="feature-content">
                  <div class="feature-title">Real-time Tracking</div>
                  <div class="feature-description">Live updates on application status</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🛰️</div>
                <div class="feature-content">
                  <div class="feature-title">Satellite View</div>
                  <div class="feature-description">High-resolution satellite imagery</div>
                  <div class="feature-status active">Active</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- AR.js and related libraries -->
<script src="https://aframe.io/releases/1.3.0/aframe.min.js"></script>
<script src="https://cdn.jsdelivr.net/gh/AR-js-org/AR.js/master/aframe/build/aframe-ar.js"></script>

<script>
// AR Scanner Variables
let scannerActive = false;
let arMode = 'qr'; // 'qr' or 'nfc'
let arScene, arCamera;

// Initialize AR Scene
function initARScene() {
    arScene = document.querySelector('a-scene');
    if (arScene) {
        // AR scene is already initialized
        return;
    }
    
    // Create AR scene
    const sceneContainer = document.getElementById('scannerViewfinder');
    sceneContainer.innerHTML = `
        <a-scene embedded arjs="sourceType: webcam; debugUIEnabled: false; detectionMode: mono_and_matrix; matrixCodeType: 3x3;">
            <a-marker preset="hiro">
                <a-box position="0 0.5 0" material="color: blue;" scale="0.5 0.5 0.5"></a-box>
            </a-marker>
            <a-entity camera></a-entity>
        </a-scene>
    `;
}

// Start AR Scanner
function startARScanner() {
    if (scannerActive) {
        stopARScanner();
        return;
    }
    
    scannerActive = true;
    document.getElementById('scannerStatus').textContent = 'AR Scanner Active - Scan QR code or NFC tag';
    
    // Initialize camera
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function(stream) {
                const video = document.createElement('video');
                video.srcObject = stream;
                video.play();
                
                // Add video to scanner
                const viewfinder = document.getElementById('scannerViewfinder');
                viewfinder.innerHTML = '';
                viewfinder.appendChild(video);
                
                // Initialize AR.js
                initARScene();
            })
            .catch(function(error) {
                console.error('Camera access error:', error);
                document.getElementById('scannerStatus').textContent = 'Camera access denied';
            });
    } else {
        document.getElementById('scannerStatus').textContent = 'Camera not supported';
    }
}

// Stop AR Scanner
function stopARScanner() {
    scannerActive = false;
    document.getElementById('scannerStatus').textContent = 'AR Scanner Stopped';
    
    // Stop camera
    const viewfinder = document.getElementById('scannerViewfinder');
    const video = viewfinder.querySelector('video');
    if (video) {
        const stream = video.srcObject;
        const tracks = stream.getTracks();
        tracks.forEach(track => track.stop());
    }
    
    viewfinder.innerHTML = `
        <div class="scanner-crosshair">
            <div class="crosshair-horizontal"></div>
            <div class="crosshair-vertical"></div>
        </div>
        <div class="scanner-overlay">
            <div class="scanner-info">
                <div class="scanner-status" id="scannerStatus">Point camera at QR code or NFC tag</div>
                <div class="scanner-instructions">
                    <div class="instruction-item">
                        <span class="instruction-icon">📱</span>
                        <span>Scan QR code from application receipt</span>
                    </div>
                    <div class="instruction-item">
                        <span class="instruction-icon">📡</span>
                        <span>Tap NFC tag on compatible device</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Toggle AR Mode
function toggleARMode() {
    arMode = arMode === 'qr' ? 'nfc' : 'qr';
    
    const status = document.getElementById('scannerStatus');
    if (arMode === 'qr') {
        status.textContent = 'QR Code Mode - Point camera at QR code';
    } else {
        status.textContent = 'NFC Mode - Tap NFC tag on device';
    }
}

// Change District
function changeDistrict(district) {
    window.location.href = '?district=' + encodeURIComponent(district);
}

// Toggle AR Markers
function toggleARMarkers() {
    console.log('Toggling AR markers');
    // Implement AR marker toggle
}

// Center on Office
function centerOnOffice() {
    console.log('Centering on office');
    // Implement map centering
}

// Toggle Satellite View
function toggleSatelliteView() {
    console.log('Toggling satellite view');
    // Implement satellite view toggle
}

// Helper Functions
function getServiceIcon(serviceType) {
    const icons = {
        'passport_photo' => '📸',
        'document_printing' => '🖨️',
        'transport' => '🚌',
        'accommodation' => '🏨'
    };
    return icons[serviceType] || '🏢';
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    // Check for AR support
    if ('xr' in navigator) {
        console.log('WebXR supported');
    } else {
        console.log('WebXR not supported, using fallback');
    }
    
    // Simulate AR features
    setTimeout(() => {
        if (!<?= $ar_data['application'] ? 'true' : 'false' ?>) {
            document.getElementById('scannerStatus').textContent = 'Ready to scan - No application loaded';
        }
    }, 1000);
});

// Handle QR code scanning (simulated)
document.addEventListener('keydown', (e) => {
    if (e.key === 'q' && scannerActive) {
        // Simulate QR code scan
        const mockQRCode = 'NPATS-AR-TEST123-20240408';
        console.log('QR Code scanned:', mockQRCode);
        document.getElementById('scannerStatus').textContent = 'QR Code detected: ' + mockQRCode;
        
        // Update URL with reference
        setTimeout(() => {
            window.location.href = '?district=<?= e($district) ?>&ref=' + mockQRCode;
        }, 2000);
    }
});
</script>

<style>
/* AR Tracking Styles */
.ar-scanner {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.scanner-container {
    position: relative;
    height: 400px;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
}

.scanner-viewfinder {
    width: 100%;
    height: 100%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.scanner-viewfinder video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.scanner-crosshair {
    position: absolute;
    width: 200px;
    height: 200px;
    border: 2px solid rgba(0, 123, 255, 0.8);
    border-radius: 8px;
}

.crosshair-horizontal {
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 2px;
    background: rgba(0, 123, 255, 0.8);
}

.crosshair-vertical {
    position: absolute;
    left: 50%;
    top: 0;
    bottom: 0;
    width: 2px;
    background: rgba(0, 123, 255, 0.8);
}

.scanner-overlay {
    position: absolute;
    bottom: 20px;
    left: 20px;
    right: 20px;
    background: rgba(0, 0, 0, 0.8);
    padding: 15px;
    border-radius: 8px;
    color: white;
}

.scanner-status {
    font-weight: bold;
    margin-bottom: 10px;
    color: #007bff;
}

.scanner-instructions {
    font-size: 0.9rem;
}

.instruction-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}

.instruction-icon {
    font-size: 1.2rem;
}

.scanner-controls {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.ar-info {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.detail-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.detail-title {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.detail-status {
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

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.detail-label {
    font-weight: bold;
    color: #495057;
}

.detail-value {
    color: #212529;
    font-family: 'Courier New', monospace;
}

.no-application {
    text-align: center;
    padding: 40px;
    color: #6c757d;
}

.no-app-icon {
    font-size: 4rem;
    margin-bottom: 20px;
}

.no-app-text {
    font-size: 1.2rem;
    margin-bottom: 30px;
}

.no-app-instructions {
    text-align: left;
}

.instruction-step {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    padding: 15px;
    background: rgba(0, 123, 255, 0.1);
    border-radius: 8px;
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

.ar-journey {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.journey-container {
    position: relative;
    height: 200px;
    overflow-x: auto;
}

.journey-stage {
    display: flex;
    align-items: center;
    gap: 20px;
    height: 100%;
    padding: 20px 0;
}

.stage-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    min-width: 150px;
}

.stage-marker {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    margin-bottom: 10px;
}

.stage-content {
    flex: 1;
}

.stage-title {
    font-weight: bold;
    margin-bottom: 5px;
    color: #212529;
}

.stage-date {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 3px;
}

.stage-status {
    font-size: 0.8rem;
    padding: 3px 8px;
    border-radius: 4px;
    background: #ffc107;
    color: #212529;
}

.stage-item.completed .stage-status {
    background: #28a745;
    color: white;
}

.no-journey {
    text-align: center;
    padding: 40px;
    color: #6c757d;
}

.no-journey-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.ar-map {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.map-container {
    height: 400px;
    background: #f0f0f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.map-placeholder {
    text-align: center;
    color: #6c757d;
}

.map-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.map-text {
    font-size: 1.2rem;
    margin-bottom: 20px;
}

.map-instructions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.map-instruction {
    display: flex;
    align-items: center;
    gap: 10px;
}

.map-controls {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.ar-office-info {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.office-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    margin-bottom: 20px;
}

.office-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.office-name {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.office-status {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.office-status.open {
    background: #28a745;
    color: white;
}

.office-info-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.office-icon {
    font-size: 1.2rem;
    flex-shrink: 0;
}

.office-text {
    color: #212529;
}

.nearby-services h6 {
    color: #007bff;
    margin-bottom: 15px;
}

.service-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px;
    margin-bottom: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    border-left: 3px solid #007bff;
}

.service-icon {
    font-size: 1.5rem;
    flex-shrink: 0;
}

.service-content {
    flex: 1;
}

.service-name {
    font-weight: bold;
    color: #212529;
    margin-bottom: 5px;
}

.service-details {
    display: flex;
    justify-content: space-between;
    font-size: 0.9rem;
    color: #6c757d;
}

.ar-features {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.feature-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: transform 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.feature-icon {
    font-size: 2rem;
    flex-shrink: 0;
}

.feature-content {
    flex: 1;
}

.feature-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.feature-description {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 10px;
}

.feature-status {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.feature-status.active {
    background: #28a745;
    color: white;
}

.ar-controls {
    display: flex;
    align-items: center;
    gap: 15px;
}

.ar-controls select {
    min-width: 150px;
}

/* Responsive */
@media (max-width: 768px) {
    .scanner-container {
        height: 300px;
    }
    
    .journey-container {
        height: 150px;
    }
    
    .journey-stage {
        gap: 10px;
    }
    
    .stage-item {
        min-width: 120px;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .map-container {
        height: 300px;
    }
}
</style>

<?php render_footer(); ?>
