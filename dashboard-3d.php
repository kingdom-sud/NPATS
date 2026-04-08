<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

render_header('3D Dashboard Preview');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">3D Dashboard Preview</h3>
          <div class="text-muted small">Interactive visualization of passport processing workflow</div>
        </div>
      </div>

      <div class="dashboard-3d">
        <div class="stage-visualization">
          <div class="stage active" data-stage="1">
            <div class="stage-icon">📝</div>
            <div class="stage-title">Application Submitted</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 100%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="2">
            <div class="stage-icon">📋</div>
            <div class="stage-title">Document Verification</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 85%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="3">
            <div class="stage-icon">🔍</div>
            <div class="stage-title">Biometric Capture</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 70%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="4">
            <div class="stage-icon">🔎</div>
            <div class="stage-title">Background Check</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 60%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="5">
            <div class="stage-icon">🖨️</div>
            <div class="stage-title">Passport Printing</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 40%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="6">
            <div class="stage-icon">📦</div>
            <div class="stage-title">Ready for Collection</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 20%"></div>
              </div>
            </div>
          </div>
          
          <div class="stage" data-stage="7">
            <div class="stage-icon">✅</div>
            <div class="stage-title">Passport Released</div>
            <div class="stage-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: 100%"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="controls-3d">
          <div class="control-group">
            <h5 class="mb-3">3D Controls</h5>
            <div class="d-grid gap-2">
              <button class="btn btn-outline-primary" onclick="rotateView('left')">
                ← Rotate Left
              </button>
              <button class="btn btn-outline-primary" onclick="rotateView('right')">
                Rotate Right →
              </button>
              <button class="btn btn-outline-primary" onclick="rotateView('top')">
                ↑ Top View
              </button>
              <button class="btn btn-outline-primary" onclick="toggleAnimation()">
                ⏸ Toggle Animation
              </button>
              <button class="btn btn-outline-primary" onclick="resetView()">
                🔄 Reset View
              </button>
            </div>
          </div>
          
          <div class="control-group">
            <h5 class="mb-3">Application Data</h5>
            <div class="row g-2">
              <div class="col-md-4">
                <div class="stat-card">
                  <div class="stat-value">NPATS-2024-001234</div>
                  <div class="stat-label">Application Number</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="stat-card">
                  <div class="stat-value">John Doe</div>
                  <div class="stat-label">Applicant Name</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="stat-card">
                  <div class="stat-value">Normal</div>
                  <div class="stat-label">Processing Type</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="stat-card">
                  <div class="stat-value">7-14 days</div>
                  <div class="stat-label">Predicted Time</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="stat-card">
                  <div class="stat-value">85%</div>
                  <div class="stat-label">Completion</div>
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
let currentRotation = 0;
let animationEnabled = true;

function rotateView(direction) {
    const container = document.querySelector('.stage-visualization');
    if (direction === 'left') {
        currentRotation -= 45;
    } else if (direction === 'right') {
        currentRotation += 45;
    } else if (direction === 'top') {
        currentRotation = 0;
    }
    
    container.style.transform = `rotateY(${currentRotation}deg) rotateX(0deg)`;
}

function toggleAnimation() {
    const stages = document.querySelectorAll('.stage');
    stages.forEach(stage => {
        if (animationEnabled) {
            stage.classList.add('animated');
        } else {
            stage.classList.remove('animated');
        }
    });
}

function resetView() {
    currentRotation = 0;
    const container = document.querySelector('.stage-visualization');
    container.style.transform = 'rotateY(0deg) rotateX(0deg)';
    
    // Reset stage progress
    const stages = document.querySelectorAll('.stage');
    stages.forEach((stage, index) => {
        const progressFill = stage.querySelector('.progress-fill');
        if (progressFill) {
            const widths = [100, 85, 70, 60, 40, 20, 100];
            progressFill.style.width = widths[index] + '%';
        }
    });
}

// Add 3D perspective effect
document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.stage-visualization');
    container.style.perspective = '1000px';
    container.style.transformStyle = 'preserve-3d';
});
</script>

<style>
/* 3D Dashboard Styles */
.dashboard-3d {
    display: grid;
    grid-template-columns: 1fr;
    gap: 30px;
    margin-top: 30px;
}

.stage-visualization {
    transform-style: preserve-3d;
    transition: transform 0.6s ease;
    position: relative;
    min-height: 400px;
}

.stage {
    position: absolute;
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, rgba(0, 123, 255, 0.9), rgba(0, 123, 255, 0.7));
    border: 2px solid rgba(0, 123, 255, 0.3);
    border-radius: 15px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    transform-style: preserve-3d;
    cursor: pointer;
    transition: all 0.3s ease;
}

.stage:nth-child(1) {
    transform: translateZ(0px) translateX(-180px) translateX(180px);
}

.stage:nth-child(2) {
    transform: translateZ(100px) translateX(-90px) translateX(90px);
}

.stage:nth-child(3) {
    transform: translateZ(200px) translateX(0deg) translateX(0deg);
}

.stage:nth-child(4) {
    transform: translateZ(300px) translateX(90px) translateX(-90deg);
}

.stage:nth-child(5) {
    transform: translateZ(400px) translateX(180px) translateX(180deg);
}

.stage:nth-child(6) {
    transform: translateZ(500px) translateX(270px) translateX(90deg);
}

.stage:nth-child(7) {
    transform: translateZ(600px) translateX(360px) translateX(180deg);
}

.stage-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.stage-title {
    font-weight: bold;
    color: white;
    text-align: center;
    font-size: 0.9rem;
}

.stage-progress {
    width: 80px;
    height: 8px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 4px;
    overflow: hidden;
    margin-top: 10px;
}

.progress-bar {
    height: 100%;
    background: rgba(0, 0, 0, 0.3);
    border-radius: 2px;
    transition: width 0.6s ease;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    border-radius: 2px;
    transition: width 0.6s ease;
}

.stage:hover {
    transform: scale(1.1);
    box-shadow: 0 10px 30px rgba(0, 123, 255, 0.4);
    z-index: 10;
}

.stage.active {
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-color: #007bff;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.stage.animated {
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
}

.controls-3d {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    margin-top: 20px;
}

.control-group {
    margin-bottom: 20px;
}

.control-group h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stat-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard-3d {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .stage {
        width: 80px;
        height: 80px;
    }
    
    .stage:nth-child(1) { transform: translateZ(0px) translateX(-90px) translateX(90px); }
    .stage:nth-child(2) { transform: translateZ(50px) translateX(0deg) translateX(0deg); }
    .stage:nth-child(3) { transform: translateZ(100px) translateX(90px) translateX(-90deg); }
    .stage:nth-child(4) { transform: translateZ(150px) translateX(180px) translateX(180deg); }
    .stage:nth-child(5) { transform: translateZ(200px) translateX(270px) translateX(90deg); }
    .stage:nth-child(6) { transform: translateZ(250px) translateX(360px) translateX(180deg); }
    .stage:nth-child(7) { transform: translateZ(300px) translateX(450px) translateX(-90deg); }
}
</style>

<?php render_footer(); ?>
