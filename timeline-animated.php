<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

render_header('Animated Timeline');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Animated Timeline</h3>
          <div class="text-muted small">Interactive passport application journey visualization</div>
        </div>
      </div>

      <div class="timeline-container">
        <div class="timeline-controls">
          <h5 class="mb-3">Timeline Controls</h5>
          <div class="control-buttons">
            <button class="btn btn-primary" onclick="playAnimation()">
              <span class="timeline-icon">▶️</span>
              Play Animation
            </button>
            <button class="btn btn-outline-primary" onclick="pauseAnimation()">
              <span class="timeline-icon">⏸️</span>
              Pause
            </button>
            <button class="btn btn-outline-info" onclick="resetAnimation()">
              <span class="timeline-icon">🔄</span>
              Reset
            </button>
          </div>
        </div>

        <div class="timeline" id="animatedTimeline">
          <!-- Timeline Item 1 -->
          <div class="timeline-item completed" data-stage="1">
            <div class="timeline-marker">
              <div class="timeline-icon">✅</div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-01</div>
              <div class="timeline-title">Application Submitted</div>
              <div class="timeline-description">Your passport application has been received and is being processed.</div>
            </div>
          </div>

          <!-- Timeline Item 2 -->
          <div class="timeline-item completed" data-stage="2">
            <div class="timeline-marker">
              <div class="timeline-icon">✅</div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-02</div>
              <div class="timeline-title">Document Verification</div>
              <div class="timeline-description">All submitted documents have been verified and approved.</div>
            </div>
          </div>

          <!-- Timeline Item 3 -->
          <div class="timeline-item in-progress" data-stage="3">
            <div class="timeline-marker">
              <div class="timeline-icon pulse">🔍</div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-03</div>
              <div class="timeline-title">Biometric Capture</div>
              <div class="timeline-description">Your biometric data is being captured and processed.</div>
            </div>
          </div>

          <!-- Timeline Item 4 -->
          <div class="timeline-item" data-stage="4">
            <div class="timeline-marker">
              <div class="timeline-icon"></div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-04</div>
              <div class="timeline-title">Background Check</div>
              <div class="timeline-description">Security verification and background checks are in progress.</div>
            </div>
          </div>

          <!-- Timeline Item 5 -->
          <div class="timeline-item" data-stage="5">
            <div class="timeline-marker">
              <div class="timeline-icon"></div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-05</div>
              <div class="timeline-title">Passport Printing</div>
              <div class="timeline-description">Your passport is being printed with your personal information.</div>
            </div>
          </div>

          <!-- Timeline Item 6 -->
          <div class="timeline-item" data-stage="6">
            <div class="timeline-marker">
              <div class="timeline-icon"></div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-06</div>
              <div class="timeline-title">Ready for Collection</div>
              <div class="timeline-description">Your passport is ready for collection at the designated office.</div>
            </div>
          </div>

          <!-- Timeline Item 7 -->
          <div class="timeline-item" data-stage="7">
            <div class="timeline-marker">
              <div class="timeline-icon"></div>
            </div>
            <div class="timeline-content">
              <div class="timeline-date">2024-04-07</div>
              <div class="timeline-title">Passport Released</div>
              <div class="timeline-description">Your passport has been released and is now active.</div>
            </div>
          </div>
        </div>

        <div class="timeline-progress">
          <div class="progress-bar">
            <div class="progress-fill" style="width: 85%"></div>
          </div>
          <div class="progress-info">
            <span class="progress-label">Overall Progress:</span>
            <span class="progress-value">85% Complete</span>
          </div>
        </div>

        <div class="timeline-features">
          <h5 class="mb-3">Interactive Features</h5>
          <div class="row g-2">
            <div class="col-md-4">
              <div class="feature-card">
                <div class="feature-icon">🎯</div>
                <div class="feature-title">Click to Navigate</div>
                <div class="feature-description">Click on any timeline item to see detailed information</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="feature-card">
                <div class="feature-icon">📊</div>
                <div class="feature-title">Live Updates</div>
                <div class="feature-description">Real-time status updates as your application progresses</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="feature-card">
                <div class="feature-icon">🎨</div>
                <div class="feature-title">Smooth Animations</div>
                <div class="feature-description">Beautiful transitions and micro-interactions</div>
              </div>
            </div>
          </div>
        </div>

        <div class="timeline-summary">
          <h5 class="mb-3">Application Summary</h5>
          <div class="summary-stats">
            <div class="stat-item">
              <div class="stat-label">Application Number:</div>
              <div class="stat-value">NPATS-2024-001234</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">Processing Type:</div>
              <div class="stat-value">Normal</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">Submitted Date:</div>
              <div class="stat-value">April 1, 2024</div>
            </div>
            <div class="stat-item">
              <div class="stat-label">Est. Completion:</div>
              <div class="stat-value">April 15, 2024</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let animationPaused = false;
let currentProgress = 0;

function playAnimation() {
    animationPaused = false;
    animateTimeline();
}

function pauseAnimation() {
    animationPaused = true;
}

function resetAnimation() {
    currentProgress = 0;
    updateTimelineProgress();
    resetTimelineItems();
}

