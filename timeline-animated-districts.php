<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get timeline data for district
$district = $_GET['district'] ?? 'Maseru';
$application_ref = $_GET['ref'] ?? '';
$timeline_data = getTimelineData($district, $application_ref);

function getTimelineData(string $district, string $applicationRef): array {
    $pdo = db();
    
    // District-specific processing stages
    $districtStages = [
        'Maseru' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 2, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'security_review', 'name' => 'Security Review', 'avg_days' => 1, 'icon' => '🛡️'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 7,
            'office_capacity' => 500
        ],
        'Berea' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 2, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 5,
            'office_capacity' => 200
        ],
        'Leribe' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 2, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'security_review', 'name' => 'Security Review', 'avg_days' => 1, 'icon' => '🛡️'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 6,
            'office_capacity' => 250
        ],
        'Butha-Buthe' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 4,
            'office_capacity' => 150
        ],
        'Mafeteng' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 2, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 5,
            'office_capacity' => 180
        ],
        'Mohale\'s Hoek' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 4,
            'office_capacity' => 160
        ],
        'Quthing' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 3,
            'office_capacity' => 140
        ],
        'Qacha\'s Nek' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 3,
            'office_capacity' => 120
        ],
        'Mokhotlong' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 2,
            'office_capacity' => 100
        ],
        'Thaba-Tseka' => [
            'stages' => [
                ['id' => 'submission', 'name' => 'Application Submitted', 'avg_days' => 0, 'icon' => '📝'],
                ['id' => 'document_verification', 'name' => 'Document Verification', 'avg_days' => 1, 'icon' => '📄'],
                ['id' => 'background_check', 'name' => 'Background Check', 'avg_days' => 1, 'icon' => '🔍'],
                ['id' => 'biometric_capture', 'name' => 'Biometric Capture', 'avg_days' => 1, 'icon' => '👆'],
                ['id' => 'approval', 'name' => 'Approval', 'avg_days' => 1, 'icon' => '✅'],
                ['id' => 'printing', 'name' => 'Passport Printing', 'avg_days' => 1, 'icon' => '🖨️'],
                ['id' => 'ready_for_collection', 'name' => 'Ready for Collection', 'avg_days' => 0, 'icon' => '📬'],
                ['id' => 'collected', 'name' => 'Collected', 'avg_days' => 0, 'icon' => '✨']
            ],
            'total_avg_days' => 3,
            'office_capacity' => 130
        ]
    ];
    
    $district_config = $districtStages[$district] ?? $districtStages['Maseru'];
    
    // Get application data if reference provided
    $application = null;
    if ($applicationRef) {
        $stmt = $pdo->prepare('
            SELECT * FROM applications 
            WHERE application_number = ? OR id = ?
        ');
        $stmt->execute([$applicationRef, $applicationRef]);
        $application = $stmt->fetch();
    }
    
    // Generate timeline events
    $timeline_events = [];
    if ($application) {
        $timeline_events = generateApplicationTimeline($application, $district_config);
    } else {
        $timeline_events = generateSampleTimeline($district_config);
    }
    
    // Calculate progress metrics
    $progress_metrics = calculateProgressMetrics($timeline_events, $district_config);
    
    return [
        'district' => $district,
        'district_config' => $district_config,
        'application' => $application,
        'timeline_events' => $timeline_events,
        'progress_metrics' => $progress_metrics,
        'animation_settings' => [
            'animation_speed' => 'normal',
            'auto_play' => true,
            'show_milestones' => true,
            'show_estimates' => true,
            'interactive_mode' => true
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function generateApplicationTimeline(array $application, array $districtConfig): array {
    $events = [];
    $current_date = new DateTime($application['created_at']);
    
    foreach ($districtConfig['stages'] as $stage) {
        $event_date = clone $current_date;
        $event_date->add(new DateInterval('P' . $stage['avg_days'] . 'D'));
        
        $events[] = [
            'id' => $stage['id'],
            'stage_name' => $stage['name'],
            'icon' => $stage['icon'],
            'date' => $event_date->format('Y-m-d H:i:s'),
            'status' => getStageStatus($stage['id'], $application),
            'description' => getStageDescription($stage['id'], $application),
            'duration' => $stage['avg_days'],
            'completed' => isStageCompleted($stage['id'], $application),
            'estimated_completion' => $event_date->format('Y-m-d H:i:s'),
            'milestone' => isMilestone($stage['id'])
        ];
        
        $current_date = $event_date;
    }
    
    return $events;
}

function generateSampleTimeline(array $districtConfig): array {
    $events = [];
    $current_date = new DateTime();
    $current_date->sub(new DateInterval('P10D')); // Start 10 days ago
    
    foreach ($districtConfig['stages'] as $stage) {
        $event_date = clone $current_date;
        $event_date->add(new DateInterval('P' . $stage['avg_days'] . 'D'));
        
        $events[] = [
            'id' => $stage['id'],
            'stage_name' => $stage['name'],
            'icon' => $stage['icon'],
            'date' => $event_date->format('Y-m-d H:i:s'),
            'status' => 'completed',
            'description' => getDefaultStageDescription($stage['id']),
            'duration' => $stage['avg_days'],
            'completed' => true,
            'estimated_completion' => $event_date->format('Y-m-d H:i:s'),
            'milestone' => isMilestone($stage['id'])
        ];
        
        $current_date = $event_date;
    }
    
    return $events;
}

function getStageStatus(string $stageId, array $application): string {
    // Simulate stage status based on application status
    switch ($application['status']) {
        case 'pending':
            return $stageId === 'submission' ? 'completed' : 'pending';
        case 'processing':
            return $stageId === 'submission' ? 'completed' : 'in_progress';
        case 'completed':
            return 'completed';
        case 'rejected':
            return $stageId === 'submission' ? 'completed' : 'rejected';
        default:
            return 'pending';
    }
}

function getStageDescription(string $stageId, array $application): string {
    $descriptions = [
        'submission' => 'Application submitted successfully with all required documents',
        'document_verification' => 'Documents verified and validated by review team',
        'background_check' => 'Background check completed - no issues found',
        'biometric_capture' => 'Biometric data captured and processed successfully',
        'security_review' => 'Security review completed - application approved',
        'approval' => 'Application approved and ready for processing',
        'printing' => 'Passport printed and quality checked',
        'ready_for_collection' => 'Passport ready for collection at district office',
        'collected' => 'Passport collected by applicant'
    ];
    
    return $descriptions[$stageId] ?? 'Processing stage completed';
}

function getDefaultStageDescription(string $stageId): string {
    $descriptions = [
        'submission' => 'Application submitted with all required documents',
        'document_verification' => 'Documents verified and validated successfully',
        'background_check' => 'Background check completed with no issues',
        'biometric_capture' => 'Biometric data captured and processed',
        'security_review' => 'Security review completed successfully',
        'approval' => 'Application approved and ready for processing',
        'printing' => 'Passport printed and quality checked',
        'ready_for_collection' => 'Passport ready for collection',
        'collected' => 'Passport collected successfully'
    ];
    
    return $descriptions[$stageId] ?? 'Processing stage completed';
}

function isStageCompleted(string $stageId, array $application): bool {
    // Simulate completion based on application status
    switch ($application['status']) {
        case 'completed':
            return true;
        case 'processing':
            return in_array($stageId, ['submission', 'document_verification']);
        case 'pending':
            return $stageId === 'submission';
        default:
            return false;
    }
}

function isMilestone(string $stageId): bool {
    return in_array($stageId, ['submission', 'approval', 'ready_for_collection', 'collected']);
}

function calculateProgressMetrics(array $timelineEvents, array $districtConfig): array {
    $total_stages = count($districtConfig['stages']);
    $completed_stages = count(array_filter($timelineEvents, function($event) {
        return $event['completed'];
    }));
    
    $progress_percentage = ($completed_stages / $total_stages) * 100;
    
    $current_stage = null;
    $next_stage = null;
    
    foreach ($timelineEvents as $event) {
        if (!$event['completed']) {
            $current_stage = $event;
            break;
        }
    }
    
    // Find next stage
    for ($i = 0; $i < count($timelineEvents); $i++) {
        if (!$timelineEvents[$i]['completed']) {
            $next_stage = $timelineEvents[$i + 1] ?? null;
            break;
        }
    }
    
    $estimated_completion = null;
    if ($next_stage) {
        $estimated_completion = $next_stage['estimated_completion'];
    }
    
    return [
        'total_stages' => $total_stages,
        'completed_stages' => $completed_stages,
        'progress_percentage' => round($progress_percentage, 1),
        'current_stage' => $current_stage,
        'next_stage' => $next_stage,
        'estimated_completion' => $estimated_completion,
        'days_remaining' => calculateDaysRemaining($timelineEvents),
        'average_processing_time' => $districtConfig['total_avg_days'],
        'is_on_track' => $progress_percentage >= 50
    ];
}

function calculateDaysRemaining(array $timelineEvents): int {
    foreach ($timelineEvents as $event) {
        if (!$event['completed']) {
            $remaining_events = array_filter($timelineEvents, function($e) use ($event) {
                return $e['date'] >= $event['date'];
            });
            return count($remaining_events);
        }
    }
    return 0;
}

render_header('Animated Timeline - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Animated Timeline</h3>
          <div class="text-muted small">Interactive passport journey visualization for <?= e($district) ?> District</div>
        </div>
        <div class="timeline-controls">
          <input type="text" class="form-control" id="applicationRef" 
                 placeholder="Enter application reference..." 
                 value="<?= e($application_ref) ?>"
                 onkeypress="handleRefKeyPress(event)">
          <button class="btn btn-primary" onclick="loadApplication()">
            <span class="btn-icon">🔍</span>
            Track
          </button>
        </div>
      </div>

      <!-- Timeline Visualization -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="timeline-container">
            <div class="timeline-controls-panel">
              <div class="control-group">
                <label class="control-label">Animation Speed:</label>
                <select class="form-select" id="animationSpeed" onchange="updateAnimationSpeed()">
                  <option value="slow">Slow</option>
                  <option value="normal" selected>Normal</option>
                  <option value="fast">Fast</option>
                </select>
              </div>
              <div class="control-group">
                <label class="control-label">View Mode:</label>
                <select class="form-select" id="viewMode" onchange="updateViewMode()">
                  <option value="timeline">Timeline</option>
                  <option value="gantt">Gantt Chart</option>
                  <option value="kanban">Kanban Board</option>
                </select>
              </div>
              <div class="control-group">
                <label class="control-label">Display Options:</label>
                <div class="checkbox-group">
                  <label class="checkbox-label">
                    <input type="checkbox" id="showMilestones" checked onchange="updateDisplayOptions()">
                    Show Milestones
                  </label>
                  <label class="checkbox-label">
                    <input type="checkbox" id="showEstimates" checked onchange="updateDisplayOptions()">
                    Show Estimates
                  </label>
                  <label class="checkbox-label">
                    <input type="checkbox" id="showDetails" checked onchange="updateDisplayOptions()">
                    Show Details
                  </label>
                </div>
              </div>
            </div>
            
            <div class="timeline-visualization" id="timelineVisualization">
              <div class="timeline-track" id="timelineTrack">
                <?php foreach ($timeline_data['timeline_events'] as $index => $event): ?>
                  <div class="timeline-event <?= $event['completed'] ? 'completed' : ($event['status'] === 'in_progress' ? 'in-progress' : 'pending') ?>"
                       data-stage="<?= e($event['id']) ?>"
                       data-index="<?= $index ?>">
                    <div class="timeline-marker">
                      <div class="timeline-icon"><?= $event['icon'] ?></div>
                      <?php if ($event['milestone']): ?>
                        <div class="milestone-badge">⭐</div>
                      <?php endif; ?>
                    </div>
                    <div class="timeline-content">
                      <div class="timeline-stage"><?= e($event['stage_name']) ?></div>
                      <div class="timeline-date"><?= date('M d, Y H:i', strtotime($event['date'])) ?></div>
                      <div class="timeline-description"><?= e($event['description']) ?></div>
                      <?php if (!$event['completed'] && $event['estimated_completion']): ?>
                        <div class="timeline-estimate">
                          <span class="estimate-label">Est. Completion:</span>
                          <span class="estimate-value"><?= date('M d, Y', strtotime($event['estimated_completion'])) ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                    <div class="timeline-progress">
                      <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $event['completed'] ? 100 : 0 ?>%"></div>
                      </div>
                      <?php if ($event['duration'] > 0): ?>
                        <div class="duration-label"><?= $event['duration'] ?> days</div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              
              <div class="timeline-progress-bar">
                <div class="progress-container">
                  <div class="progress-fill" style="width: <?= $timeline_data['progress_metrics']['progress_percentage'] ?>%"></div>
                </div>
                <div class="progress-label"><?= $timeline_data['progress_metrics']['progress_percentage'] ?>% Complete</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Progress Metrics -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="metric-card">
            <div class="metric-icon">📊</div>
            <div class="metric-content">
              <div class="metric-value"><?= $timeline_data['progress_metrics']['completed_stages'] ?>/<?= $timeline_data['progress_metrics']['total_stages'] ?></div>
              <div class="metric-label">Stages Completed</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="metric-card">
            <div class="metric-icon">⏱️</div>
            <div class="metric-content">
              <div class="metric-value"><?= $timeline_data['progress_metrics']['days_remaining'] ?></div>
              <div class="metric-label">Days Remaining</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="metric-card">
            <div class="metric-icon">📅</div>
            <div class="metric-content">
              <div class="metric-value"><?= $timeline_data['progress_metrics']['estimated_completion'] ? date('M d, Y', strtotime($timeline_data['progress_metrics']['estimated_completion'])) : 'N/A' ?></div>
              <div class="metric-label">Est. Completion</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="metric-card">
            <div class="metric-icon">🎯</div>
            <div class="metric-content">
              <div class="metric-value"><?= $timeline_data['progress_metrics']['is_on_track'] ? 'On Track' : 'Delayed' ?></div>
              <div class="metric-label">Status</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Current Stage Details -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="current-stage-panel">
            <h5 class="mb-3">Current Stage</h5>
            <?php if ($timeline_data['progress_metrics']['current_stage']): ?>
              <div class="stage-details">
                <div class="stage-header">
                  <div class="stage-icon-large"><?= $timeline_data['progress_metrics']['current_stage']['icon'] ?></div>
                  <div class="stage-info">
                    <div class="stage-name"><?= e($timeline_data['progress_metrics']['current_stage']['stage_name']) ?></div>
                    <div class="stage-status status-<?= e($timeline_data['progress_metrics']['current_stage']['status']) ?>">
                      <?= e(ucfirst($timeline_data['progress_metrics']['current_stage']['status'])) ?>
                    </div>
                  </div>
                </div>
                <div class="stage-description">
                  <?= e($timeline_data['progress_metrics']['current_stage']['description']) ?>
                </div>
                <div class="stage-actions">
                  <button class="btn btn-sm btn-outline-primary" onclick="viewStageDetails('<?= e($timeline_data['progress_metrics']['current_stage']['id']) ?>')">
                    View Details
                  </button>
                  <?php if ($timeline_data['progress_metrics']['next_stage']): ?>
                    <button class="btn btn-sm btn-outline-secondary" onclick="viewNextStage()">
                      Next Stage
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="no-stage">
                <div class="no-stage-icon">📋</div>
                <div class="no-stage-text">Enter application reference to view timeline</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="next-stage-panel">
            <h5 class="mb-3">Next Stage</h5>
            <?php if ($timeline_data['progress_metrics']['next_stage']): ?>
              <div class="stage-details">
                <div class="stage-header">
                  <div class="stage-icon-large"><?= $timeline_data['progress_metrics']['next_stage']['icon'] ?></div>
                  <div class="stage-info">
                    <div class="stage-name"><?= e($timeline_data['progress_metrics']['next_stage']['stage_name']) ?></div>
                    <div class="stage-status status-pending">Pending</div>
                  </div>
                </div>
                <div class="stage-description">
                  <?= e($timeline_data['progress_metrics']['next_stage']['description']) ?>
                </div>
                <div class="stage-estimate">
                  <div class="estimate-row">
                    <span class="estimate-label">Est. Start:</span>
                    <span class="estimate-value"><?= date('M d, Y H:i', strtotime($timeline_data['progress_metrics']['next_stage']['estimated_completion'])) ?></span>
                  </div>
                  <div class="estimate-row">
                    <span class="estimate-label">Duration:</span>
                    <span class="estimate-value"><?= $timeline_data['progress_metrics']['next_stage']['duration'] ?> days</span>
                  </div>
                </div>
              </div>
            <?php else: ?>
              <div class="no-stage">
                <div class="no-stage-icon">✅</div>
                <div class="no-stage-text">All stages completed</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Milestones -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="milestones-panel">
            <h5 class="mb-3">Journey Milestones</h5>
            <div class="milestones-grid">
              <?php foreach ($timeline_data['timeline_events'] as $event): ?>
                <?php if ($event['milestone']): ?>
                  <div class="milestone-card <?= $event['completed'] ? 'completed' : 'pending' ?>">
                    <div class="milestone-icon"><?= $event['icon'] ?></div>
                    <div class="milestone-content">
                      <div class="milestone-title"><?= e($event['stage_name']) ?></div>
                      <div class="milestone-date"><?= date('M d, Y', strtotime($event['date'])) ?></div>
                      <div class="milestone-status">
                        <?= $event['completed'] ? '✅ Completed' : '⏳ Pending' ?>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Interactive Controls -->
      <div class="row g-3">
        <div class="col-12">
          <div class="interactive-controls">
            <div class="control-buttons">
              <button class="btn btn-outline-primary" onclick="playAnimation()">
                <span class="btn-icon">▶️</span>
                Play Animation
              </button>
              <button class="btn btn-outline-primary" onclick="pauseAnimation()">
                <span class="btn-icon">⏸️</span>
                Pause
              </button>
              <button class="btn btn-outline-primary" onclick="resetAnimation()">
                <span class="btn-icon">⏹️</span>
                Reset
              </button>
              <button class="btn btn-outline-primary" onclick="exportTimeline()">
                <span class="btn-icon">📥</span>
                Export Timeline
              </button>
              <button class="btn btn-outline-primary" onclick="shareTimeline()">
                <span class="btn-icon">📤</span>
                Share
              </button>
            </div>
            
            <div class="timeline-summary">
              <div class="summary-item">
                <span class="summary-label">District:</span>
                <span class="summary-value"><?= e($district) ?></span>
              </div>
              <div class="summary-item">
                <span class="summary-label">Avg Processing:</span>
                <span class="summary-value"><?= $timeline_data['district_config']['total_avg_days'] ?> days</span>
              </div>
              <div class="summary-item">
                <span class="summary-label">Office Capacity:</span>
                <span class="summary-value"><?= $timeline_data['district_config']['office_capacity'] ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Timeline data and state
let timelineData = <?= json_encode($timeline_data) ?>;
let currentDistrict = '<?= e($district) ?>';
let isPlaying = false;
let animationSpeed = 2000;
let currentViewMode = 'timeline';

// Initialize timeline
document.addEventListener('DOMContentLoaded', () => {
    initializeTimeline();
    startAutoPlay();
});

function initializeTimeline() {
    updateTimelineVisualization();
    updateProgressMetrics();
    animateTimeline();
}

function updateTimelineVisualization() {
    const container = document.getElementById('timelineTrack');
    if (!container) return;
    
    // Add animation classes to timeline events
    const events = container.querySelectorAll('.timeline-event');
    events.forEach((event, index) => {
        // Stagger animation
        setTimeout(() => {
            event.classList.add('animate-in');
        }, index * 200);
    });
}

function updateProgressMetrics() {
    const progressBar = document.querySelector('.timeline-progress-bar .progress-fill');
    if (progressBar) {
        progressBar.style.width = timelineData.progress_metrics.progress_percentage + '%';
    }
}

function animateTimeline() {
    if (!isPlaying) return;
    
    const events = document.querySelectorAll('.timeline-event');
    let currentIndex = 0;
    
    const animateNext = () => {
        if (currentIndex < events.length && isPlaying) {
            const event = events[currentIndex];
            event.classList.add('highlight');
            
            setTimeout(() => {
                event.classList.remove('highlight');
                currentIndex++;
                animateNext();
            }, animationSpeed);
        }
    };
    
    animateNext();
}

function playAnimation() {
    isPlaying = true;
    animateTimeline();
}

function pauseAnimation() {
    isPlaying = false;
}

function resetAnimation() {
    isPlaying = false;
    const events = document.querySelectorAll('.timeline-event');
    events.forEach(event => {
        event.classList.remove('highlight');
    });
}

function startAutoPlay() {
    setTimeout(() => {
        if (timelineData.animation_settings.auto_play) {
            playAnimation();
        }
    }, 2000);
}

function updateAnimationSpeed() {
    const speed = document.getElementById('animationSpeed').value;
    switch (speed) {
        case 'slow':
            animationSpeed = 3000;
            break;
        case 'normal':
            animationSpeed = 2000;
            break;
        case 'fast':
            animationSpeed = 1000;
            break;
    }
}

function updateViewMode() {
    currentViewMode = document.getElementById('viewMode').value;
    console.log('View mode changed to:', currentViewMode);
    
    // Update visualization based on view mode
    updateVisualizationForMode(currentViewMode);
}

function updateDisplayOptions() {
    const showMilestones = document.getElementById('showMilestones').checked;
    const showEstimates = document.getElementById('showEstimates').checked;
    const showDetails = document.getElementById('showDetails').checked;
    
    // Update display based on options
    const milestones = document.querySelectorAll('.milestone-badge');
    const estimates = document.querySelectorAll('.timeline-estimate');
    const details = document.querySelectorAll('.timeline-description');
    
    milestones.forEach(el => {
        el.style.display = showMilestones ? 'block' : 'none';
    });
    
    estimates.forEach(el => {
        el.style.display = showEstimates ? 'block' : 'none';
    });
    
    details.forEach(el => {
        el.style.display = showDetails ? 'block' : 'none';
    });
}

function updateVisualizationForMode(mode) {
    const container = document.getElementById('timelineVisualization');
    if (!container) return;
    
    // Remove existing mode classes
    container.className = 'timeline-visualization';
    
    // Add mode-specific class
    container.classList.add('mode-' + mode);
}

function loadApplication() {
    const ref = document.getElementById('applicationRef').value;
    if (ref.trim()) {
        window.location.href = '?district=' + encodeURIComponent(currentDistrict) + '&ref=' + encodeURIComponent(ref);
    }
}

function handleRefKeyPress(event) {
    if (event.key === 'Enter') {
        loadApplication();
    }
}

function viewStageDetails(stageId) {
    console.log('Viewing details for stage:', stageId);
}

function viewNextStage() {
    console.log('Viewing next stage');
}

function exportTimeline() {
    console.log('Exporting timeline data');
    
    // Create CSV content
    const events = timelineData.timeline_events;
    let csv = 'Stage,Status,Date,Description\n';
    
    events.forEach(event => {
        csv += `"${event.stage_name}","${event.status}","${event.date}","${event.description}"\n`;
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `timeline_${currentDistrict}_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
}

function shareTimeline() {
    console.log('Sharing timeline');
    
    if (navigator.share) {
        navigator.share({
            title: 'Passport Application Timeline',
            text: `Track my passport application progress for ${currentDistrict} District`,
            url: window.location.href
        });
    } else {
        // Fallback: copy to clipboard
        navigator.clipboard.writeText(window.location.href);
        alert('Timeline link copied to clipboard!');
    }
}
</script>

<style>
/* Animated Timeline Styles */
.timeline-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.timeline-controls-panel {
    display: flex;
    gap: 20px;
    margin-bottom: 30px;
    flex-wrap: wrap;
    align-items: flex-end;
}

.control-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.control-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.timeline-controls {
    display: flex;
    gap: 10px;
    align-items: center;
}

.timeline-controls input {
    min-width: 250px;
}

.timeline-visualization {
    position: relative;
    min-height: 400px;
}

.timeline-track {
    position: relative;
    padding: 20px 0;
}

.timeline-event {
    display: flex;
    align-items: flex-start;
    margin-bottom: 30px;
    position: relative;
    opacity: 0;
    transform: translateX(-20px);
    transition: all 0.5s ease;
}

.timeline-event.animate-in {
    opacity: 1;
    transform: translateX(0);
}

.timeline-event.highlight {
    background: rgba(0, 123, 255, 0.1);
    border-radius: 8px;
    padding: 15px;
    transform: scale(1.02);
    box-shadow: 0 5px 20px rgba(0, 123, 255, 0.3);
}

.timeline-marker {
    position: relative;
    margin-right: 20px;
    flex-shrink: 0;
}

.timeline-icon {
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.1);
    border: 2px solid rgba(0, 123, 255, 0.3);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    transition: all 0.3s ease;
}

.timeline-event.completed .timeline-icon {
    background: rgba(40, 167, 69, 0.2);
    border-color: #28a745;
}

.timeline-event.in-progress .timeline-icon {
    background: rgba(255, 193, 7, 0.2);
    border-color: #ffc107;
    animation: pulse 2s infinite;
}

.timeline-event.pending .timeline-icon {
    background: rgba(108, 117, 125, 0.2);
    border-color: #6c757d;
}

.milestone-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ffc107;
    color: #212529;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    border: 2px solid white;
}

.timeline-content {
    flex: 1;
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: all 0.3s ease;
}

.timeline-stage {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 8px;
}

.timeline-date {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 8px;
}

.timeline-description {
    font-size: 0.95rem;
    color: #495057;
    line-height: 1.4;
    margin-bottom: 12px;
}

.timeline-estimate {
    background: rgba(255, 193, 7, 0.1);
    padding: 10px;
    border-radius: 6px;
    border-left: 3px solid #ffc107;
}

.estimate-label {
    font-weight: bold;
    color: #495057;
    display: block;
    margin-bottom: 5px;
}

.estimate-value {
    color: #212529;
    font-weight: bold;
}

.timeline-progress {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
}

.progress-bar {
    flex: 1;
    height: 8px;
    background: rgba(0, 0, 0, 0.1);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.5s ease;
}

.duration-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: bold;
    white-space: nowrap;
}

.timeline-progress-bar {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: rgba(0, 0, 0, 0.1);
}

.progress-container {
    height: 100%;
    background: linear-gradient(90deg, #dc3545, #ffc107, #28a745);
    border-radius: 2px;
    overflow: hidden;
}

.timeline-progress-bar .progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 1s ease;
}

.progress-label {
    position: absolute;
    top: 8px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0, 123, 255, 0.9);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.metric-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: transform 0.3s ease;
}

.metric-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.metric-icon {
    font-size: 2rem;
    margin-bottom: 15px;
}

.metric-value {
    font-size: 1.8rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.metric-label {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: bold;
}

.current-stage-panel,
.next-stage-panel {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stage-details {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stage-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.stage-icon-large {
    width: 60px;
    height: 60px;
    background: rgba(0, 123, 255, 0.2);
    border: 3px solid #007bff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
}

.stage-info {
    flex: 1;
}

.stage-name {
    font-size: 1.4rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.stage-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.status-completed {
    background: #28a745;
    color: white;
}

.status-in-progress {
    background: #ffc107;
    color: #212529;
}

.status-pending {
    background: #6c757d;
    color: white;
}

.status-rejected {
    background: #dc3545;
    color: white;
}

.stage-description {
    color: #495057;
    line-height: 1.4;
    margin-bottom: 20px;
}

.stage-actions {
    display: flex;
    gap: 10px;
}

.stage-estimate {
    background: rgba(255, 193, 7, 0.1);
    padding: 15px;
    border-radius: 8px;
    border-left: 3px solid #ffc107;
}

.estimate-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.no-stage {
    text-align: center;
    padding: 40px;
    color: #6c757d;
}

.no-stage-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.no-stage-text {
    font-size: 1.2rem;
    font-weight: bold;
}

.milestones-panel {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.milestones-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.milestone-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: all 0.3s ease;
}

.milestone-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.milestone-card.completed {
    border-color: #28a745;
}

.milestone-card.pending {
    border-color: #6c757d;
}

.milestone-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.milestone-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.milestone-date {
    color: #6c757d;
    margin-bottom: 5px;
}

.milestone-status {
    font-weight: bold;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
}

.interactive-controls {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.control-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.timeline-summary {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    gap: 15px;
}

.summary-item {
    text-align: center;
}

.summary-label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.summary-value {
    font-size: 1.1rem;
    font-weight: bold;
    color: #007bff;
}

/* Animations */
@keyframes pulse {
    0% {
        transform: scale(1);
        opacity: 1;
    }
    50% {
        transform: scale(1.1);
        opacity: 0.8;
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .timeline-controls-panel {
        flex-direction: column;
        gap: 15px;
    }
    
    .control-group {
        width: 100%;
    }
    
    .timeline-controls {
        width: 100%;
    }
    
    .timeline-controls input {
        width: 100%;
    }
    
    .timeline-event {
        flex-direction: column;
        text-align: center;
    }
    
    .timeline-marker {
        margin-right: 0;
        margin-bottom: 15px;
    }
    
    .milestones-grid {
        grid-template-columns: 1fr;
    }
    
    .control-buttons {
        justify-content: center;
    }
    
    .timeline-summary {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<?php render_footer(); ?>
