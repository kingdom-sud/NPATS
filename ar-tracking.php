<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

render_header('AR Tracking (QR/NFC)');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">AR Tracking (QR/NFC)</h3>
          <div class="text-muted small">Augmented reality passport tracking with QR code and NFC support</div>
        </div>
      </div>

      <div class="ar-tracking-container">
        <div class="ar-view">
          <div class="ar-passport-model">
            <div class="passport-3d">
              <div class="passport-face"></div>
              <div class="passport-data">
                <div class="data-field">
                  <span class="label">Application:</span>
                  <span class="value">NPATS-2024-001234</span>
                </div>
                <div class="data-field">
                  <span class="label">Status:</span>
                  <span class="value status-active">Ready for Collection</span>
                </div>
                <div class="data-field">
                  <span class="label">Collection Date:</span>
                  <span class="value">2024-04-15</span>
                </div>
              </div>
            </div>
            
            <div class="ar-controls">
              <div class="control-group">
                <h5>AR Controls</h5>
                <div class="d-grid gap-2">
                  <button class="btn btn-primary" onclick="toggleAR()">
                    <span class="ar-icon">🥽</span>
                    Start AR View
                  </button>
                  <button class="btn btn-outline-info" onclick="scanQR()">
                    <span class="ar-icon">📱</span>
                    Scan QR Code
                  </button>
                  <button class="btn btn-outline-success" onclick="simulateNFC()">
                    <span class="ar-icon">📡</span>
                    Simulate NFC
                  </button>
                </div>
              </div>
              
              <div class="control-group">
                <h5>Tracking Information</h5>
                <div class="tracking-info">
                  <div class="info-row">
                    <span class="info-label">Last Location:</span>
                    <span class="info-value">Passport Office - Accra</span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Tracking Method:</span>
                    <span class="info-value">QR Code Scanned</span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Device:</span>
                    <span class="info-value">Mobile Phone</span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Timestamp:</span>
                    <span class="info-value"><?= date('Y-m-d H:i:s') ?></span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="ar-overlay" id="arOverlay" hidden>
          <div class="ar-qr-scanner">
            <div class="scanner-frame">
              <div class="scanner-crosshair"></div>
              <div class="scanner-text">Point camera at QR code</div>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4">
        <h5 class="mb-3">AR Features</h5>
        <div class="row g-2">
          <div class="col-md-6">
            <div class="feature-card">
              <div class="feature-icon">🥽</div>
              <div class="feature-content">
                <h6>3D Passport Visualization</h6>
                <p>View your passport in augmented reality with detailed 3D model</p>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="feature-card">
              <div class="feature-icon">📱</div>
              <div class="feature-content">
                <h6>QR Code Scanning</h6>
                <p>Scan QR codes for instant status updates</p>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="feature-card">
              <div class="feature-icon">📡</div>
              <div class="feature-content">
                <h6>NFC Support</h6>
                <p>Tap NFC-enabled devices for contactless tracking</p>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="feature-card">
              <div class="feature-icon">🗺️</div>
              <div class="feature-content">
                <h6>Location Services</h6>
                <p>Find nearby collection points and offices</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4 text-center">
        <a href="<?= e(APP_BASE) ?>/tracking.php" class="btn btn-outline-primary">
          ← Back to Standard Tracking
        </a>
      </div>
    </div>
  </div>
</div>

<script>
function toggleAR() {
    const overlay = document.getElementById('arOverlay');
    const model = document.querySelector('.ar-passport-model');
    
    if (overlay.style.display === 'none' || overlay.style.display === '') {
        overlay.style.display = 'block';
        model.classList.add('ar-active');
        
        // Simulate AR activation
        setTimeout(() => {
            showNotification('AR mode activated', 'success');
        }, 500);
    } else {
        overlay.style.display = 'none';
        model.classList.remove('ar-active');
    }
}

function scanQR() {
    const scanner = document.querySelector('.ar-qr-scanner');
    scanner.classList.add('scanning');
    
    // Simulate QR scanning
    setTimeout(() => {
        scanner.classList.remove('scanning');
        scanner.classList.add('scanned');
        updateTrackingInfo('QR Code Scanned', 'Mobile Phone', 'QR Code Scanned');
        showNotification('QR code scanned successfully', 'success');
    }, 2000);
}