function animateTimeline() {
    if (animationPaused) return;
    
    const items = document.querySelectorAll('.timeline-item');
    items.forEach((item, index) => {
        setTimeout(() => {
            item.classList.add('animate-in');
            currentProgress = ((index + 1) / items.length) * 100;
            updateTimelineProgress();
            
            setTimeout(() => {
                item.classList.remove('animate-in');
                item.classList.add(index < 6 ? 'completed' : 'in-progress');
            }, 1000);
        }, index * 200);
    });
}

function updateTimelineProgress() {
    const progressBar = document.querySelector('.progress-fill');
    const progressValue = document.querySelector('.progress-value');
    
    if (progressBar) {
        progressBar.style.width = `${currentProgress}%`;
    }
    
    if (progressValue) {
        progressValue.textContent = `${Math.round(currentProgress)}% Complete`;
    }
}

function resetTimelineItems() {
    const items = document.querySelectorAll('.timeline-item');
    items.forEach(item => {
        item.classList.remove('animate-in', 'completed', 'in-progress');
    });
}

// Add click handlers for timeline items
document.addEventListener('DOMContentLoaded', () => {
    const timelineItems = document.querySelectorAll('.timeline-item');
    
    timelineItems.forEach(item => {
        item.addEventListener('click', function() {
            const stage = this.dataset.stage;
            const content = this.querySelector('.timeline-content');
            const date = this.querySelector('.timeline-date');
            const title = this.querySelector('.timeline-title');
            
            // Show detailed information popup
            showTimelineDetails(stage, content.innerHTML, date.textContent, title.textContent);
        });
    });
});

function showTimelineDetails(stage, content, date, title) {
    // Create modal for detailed view
    const modal = document.createElement('div');
    modal.className = 'timeline-modal';
    modal.innerHTML = `
        <div class="timeline-modal-content">
            <h5>${title}</h5>
            <p class="timeline-modal-date"><strong>Date:</strong> ${date}</p>
            <p class="timeline-modal-description">${content}</p>
            <div class="timeline-modal-stage">
                <strong>Stage ${stage} of 7</strong>
            </div>
            <button class="btn btn-primary" onclick="this.parentElement.parentElement.remove()">Close</button>
        </div>
    `;
    
    document.body.appendChild(modal);
}
</script>

<style>
/* Animated Timeline Styles */
.timeline-container {
    position: relative;
    padding: 40px 0;
}

.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline-item {
    position: relative;
    padding: 30px 0 30px 50px;
    margin-bottom: 20px;
    border-left: 3px solid #007bff;
    opacity: 0;
    transition: all 0.3s ease;
}

.timeline-item.animate-in {
    animation: slideInFromLeft 0.6s ease forwards;
    opacity: 1;
}

.timeline-item.completed {
    border-left-color: #28a745;
}

.timeline-item.completed .timeline-marker {
    background: #28a745;
    border: 2px solid #28a745;
}

.timeline-item.in-progress {
    border-left-color: #ffc107;
}

.timeline-item.in-progress .timeline-marker {
    background: #ffc107;
    border: 2px solid #ffc107;
    animation: pulse 2s infinite;
}

.timeline-marker {
    position: absolute;
    left: -21px;
    top: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #6c757d;
    border: 3px solid #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: white;
    z-index: 2;
}

.timeline-content {
    background: rgba(0, 123, 255, 0.9);
    padding: 20px;
    border-radius: 12px;
    margin-left: 50px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.timeline-date {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 8px;
    font-size: 0.9rem;
}

.timeline-title {
    font-size: 1.2rem;
    font-weight: bold;
    color: #212529;
    margin-bottom: 8px;
}

.timeline-description {
    color: #6c757d;
    line-height: 1.4;
}

.timeline-progress {
    margin-top: 40px;
    text-align: center;
}

.progress-bar {
    width: 100%;
    height: 10px;
    background: rgba(0, 123, 255, 0.1);
    border-radius: 5px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.6s ease;
}

.progress-info {
    margin-top: 10px;
    font-size: 1.1rem;
    color: #6c757d;
}

.timeline-controls {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    text-align: center;
}

.control-buttons {
    display: flex;
    gap: 10px;
    justify-content: center;
}

.timeline-features {
    background: rgba(0, 123, 255, 0.05);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.feature-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.feature-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.feature-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.feature-description {
    color: #6c757d;
    font-size: 0.9rem;
}

.timeline-summary {
    background: rgba(0, 123, 255, 0.05);
    padding: 20px;
    border-radius: 8px;
    margin-top: 30px;
}

.summary-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.stat-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border-left: 3px solid #007bff;
}

.stat-label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.stat-value {
    font-family: 'Courier New', monospace;
    color: #212529;
    font-size: 0.9rem;
}

.timeline-modal {
    position: fixed;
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

.timeline-modal-content {
    background: white;
    padding: 40px;
    border-radius: 12px;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.timeline-modal-content h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.timeline-modal-date {
    color: #6c757d;
    margin-bottom: 10px;
}

.timeline-modal-description {
    color: #212529;
    line-height: 1.4;
    margin-bottom: 15px;
}

.timeline-modal-stage {
    background: #007bff;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    margin-top: 15px;
}

@keyframes slideInFromLeft {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Responsive */
@media (max-width: 768px) {
    .timeline {
        padding: 20px 0;
    }
    
    .timeline-item {
        padding: 20px 0 20px 30px;
    }
    
    .timeline-content {
        margin-left: 30px;
    }
    
    .summary-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
