<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get district-specific dashboard data
$district = $_GET['district'] ?? 'Maseru';
$dashboard_data = getDistrictDashboardData($district);

function getDistrictDashboardData(string $district): array {
    $pdo = db();
    
    // District information
    $districts = [
        'Maseru' => ['code' => 'MS', 'population' => 1240000, 'office_capacity' => 500, 'coordinates' => [-29.31, 27.48]],
        'Berea' => ['code' => 'BR', 'population' => 256000, 'office_capacity' => 200, 'coordinates' => [-29.36, 27.85]],
        'Leribe' => ['code' => 'LR', 'population' => 337000, 'office_capacity' => 250, 'coordinates' => [-28.88, 28.05]],
        'Butha-Buthe' => ['code' => 'BB', 'population' => 118000, 'office_capacity' => 150, 'coordinates' => [-28.78, 28.78]],
        'Mafeteng' => ['code' => 'MF', 'population' => 193000, 'office_capacity' => 180, 'coordinates' => [-29.82, 27.24]],
        'Mohale\'s Hoek' => ['code' => 'MH', 'population' => 174000, 'office_capacity' => 160, 'coordinates' => [-30.15, 27.47]],
        'Quthing' => ['code' => 'QT', 'population' => 115000, 'office_capacity' => 140, 'coordinates' => [-30.40, 27.70]],
        'Qacha\'s Nek' => ['code' => 'QN', 'population' => 74000, 'office_capacity' => 120, 'coordinates' => [-30.07, 27.55]],
        'Mokhotlong' => ['code' => 'MK', 'population' => 64000, 'office_capacity' => 100, 'coordinates' => [-29.25, 29.07]],
        'Thaba-Tseka' => ['code' => 'TT', 'population' => 128000, 'office_capacity' => 130, 'coordinates' => [-29.53, 28.23]]
    ];
    
    $district_info = $districts[$district] ?? $districts['Maseru'];
    
    // Current statistics
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_applications,
            COUNT(CASE WHEN status = "pending" THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = "processing" THEN 1 END) as processing_count,
            COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_count,
            COUNT(CASE WHEN status = "rejected" THEN 1 END) as rejected_count,
            AVG(processing_days) as avg_processing_days
        FROM applications 
        WHERE district = ?
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ');
    $stmt->execute([$district]);
    $stats = $stmt->fetch();
    
    // Processing stages data
    $stmt = $pdo->prepare('
        SELECT 
            processing_stage,
            COUNT(*) as count,
            AVG(duration_hours) as avg_duration
        FROM application_stages 
        WHERE district = ?
        AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY processing_stage
        ORDER BY count DESC
    ');
    $stmt->execute([$district]);
    $stages = $stmt->fetchAll();
    
    // Real-time activity
    $stmt = $pdo->prepare('
        SELECT 
            activity_type,
            COUNT(*) as count,
            MAX(created_at) as last_activity
        FROM activity_log 
        WHERE district = ?
        AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        GROUP BY activity_type
    ');
    $stmt->execute([$district]);
    $activity = $stmt->fetchAll();
    
    // Performance metrics
    $stmt = $pdo->prepare('
        SELECT 
            AVG(processing_days) as avg_processing_time,
            MIN(processing_days) as min_processing_time,
            MAX(processing_days) as max_processing_time,
            COUNT(CASE WHEN processing_days <= 7 THEN 1 END) as on_time_count,
            COUNT(*) as total_count
        FROM applications 
        WHERE district = ?
        AND status = "completed"
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ');
    $stmt->execute([$district]);
    $performance = $stmt->fetch();
    
    return [
        'district_info' => $district_info,
        'current_stats' => $stats,
        'processing_stages' => $stages,
        'real_time_activity' => $activity,
        'performance_metrics' => $performance,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

render_header('3D District Dashboard - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">3D District Dashboard</h3>
          <div class="text-muted small">Interactive visualization for <?= e($district) ?> District</div>
        </div>
        <div class="district-selector">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- 3D Visualization Container -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="visualization-container">
            <div class="visualization-header">
              <h5>3D District Overview</h5>
              <div class="visualization-controls">
                <button class="btn btn-sm btn-outline-primary" onclick="rotate3D()">
                  <i class="fas fa-sync-alt"></i> Rotate
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="zoom3D()">
                  <i class="fas fa-search-plus"></i> Zoom
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="reset3D()">
                  <i class="fas fa-undo"></i> Reset
                </button>
              </div>
            </div>
            <div class="three-d-scene" id="threeDScene">
              <div class="district-3d">
                <div class="district-info-3d">
                  <h4><?= e($district) ?></h4>
                  <div class="district-stats-3d">
                    <div class="stat-3d">
                      <span class="stat-label-3d">Population</span>
                      <span class="stat-value-3d"><?= number_format($dashboard_data['district_info']['population']) ?></span>
                    </div>
                    <div class="stat-3d">
                      <span class="stat-label-3d">Office Capacity</span>
                      <span class="stat-value-3d"><?= $dashboard_data['district_info']['office_capacity'] ?></span>
                    </div>
                    <div class="stat-3d">
                      <span class="stat-label-3d">District Code</span>
                      <span class="stat-value-3d"><?= e($dashboard_data['district_info']['code']) ?></span>
                    </div>
                  </div>
                </div>
                
                <!-- 3D Application Flow -->
                <div class="application-flow-3d">
                  <div class="flow-stage" data-stage="pending">
                    <div class="stage-icon-3d">📝</div>
                    <div class="stage-label-3d">Pending</div>
                    <div class="stage-count-3d"><?= $dashboard_data['current_stats']['pending_count'] ?? 0 ?></div>
                  </div>
                  
                  <div class="flow-connector"></div>
                  
                  <div class="flow-stage" data-stage="processing">
                    <div class="stage-icon-3d">⚙️</div>
                    <div class="stage-label-3d">Processing</div>
                    <div class="stage-count-3d"><?= $dashboard_data['current_stats']['processing_count'] ?? 0 ?></div>
                  </div>
                  
                  <div class="flow-connector"></div>
                  
                  <div class="flow-stage" data-stage="completed">
                    <div class="stage-icon-3d">✅</div>
                    <div class="stage-label-3d">Completed</div>
                    <div class="stage-count-3d"><?= $dashboard_data['current_stats']['completed_count'] ?? 0 ?></div>
                  </div>
                  
                  <div class="flow-connector"></div>
                  
                  <div class="flow-stage" data-stage="rejected">
                    <div class="stage-icon-3d">❌</div>
                    <div class="stage-label-3d">Rejected</div>
                    <div class="stage-count-3d"><?= $dashboard_data['current_stats']['rejected_count'] ?? 0 ?></div>
                  </div>
                </div>
                
                <!-- 3D Performance Metrics -->
                <div class="performance-metrics-3d">
                  <div class="metric-3d">
                    <div class="metric-icon-3d">⏱️</div>
                    <div class="metric-data-3d">
                      <div class="metric-label-3d">Avg Processing</div>
                      <div class="metric-value-3d"><?= round($dashboard_data['performance_metrics']['avg_processing_time'] ?? 0, 1) ?> days</div>
                    </div>
                  </div>
                  
                  <div class="metric-3d">
                    <div class="metric-icon-3d">📊</div>
                    <div class="metric-data-3d">
                      <div class="metric-label-3d">On-Time Rate</div>
                      <div class="metric-value-3d"><?= round(($dashboard_data['performance_metrics']['on_time_count'] / max($dashboard_data['performance_metrics']['total_count'], 1)) * 100, 1) ?>%</div>
                    </div>
                  </div>
                  
                  <div class="metric-3d">
                    <div class="metric-icon-3d">📈</div>
                    <div class="metric-data-3d">
                      <div class="metric-label-3d">Total Applications</div>
                      <div class="metric-value-3d"><?= number_format($dashboard_data['current_stats']['total_applications'] ?? 0) ?></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Interactive Controls -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="control-panel">
            <h5>View Controls</h5>
            <div class="control-options">
              <div class="control-option">
                <input type="radio" name="viewMode" id="view3D" value="3d" checked onchange="changeViewMode('3d')">
                <label for="view3D">3D View</label>
              </div>
              <div class="control-option">
                <input type="radio" name="viewMode" id="viewFlow" value="flow" onchange="changeViewMode('flow')">
                <label for="viewFlow">Flow View</label>
              </div>
              <div class="control-option">
                <input type="radio" name="viewMode" id="viewStats" value="stats" onchange="changeViewMode('stats')">
                <label for="viewStats">Stats View</label>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="control-panel">
            <h5>Animation</h5>
            <div class="control-options">
              <div class="control-option">
                <input type="checkbox" id="autoRotate" onchange="toggleAutoRotate()">
                <label for="autoRotate">Auto Rotate</label>
              </div>
              <div class="control-option">
                <input type="checkbox" id="showLabels" checked onchange="toggleLabels()">
                <label for="showLabels">Show Labels</label>
              </div>
              <div class="control-option">
                <input type="checkbox" id="animateFlow" checked onchange="toggleFlowAnimation()">
                <label for="animateFlow">Animate Flow</label>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="control-panel">
            <h5>Data Filters</h5>
            <div class="control-options">
              <div class="control-option">
                <select class="form-select" onchange="filterByTimeRange(this.value)">
                  <option value="24h">Last 24 Hours</option>
                  <option value="7d">Last 7 Days</option>
                  <option value="30d">Last 30 Days</option>
                  <option value="90d">Last 90 Days</option>
                </select>
              </div>
              <div class="control-option">
                <select class="form-select" onchange="filterByStatus(this.value)">
                  <option value="all">All Status</option>
                  <option value="pending">Pending</option>
                  <option value="processing">Processing</option>
                  <option value="completed">Completed</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Real-time Activity Feed -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="activity-feed">
            <h5>Real-time Activity</h5>
            <div class="activity-list" id="activityList">
              <?php foreach ($dashboard_data['real_time_activity'] as $activity): ?>
                <div class="activity-item">
                  <div class="activity-icon"><?= getActivityIcon($activity['activity_type']) ?></div>
                  <div class="activity-content">
                    <div class="activity-type"><?= e($activity['activity_type']) ?></div>
                    <div class="activity-count"><?= $activity['count'] ?> actions</div>
                    <div class="activity-time"><?= timeAgo($activity['last_activity']) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="stage-breakdown">
            <h5>Processing Stages</h5>
            <div class="stage-list">
              <?php foreach ($dashboard_data['processing_stages'] as $stage): ?>
                <div class="stage-item">
                  <div class="stage-info">
                    <div class="stage-name"><?= e($stage['processing_stage']) ?></div>
                    <div class="stage-count"><?= $stage['count'] ?> applications</div>
                  </div>
                  <div class="stage-duration">
                    <small>Avg: <?= round($stage['avg_duration'], 1) ?>h</small>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Performance Analytics -->
      <div class="row g-3">
        <div class="col-12">
          <div class="performance-analytics">
            <h5>Performance Analytics</h5>
            <div class="analytics-grid">
              <div class="analytics-card">
                <div class="analytics-icon">⚡</div>
                <div class="analytics-data">
                  <div class="analytics-label">Fastest Processing</div>
                  <div class="analytics-value"><?= $dashboard_data['performance_metrics']['min_processing_time'] ?? 0 ?> days</div>
                </div>
              </div>
              
              <div class="analytics-card">
                <div class="analytics-icon">🐌</div>
                <div class="analytics-data">
                  <div class="analytics-label">Slowest Processing</div>
                  <div class="analytics-value"><?= $dashboard_data['performance_metrics']['max_processing_time'] ?? 0 ?> days</div>
                </div>
              </div>
              
              <div class="analytics-card">
                <div class="analytics-icon">📊</div>
                <div class="analytics-data">
                  <div class="analytics-label">Efficiency Score</div>
                  <div class="analytics-value"><?= calculateEfficiencyScore($dashboard_data['performance_metrics']) ?>%</div>
                </div>
              </div>
              
              <div class="analytics-card">
                <div class="analytics-icon">🎯</div>
                <div class="analytics-data">
                  <div class="analytics-label">Target Achievement</div>
                  <div class="analytics-value"><?= calculateTargetAchievement($dashboard_data['current_stats'], $dashboard_data['district_info']) ?>%</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Three.js for 3D visualization -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script>
// 3D Visualization Variables
let scene, camera, renderer, districtMesh, flowParticles;
let autoRotate = false, showLabels = true, animateFlow = true;
let currentDistrict = '<?= e($district) ?>';

// Initialize 3D scene
function init3DScene() {
    const container = document.getElementById('threeDScene');
    
    // Scene setup
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf0f0f0);
    
    // Camera setup
    camera = new THREE.PerspectiveCamera(75, container.clientWidth / container.clientHeight, 0.1, 1000);
    camera.position.set(0, 5, 10);
    camera.lookAt(0, 0, 0);
    
    // Renderer setup
    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    container.appendChild(renderer.domElement);
    
    // Lighting
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
    scene.add(ambientLight);
    
    const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
    directionalLight.position.set(10, 10, 5);
    scene.add(directionalLight);
    
    // Create district visualization
    createDistrictVisualization();
    
    // Create flow particles
    createFlowParticles();
    
    // Start animation loop
    animate();
}

// Create district 3D visualization
function createDistrictVisualization() {
    const geometry = new THREE.BoxGeometry(4, 0.5, 4);
    const material = new THREE.MeshPhongMaterial({ 
        color: 0x007bff,
        transparent: true,
        opacity: 0.8
    });
    
    districtMesh = new THREE.Mesh(geometry, material);
    districtMesh.position.y = 0;
    scene.add(districtMesh);
    
    // Add district label
    if (showLabels) {
        addDistrictLabel();
    }
}

// Create flow particles
function createFlowParticles() {
    const particleCount = 100;
    const geometry = new THREE.BufferGeometry();
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);
    
    for (let i = 0; i < particleCount; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 8;
        positions[i * 3 + 1] = Math.random() * 3;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 8;
        
        colors[i * 3] = Math.random();
        colors[i * 3 + 1] = Math.random();
        colors[i * 3 + 2] = Math.random();
    }
    
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    
    const material = new THREE.PointsMaterial({
        size: 0.1,
        vertexColors: true,
        transparent: true,
        opacity: 0.8
    });
    
    flowParticles = new THREE.Points(geometry, material);
    scene.add(flowParticles);
}

// Animation loop
function animate() {
    requestAnimationFrame(animate);
    
    // Auto rotation
    if (autoRotate) {
        districtMesh.rotation.y += 0.01;
        if (flowParticles) {
            flowParticles.rotation.y += 0.005;
        }
    }
    
    // Flow animation
    if (animateFlow && flowParticles) {
        const positions = flowParticles.geometry.attributes.position.array;
        for (let i = 0; i < positions.length; i += 3) {
            positions[i + 1] += Math.sin(Date.now() * 0.001 + i) * 0.01;
        }
        flowParticles.geometry.attributes.position.needsUpdate = true;
    }
    
    renderer.render(scene, camera);
}

// Control functions
function rotate3D() {
    districtMesh.rotation.y += Math.PI / 2;
}

function zoom3D() {
    camera.position.z -= 2;
    if (camera.position.z < 5) camera.position.z = 5;
}

function reset3D() {
    camera.position.set(0, 5, 10);
    camera.lookAt(0, 0, 0);
    districtMesh.rotation.set(0, 0, 0);
}

function changeDistrict(district) {
    currentDistrict = district;
    window.location.href = '?district=' + encodeURIComponent(district);
}

function changeViewMode(mode) {
    // Implement view mode changes
    console.log('Changing view mode to:', mode);
}

function toggleAutoRotate() {
    autoRotate = document.getElementById('autoRotate').checked;
}

function toggleLabels() {
    showLabels = document.getElementById('showLabels').checked;
}

function toggleFlowAnimation() {
    animateFlow = document.getElementById('animateFlow').checked;
}

function filterByTimeRange(range) {
    console.log('Filtering by time range:', range);
    // Implement time range filtering
}

function filterByStatus(status) {
    console.log('Filtering by status:', status);
    // Implement status filtering
}

// Helper functions
function getActivityIcon(activityType) {
    const icons = {
        'application_submitted' => '📝',
        'document_uploaded' => '📄',
        'payment_processed' => '💳',
        'status_updated' => '🔄',
        'application_completed' => '✅',
        'application_rejected' => '❌'
    };
    return icons[activityType] || '📋';
}

function timeAgo(datetime) {
    const now = new Date();
    const past = new Date(datetime);
    const diff = Math.floor((now - past) / 1000);
    
    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
    if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
    return Math.floor(diff / 86400) + ' days ago';
}

function calculateEfficiencyScore(performance) {
    if (!performance || !performance['total_count']) return 0;
    return round((performance['on_time_count'] / performance['total_count']) * 100, 1);
}

function calculateTargetAchievement(stats, districtInfo) {
    if (!stats || !districtInfo) return 0;
    const target = districtInfo['office_capacity'] * 0.8; // 80% capacity target
    return round((stats['completed_count'] / target) * 100, 1);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    init3DScene();
    
    // Handle window resize
    window.addEventListener('resize', () => {
        const container = document.getElementById('threeDScene');
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    });
    
    // Update activity feed every 30 seconds
    setInterval(() => {
        updateActivityFeed();
    }, 30000);
});

function updateActivityFeed() {
    // Simulate real-time activity updates
    const activityList = document.getElementById('activityList');
    if (activityList) {
        // Add new activity item
        const newActivity = document.createElement('div');
        newActivity.className = 'activity-item';
        newActivity.innerHTML = `
            <div class="activity-icon">🔄</div>
            <div class="activity-content">
                <div class="activity-type">System Update</div>
                <div class="activity-count">Dashboard refreshed</div>
                <div class="activity-time">Just now</div>
            </div>
        `;
        
        activityList.insertBefore(newActivity, activityList.firstChild);
        
        // Remove old items if too many
        const items = activityList.querySelectorAll('.activity-item');
        if (items.length > 10) {
            items[items.length - 1].remove();
        }
    }
}
</script>

<style>
/* 3D Dashboard Styles */
.visualization-container {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 20px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    min-height: 500px;
}

.visualization-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.visualization-controls {
    display: flex;
    gap: 10px;
}

.three-d-scene {
    width: 100%;
    height: 400px;
    border-radius: 8px;
    overflow: hidden;
    position: relative;
}

.district-3d {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    z-index: 10;
}

.district-info-3d h4 {
    color: #007bff;
    margin-bottom: 15px;
    font-size: 1.5rem;
}

.district-stats-3d {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin-bottom: 20px;
}

.stat-3d {
    text-align: center;
    background: rgba(0, 123, 255, 0.1);
    padding: 10px 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.3);
}

.stat-label-3d {
    display: block;
    font-size: 0.8rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.stat-value-3d {
    display: block;
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.application-flow-3d {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin-top: 20px;
}

.flow-stage {
    text-align: center;
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    min-width: 100px;
    transition: transform 0.3s ease;
}

.flow-stage:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.stage-icon-3d {
    font-size: 2rem;
    margin-bottom: 10px;
}

.stage-label-3d {
    font-weight: bold;
    color: #212529;
    margin-bottom: 5px;
}

.stage-count-3d {
    font-size: 1.5rem;
    font-weight: bold;
    color: #007bff;
}

.flow-connector {
    width: 30px;
    height: 2px;
    background: linear-gradient(90deg, #007bff, #28a745);
    position: relative;
}

.flow-connector::after {
    content: '';
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-left: 8px solid #28a745;
    border-top: 4px solid transparent;
    border-bottom: 4px solid transparent;
}

.performance-metrics-3d {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.metric-3d {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.metric-icon-3d {
    font-size: 2rem;
    margin-right: 15px;
}

.metric-data-3d {
    flex: 1;
}

.metric-label-3d {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.metric-value-3d {
    font-size: 1.3rem;
    font-weight: bold;
    color: #007bff;
}

.control-panel {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.control-panel h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.control-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.control-option {
    display: flex;
    align-items: center;
    gap: 10px;
}

.control-option label {
    margin: 0;
    cursor: pointer;
}

.activity-feed {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.activity-feed h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.activity-list {
    max-height: 300px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px;
    margin-bottom: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 6px;
    border-left: 3px solid #007bff;
}

.activity-icon {
    font-size: 1.5rem;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-type {
    font-weight: bold;
    color: #212529;
    margin-bottom: 3px;
}

.activity-count {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 3px;
}

.activity-time {
    font-size: 0.8rem;
    color: #6c757d;
}

.stage-breakdown {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.stage-breakdown h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.stage-list {
    max-height: 300px;
    overflow-y: auto;
}

.stage-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    margin-bottom: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 6px;
    border-left: 3px solid #28a745;
}

.stage-name {
    font-weight: bold;
    color: #212529;
}

.stage-count {
    color: #28a745;
    font-weight: bold;
}

.stage-duration {
    color: #6c757d;
    font-size: 0.9rem;
}

.performance-analytics {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.performance-analytics h5 {
    color: #007bff;
    margin-bottom: 20px;
}

.analytics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.analytics-card {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: transform 0.3s ease;
}

.analytics-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.analytics-icon {
    font-size: 2.5rem;
    margin-right: 20px;
}

.analytics-data {
    flex: 1;
}

.analytics-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.analytics-value {
    font-size: 1.8rem;
    font-weight: bold;
    color: #007bff;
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
    .district-stats-3d {
        flex-direction: column;
        gap: 10px;
    }
    
    .application-flow-3d {
        flex-direction: column;
        gap: 10px;
    }
    
    .flow-connector {
        width: 2px;
        height: 30px;
        margin: 10px 0;
    }
    
    .flow-connector::after {
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border-left: 4px solid transparent;
        border-right: 4px solid transparent;
        border-top: 8px solid #28a745;
    }
    
    .performance-metrics-3d {
        grid-template-columns: 1fr;
    }
    
    .analytics-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