function simulateNFC() {
    showNotification('NFC simulation started', 'info');
    updateTrackingInfo('NFC Tap', 'NFC Device', 'NFC Contact Made');
    
    setTimeout(() => {
        showNotification('NFC simulation completed', 'success');
    }, 3000);
}

function updateTrackingInfo(method, device, trackingMethod) {
    const info = document.querySelector('.tracking-info');
    if (info) {
        const rows = info.querySelectorAll('.info-row');
        if (rows[1]) rows[1].querySelector('.info-value').textContent = method;
        if (rows[2]) rows[2].querySelector('.info-value').textContent = device;
        if (rows[3]) rows[3].querySelector('.info-value').textContent = trackingMethod;
        if (rows[4]) rows[4].querySelector('.info-value').textContent = new Date().toLocaleString();
    }
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `ar-notification ar-notification-${type}`;
    notification.innerHTML = `
        <span class="ar-icon">${type === 'success' ? '✅' : 'ℹ️'}</span>
        <span class="ar-message">${message}</span>
        <button class="ar-notification-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 3 seconds
    setTimeout(() => notification.remove(), 3000);
}
</script>

<style>
/* AR Tracking Styles */
.ar-tracking-container {
    position: relative;
    height: 500px;
    background: linear-gradient(135deg, #1a1a2e 0%, #2d2d44 100%);
    border-radius: 12px;
    overflow: hidden;
}

.ar-view {
    position: relative;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ar-passport-model {
    width: 200px;
    height: 250px;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.6s ease;
}

.ar-passport-model.ar-active {
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotateX(0deg); }
    25% { transform: translateY(-10px) rotateX(5deg); }
    75% { transform: translateY(-5px) rotateX(-5deg); }
}

.passport-3d {
    width: 100%;
    height: 100%;
    position: relative;
    transform-style: preserve-3d;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    padding: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.passport-face {
    width: 80px;
    height: 100px;
    background: linear-gradient(135deg, #28a745, #20c997);
    border-radius: 50%;
    margin: 0 auto 15px;
    position: relative;
}

.passport-face::before {
    content: '👤';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 2rem;
}

.passport-data {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.data-field {
    display: flex;
    justify-content: space-between;
    padding: 8px 12px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 6px;
    border-left: 3px solid #007bff;
}

.data-field .label {
    font-weight: bold;
    color: #495057;
}

.data-field .value {
    color: #212529;
    font-family: 'Courier New', monospace;
}

.status-active {
    color: #28a745;
    font-weight: bold;
}

.ar-controls {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.control-group h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.tracking-info {
    background: rgba(0, 123, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.info-label {
    font-weight: bold;
    color: #495057;
}

.info-value {
    color: #212529;
    font-family: 'Courier New', monospace;
}

.ar-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.ar-qr-scanner {
    width: 200px;
    height: 200px;
    border: 3px solid #007bff;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.scanner-crosshair {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 50px;
    height: 50px;
    border: 2px solid #007bff;
    transform: translate(-50%, -50%);
}

.scanner-text {
    color: #007bff;
    font-weight: bold;
    text-align: center;
}

.scanner-crosshair::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border: 1px solid #007bff;
    animation: scan 2s linear infinite;
}

@keyframes scan {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

.scanning .scanner-crosshair::before {
    animation: scan 0.5s linear infinite;
}

.scanned .scanner-crosshair {
    border-color: #28a745;
}

.scanned .scanner-crosshair::before {
    border-color: #28a745;
    animation: none;
}

.feature-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.1);
}

.feature-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.feature-content h6 {
    color: #007bff;
    margin-bottom: 10px;
}

.ar-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    z-index: 1001;
    max-width: 300px;
}

.ar-notification-close {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    cursor: pointer;
    font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
    .ar-passport-model {
        width: 150px;
        height: 200px;
    }
    
    .ar-qr-scanner {
        width: 150px;
        height: 150px;
    }
}
</style>

<?php render_footer(); ?>
