<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get heatmap and cluster analysis data for district
$district = $_GET['district'] ?? 'Maseru';
$heatmap_data = getHeatmapClusterData($district);

function getHeatmapClusterData(string $district): array {
    $pdo = db();
    
    // District coordinates and boundaries
    $districts = [
        'Maseru' => [
            'center' => [-29.31, 27.48],
            'bounds' => [[-29.4, 27.4], [-29.2, 27.6]],
            'population' => 1240000,
            'area_km2' => 4240,
            'density' => 292
        ],
        'Berea' => [
            'center' => [-29.36, 27.85],
            'bounds' => [[-29.45, 27.75], [-29.27, 27.95]],
            'population' => 256000,
            'area_km2' => 2220,
            'density' => 115
        ],
        'Leribe' => [
            'center' => [-28.88, 28.05],
            'bounds' => [[-28.97, 27.95], [-28.79, 28.15]],
            'population' => 337000,
            'area_km2' => 2840,
            'density' => 119
        ],
        'Butha-Buthe' => [
            'center' => [-28.78, 28.78],
            'bounds' => [[-28.87, 28.68], [-28.69, 28.88]],
            'population' => 118000,
            'area_km2' => 1760,
            'density' => 67
        ],
        'Mafeteng' => [
            'center' => [-29.82, 27.24],
            'bounds' => [[-29.91, 27.14], [-29.73, 27.34]],
            'population' => 193000,
            'area_km2' => 2110,
            'density' => 91
        ],
        'Mohale\'s Hoek' => [
            'center' => [-30.15, 27.47],
            'bounds' => [[-30.24, 27.37], [-30.06, 27.57]],
            'population' => 174000,
            'area_km2' => 3530,
            'density' => 49
        ],
        'Quthing' => [
            'center' => [-30.40, 27.70],
            'bounds' => [[-30.49, 27.60], [-30.31, 27.80]],
            'population' => 115000,
            'area_km2' => 2910,
            'density' => 40
        ],
        'Qacha\'s Nek' => [
            'center' => [-30.07, 27.55],
            'bounds' => [[-30.16, 27.45], [-29.98, 27.65]],
            'population' => 74000,
            'area_km2' => 1850,
            'density' => 40
        ],
        'Mokhotlong' => [
            'center' => [-29.25, 29.07],
            'bounds' => [[-29.34, 28.97], [-29.16, 29.17]],
            'population' => 64000,
            'area_km2' => 4080,
            'density' => 16
        ],
        'Thaba-Tseka' => [
            'center' => [-29.53, 28.23],
            'bounds' => [[-29.62, 28.13], [-29.44, 28.33]],
            'population' => 128000,
            'area_km2' => 4270,
            'density' => 30
        ]
    ];
    
    $district_info = $districts[$district] ?? $districts['Maseru'];
    
    // Get application data for heatmap
    $stmt = $pdo->prepare('
        SELECT 
            a.id,
            a.application_number,
            a.full_name,
            a.latitude,
            a.longitude,
            a.status,
            a.application_type,
            a.created_at,
            a.processing_days,
            p.final_amount,
            p.payment_method
        FROM applications a
        LEFT JOIN payments p ON a.id = p.application_id
        WHERE a.district = ?
        AND a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND a.latitude IS NOT NULL 
        AND a.longitude IS NOT NULL
        ORDER BY a.created_at DESC
    ');
    $stmt->execute([$district]);
    $applications = $stmt->fetchAll();
    
    // Generate heatmap data points
    $heatmap_points = generateHeatmapPoints($applications, $district_info);
    
    // Perform cluster analysis
    $clusters = performClusterAnalysis($applications, $district_info);
    
    // Generate density analysis
    $density_analysis = generateDensityAnalysis($applications, $district_info);
    
    // Create temporal analysis
    $temporal_analysis = generateTemporalAnalysis($applications);
    
    return [
        'district_info' => $district_info,
        'heatmap_points' => $heatmap_points,
        'clusters' => $clusters,
        'density_analysis' => $density_analysis,
        'temporal_analysis' => $temporal_analysis,
        'statistics' => [
            'total_applications' => count($applications),
            'avg_processing_days' => calculateAverageProcessingDays($applications),
            'completion_rate' => calculateCompletionRate($applications),
            'peak_hours' => findPeakHours($applications),
            'hotspots' => identifyHotspots($applications, $district_info)
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function generateHeatmapPoints(array $applications, array $districtInfo): array {
    $points = [];
    
    foreach ($applications as $app) {
        // Calculate intensity based on application density and processing time
        $base_intensity = 5;
        
        // Adjust intensity based on processing time
        if ($app['processing_days']) {
            if ($app['processing_days'] > 10) {
                $base_intensity += 3; // Slow processing = higher intensity
            } elseif ($app['processing_days'] > 7) {
                $base_intensity += 1;
            }
        }
        
        // Adjust intensity based on status
        if ($app['status'] === 'pending') {
            $base_intensity += 2; // Pending applications increase intensity
        } elseif ($app['status'] === 'rejected') {
            $base_intensity += 1; // Rejected applications moderate intensity
        }
        
        // Adjust intensity based on application type
        if ($app['application_type'] === 'urgent') {
            $base_intensity += 2; // Urgent applications higher intensity
        } elseif ($app['application_type'] === 'express') {
            $base_intensity += 1;
        }
        
        $points[] = [
            'id' => $app['id'],
            'lat' => $app['latitude'],
            'lng' => $app['longitude'],
            'intensity' => min(10, $base_intensity),
            'application_number' => $app['application_number'],
            'status' => $app['status'],
            'application_type' => $app['application_type'],
            'processing_days' => $app['processing_days'],
            'amount' => $app['final_amount'],
            'created_at' => $app['created_at']
        ];
    }
    
    return $points;
}

function performClusterAnalysis(array $applications, array $districtInfo): array {
    if (empty($applications)) {
        return [];
    }
    
    // Simple k-means clustering (k=4 for demonstration)
    $k = 4;
    $clusters = [];
    
    // Initialize cluster centers
    $centers = [];
    for ($i = 0; $i < $k; $i++) {
        $random_app = $applications[array_rand($applications)];
        $centers[] = [
            'lat' => $random_app['latitude'],
            'lng' => $random_app['longitude']
        ];
    }
    
    // Perform k-means iterations
    for ($iteration = 0; $iteration < 10; $iteration++) {
        // Assign applications to nearest cluster
        $cluster_assignments = [];
        foreach ($applications as $app) {
            $min_distance = PHP_FLOAT_MAX;
            $closest_cluster = 0;
            
            foreach ($centers as $i => $center) {
                $distance = calculateDistance(
                    $app['latitude'], $app['longitude'],
                    $center['lat'], $center['lng']
                );
                
                if ($distance < $min_distance) {
                    $min_distance = $distance;
                    $closest_cluster = $i;
                }
            }
            
            $cluster_assignments[] = $closest_cluster;
        }
        
        // Update cluster centers
        $new_centers = [];
        for ($i = 0; $i < $k; $i++) {
            $cluster_apps = array_filter($applications, function($app, $index) use ($cluster_assignments, $i) {
                return $cluster_assignments[$index] === $i;
            }, ARRAY_FILTER_USE_BOTH);
            
            if (!empty($cluster_apps)) {
                $avg_lat = array_sum(array_column($cluster_apps, 'latitude')) / count($cluster_apps);
                $avg_lng = array_sum(array_column($cluster_apps, 'longitude')) / count($cluster_apps);
                $new_centers[] = ['lat' => $avg_lat, 'lng' => $avg_lng];
            } else {
                $new_centers[] = $centers[$i];
            }
        }
        
        $centers = $new_centers;
    }
    
    // Create cluster objects
    for ($i = 0; $i < $k; $i++) {
        $cluster_apps = array_filter($applications, function($app, $index) use ($cluster_assignments, $i) {
            return $cluster_assignments[$index] === $i;
        }, ARRAY_FILTER_USE_BOTH);
        
        $clusters[] = [
            'id' => 'cluster_' . ($i + 1),
            'name' => getClusterName($i, $districtInfo['name']),
            'center' => $centers[$i],
            'applications' => count($cluster_apps),
            'avg_processing_days' => calculateAverageProcessingDays($cluster_apps),
            'completion_rate' => calculateCompletionRate($cluster_apps),
            'dominant_type' => getDominantApplicationType($cluster_apps),
            'peak_hours' => findPeakHours($cluster_apps),
            'radius' => calculateClusterRadius($cluster_apps, $centers[$i])
        ];
    }
    
    // Sort clusters by size
    usort($clusters, function($a, $b) {
        return $b['applications'] - $a['applications'];
    });
    
    return $clusters;
}

function generateDensityAnalysis(array $applications, array $districtInfo): array {
    if (empty($applications)) {
        return [];
    }
    
    // Create density grid
    $grid_size = 0.01; // ~1km grid
    $lat_min = $districtInfo['bounds'][0][0];
    $lat_max = $districtInfo['bounds'][1][0];
    $lng_min = $districtInfo['bounds'][0][1];
    $lng_max = $districtInfo['bounds'][1][1];
    
    $density_grid = [];
    
    // Count applications in each grid cell
    foreach ($applications as $app) {
        $lat_index = floor(($app['latitude'] - $lat_min) / $grid_size);
        $lng_index = floor(($app['longitude'] - $lng_min) / $grid_size);
        
        $key = $lat_index . '_' . $lng_index;
        if (!isset($density_grid[$key])) {
            $density_grid[$key] = 0;
        }
        $density_grid[$key]++;
    }
    
    // Find high-density areas
    $max_density = max($density_grid);
    $high_density_threshold = $max_density * 0.7;
    $medium_density_threshold = $max_density * 0.4;
    
    $density_zones = [];
    foreach ($density_grid as $key => $density) {
        list($lat_index, $lng_index) = explode('_', $key);
        
        $lat = $lat_min + ($lat_index * $grid_size);
        $lng = $lng_min + ($lng_index * $grid_size);
        
        $zone = [
            'lat' => $lat,
            'lng' => $lng,
            'density' => $density,
            'level' => 'low'
        ];
        
        if ($density >= $high_density_threshold) {
            $zone['level'] = 'high';
        } elseif ($density >= $medium_density_threshold) {
            $zone['level'] = 'medium';
        }
        
        $density_zones[] = $zone;
    }
    
    return [
        'grid_size' => $grid_size,
        'max_density' => $max_density,
        'high_density_threshold' => $high_density_threshold,
        'medium_density_threshold' => $medium_density_threshold,
        'zones' => $density_zones,
        'statistics' => [
            'total_zones' => count($density_zones),
            'high_density_zones' => count(array_filter($density_zones, function($zone) {
                return $zone['level'] === 'high';
            })),
            'medium_density_zones' => count(array_filter($density_zones, function($zone) {
                return $zone['level'] === 'medium';
            })),
            'low_density_zones' => count(array_filter($density_zones, function($zone) {
                return $zone['level'] === 'low';
            }))
        ]
    ];
}

function generateTemporalAnalysis(array $applications): array {
    if (empty($applications)) {
        return [];
    }
    
    // Hourly distribution
    $hourly_counts = array_fill(0, 24, 0);
    $hourly_processing = array_fill(0, 24, 0);
    
    // Daily distribution
    $daily_counts = array_fill(0, 7, 0);
    
    // Weekly distribution
    $weekly_counts = [];
    
    foreach ($applications as $app) {
        $hour = (int)date('H', strtotime($app['created_at']));
        $day_of_week = (int)date('w', strtotime($app['created_at']));
        $week = date('Y-W', strtotime($app['created_at']));
        
        $hourly_counts[$hour]++;
        $daily_counts[$day_of_week]++;
        
        if (!isset($weekly_counts[$week])) {
            $weekly_counts[$week] = 0;
        }
        $weekly_counts[$week]++;
        
        if ($app['processing_days']) {
            $hourly_processing[$hour] += $app['processing_days'];
        }
    }
    
    // Calculate average processing time by hour
    $hourly_avg_processing = [];
    for ($i = 0; $i < 24; $i++) {
        $hourly_avg_processing[$i] = $hourly_counts[$i] > 0 ? 
            $hourly_processing[$i] / $hourly_counts[$i] : 0;
    }
    
    return [
        'hourly_distribution' => $hourly_counts,
        'daily_distribution' => $daily_counts,
        'weekly_distribution' => $weekly_counts,
        'hourly_avg_processing' => $hourly_avg_processing,
        'peak_hour' => array_keys($hourly_counts, max($hourly_counts))[0],
        'peak_day' => array_keys($daily_counts, max($daily_counts))[0],
        'slowest_hour' => array_keys($hourly_avg_processing, max($hourly_avg_processing))[0]
    ];
}

// Helper functions
function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $earth_radius = 6371; // km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng/2) * sin($dLng/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}

function deg2rad(float $deg): float {
    return $deg * (M_PI/180);
}

function getClusterName(int $index, string $districtName): string {
    $names = [
        'Central Business District',
        'Residential Area',
        'Industrial Zone',
        'Educational Hub',
        'Commercial Center',
        'Government Quarter',
        'Medical District',
        'Transport Hub'
    ];
    
    return $names[$index % count($names)] . ' - ' . $districtName;
}

function getDominantApplicationType(array $applications): string {
    if (empty($applications)) {
        return 'none';
    }
    
    $type_counts = [];
    foreach ($applications as $app) {
        $type = $app['application_type'] ?? 'standard';
        if (!isset($type_counts[$type])) {
            $type_counts[$type] = 0;
        }
        $type_counts[$type]++;
    }
    
    return array_keys($type_counts, max($type_counts))[0];
}

function calculateClusterRadius(array $applications, array $center): float {
    if (empty($applications)) {
        return 0;
    }
    
    $max_distance = 0;
    foreach ($applications as $app) {
        $distance = calculateDistance(
            $app['latitude'], $app['longitude'],
            $center['lat'], $center['lng']
        );
        $max_distance = max($max_distance, $distance);
    }
    
    return $max_distance;
}

function calculateAverageProcessingDays(array $applications): float {
    if (empty($applications)) {
        return 0;
    }
    
    $total_days = array_sum(array_column($applications, 'processing_days'));
    $valid_days = array_filter(array_column($applications, 'processing_days'));
    
    return count($valid_days) > 0 ? $total_days / count($valid_days) : 0;
}

function calculateCompletionRate(array $applications): float {
    if (empty($applications)) {
        return 0;
    }
    
    $completed = count(array_filter($applications, function($app) {
        return $app['status'] === 'completed';
    }));
    
    return ($completed / count($applications)) * 100;
}

function findPeakHours(array $applications): array {
    if (empty($applications)) {
        return [];
    }
    
    $hourly_counts = array_fill(0, 24, 0);
    foreach ($applications as $app) {
        $hour = (int)date('H', strtotime($app['created_at']));
        $hourly_counts[$hour]++;
    }
    
    $peak_hours = [];
    $max_count = max($hourly_counts);
    
    foreach ($hourly_counts as $hour => $count) {
        if ($count >= $max_count * 0.8) {
            $peak_hours[] = $hour;
        }
    }
    
    return $peak_hours;
}

function identifyHotspots(array $applications, array $districtInfo): array {
    if (empty($applications)) {
        return [];
    }
    
    // Group applications by proximity (simplified)
    $hotspots = [];
    $processed = [];
    
    foreach ($applications as $app) {
        if (in_array($app['id'], $processed)) {
            continue;
        }
        
        $nearby_apps = [$app];
        $processed[] = $app['id'];
        
        foreach ($applications as $other_app) {
            if ($other_app['id'] === $app['id'] || in_array($other_app['id'], $processed)) {
                continue;
            }
            
            $distance = calculateDistance(
                $app['latitude'], $app['longitude'],
                $other_app['latitude'], $other_app['longitude']
            );
            
            if ($distance < 2) { // Within 2km
                $nearby_apps[] = $other_app;
                $processed[] = $other_app['id'];
            }
        }
        
        if (count($nearby_apps) >= 5) {
            $hotspots[] = [
                'center_lat' => array_sum(array_column($nearby_apps, 'latitude')) / count($nearby_apps),
                'center_lng' => array_sum(array_column($nearby_apps, 'longitude')) / count($nearby_apps),
                'application_count' => count($nearby_apps),
                'avg_processing_days' => calculateAverageProcessingDays($nearby_apps),
                'completion_rate' => calculateCompletionRate($nearby_apps)
            ];
        }
    }
    
    return $hotspots;
}

render_header('Heatmaps & Cluster Analysis - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Heatmaps & Cluster Analysis</h3>
          <div class="text-muted small">Application distribution analysis for <?= e($district) ?> District</div>
        </div>
        <div class="district-selector">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Statistics Overview -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-value"><?= number_format($heatmap_data['statistics']['total_applications']) ?></div>
              <div class="stat-label">Total Applications</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">⏱️</div>
            <div class="stat-content">
              <div class="stat-value"><?= round($heatmap_data['statistics']['avg_processing_days'], 1) ?> days</div>
              <div class="stat-label">Avg Processing Time</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-content">
              <div class="stat-value"><?= round($heatmap_data['statistics']['completion_rate'], 1) ?>%</div>
              <div class="stat-label">Completion Rate</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-content">
              <div class="stat-value"><?= count($heatmap_data['statistics']['hotspots']) ?></div>
              <div class="stat-label">Active Hotspots</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Interactive Heatmap -->
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <div class="heatmap-container">
            <h5 class="mb-3">Application Heatmap</h5>
            <div class="heatmap-controls">
              <div class="control-group">
                <label class="control-label">Time Range:</label>
                <select class="form-select" id="timeRange" onchange="updateHeatmap()">
                  <option value="7">Last 7 Days</option>
                  <option value="30" selected>Last 30 Days</option>
                  <option value="90">Last 90 Days</option>
                </select>
              </div>
              <div class="control-group">
                <label class="control-label">Intensity:</label>
                <select class="form-select" id="intensityFilter" onchange="updateHeatmap()">
                  <option value="all">All Applications</option>
                  <option value="pending">Pending Only</option>
                  <option value="processing">Processing Only</option>
                  <option value="completed">Completed Only</option>
                </select>
              </div>
              <div class="control-group">
                <label class="control-label">View Mode:</label>
                <select class="form-select" id="viewMode" onchange="updateHeatmap()">
                  <option value="heat">Heat Map</option>
                  <option value="density">Density Map</option>
                  <option value="clusters">Cluster Map</option>
                </select>
              </div>
            </div>
            
            <div class="heatmap-visualization" id="heatmapVisualization">
              <div class="map-container">
                <div class="map-background">
                  <div class="district-boundary" id="districtBoundary">
                    <!-- Heat points will be dynamically added here -->
                    <?php foreach ($heatmap_data['heatmap_points'] as $point): ?>
                      <div class="heat-point intensity-<?= $point['intensity'] >= 8 ? 'high' : ($point['intensity'] >= 5 ? 'medium' : 'low') ?>"
                           style="left: <?= rand(10, 90) ?>%; top: <?= rand(10, 90) ?>%"
                           title="<?= e($point['application_number']) ?> - <?= e($point['status']) ?>">
                        <div class="heat-pulse"></div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <div class="map-legend">
                  <div class="legend-title">Intensity</div>
                  <div class="legend-items">
                    <div class="legend-item">
                      <div class="legend-color high"></div>
                      <span>High (8-10)</span>
                    </div>
                    <div class="legend-item">
                      <div class="legend-color medium"></div>
                      <span>Medium (5-7)</span>
                    </div>
                    <div class="legend-item">
                      <div class="legend-color low"></div>
                      <span>Low (1-4)</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="cluster-info">
            <h5 class="mb-3">Cluster Analysis</h5>
            <div class="cluster-list">
              <?php foreach ($heatmap_data['clusters'] as $cluster): ?>
                <div class="cluster-card">
                  <div class="cluster-header">
                    <div class="cluster-name"><?= e($cluster['name']) ?></div>
                    <div class="cluster-size"><?= $cluster['applications'] ?> apps</div>
                  </div>
                  <div class="cluster-metrics">
                    <div class="metric-row">
                      <span class="metric-label">Center:</span>
                      <span class="metric-value"><?= round($cluster['center']['lat'], 4) ?>, <?= round($cluster['center']['lng'], 4) ?></span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Radius:</span>
                      <span class="metric-value"><?= round($cluster['radius'], 2) ?> km</span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Avg Processing:</span>
                      <span class="metric-value"><?= round($cluster['avg_processing_days'], 1) ?> days</span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Completion Rate:</span>
                      <span class="metric-value"><?= round($cluster['completion_rate'], 1) ?>%</span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Dominant Type:</span>
                      <span class="metric-value"><?= e(ucfirst($cluster['dominant_type'])) ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Temporal Analysis -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="temporal-analysis">
            <h5 class="mb-3">Hourly Distribution</h5>
            <div class="chart-container">
              <canvas id="hourlyChart" width="400" height="200"></canvas>
            </div>
            <div class="temporal-summary">
              <div class="summary-item">
                <span class="summary-label">Peak Hour:</span>
                <span class="summary-value"><?= $heatmap_data['temporal_analysis']['peak_hour'] ?>:00</span>
              </div>
              <div class="summary-item">
                <span class="summary-label">Slowest Hour:</span>
                <span class="summary-value"><?= $heatmap_data['temporal_analysis']['slowest_hour'] ?>:00</span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="temporal-analysis">
            <h5 class="mb-3">Daily Distribution</h5>
            <div class="chart-container">
              <canvas id="dailyChart" width="400" height="200"></canvas>
            </div>
            <div class="temporal-summary">
              <div class="summary-item">
                <span class="summary-label">Peak Day:</span>
                <span class="summary-value"><?= ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$heatmap_data['temporal_analysis']['peak_day']] ?></span>
              </div>
              <div class="summary-item">
                <span class="summary-label">Total Weeks:</span>
                <span class="summary-value"><?= count($heatmap_data['temporal_analysis']['weekly_distribution']) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Hotspots Analysis -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="hotspots-analysis">
            <h5 class="mb-3">Application Hotspots</h5>
            <div class="hotspots-grid">
              <?php foreach ($heatmap_data['statistics']['hotspots'] as $hotspot): ?>
                <div class="hotspot-card">
                  <div class="hotspot-header">
                    <div class="hotspot-icon">🔥</div>
                    <div class="hotspot-title">Hotspot Area</div>
                  </div>
                  <div class="hotspot-details">
                    <div class="detail-row">
                      <span class="detail-label">Location:</span>
                      <span class="detail-value"><?= round($hotspot['center_lat'], 4) ?>, <?= round($hotspot['center_lng'], 4) ?></span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Applications:</span>
                      <span class="detail-value"><?= $hotspot['application_count'] ?></span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Avg Processing:</span>
                      <span class="detail-value"><?= round($hotspot['avg_processing_days'], 1) ?> days</span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Completion Rate:</span>
                      <span class="detail-value"><?= round($hotspot['completion_rate'], 1) ?>%</span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Insights & Recommendations -->
      <div class="row g-3">
        <div class="col-12">
          <div class="insights-panel">
            <h5 class="mb-3">Insights & Recommendations</h5>
            <div class="insights-grid">
              <div class="insight-card">
                <div class="insight-icon">📈</div>
                <div class="insight-content">
                  <div class="insight-title">High-Density Areas</div>
                  <div class="insight-description">
                    <?= $heatmap_data['density_analysis']['statistics']['high_density_zones'] ?> zones show high application density
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewHighDensityAreas()">View Areas</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">⚡</div>
                <div class="insight-content">
                  <div class="insight-title">Processing Bottlenecks</div>
                  <div class="insight-description">
                    Peak hours: <?= implode(', ', array_map(function($h) { return $h . ':00'; }, $heatmap_data['statistics']['peak_hours'])) ?>
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="optimizeProcessing()">Optimize</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">🎯</div>
                <div class="insight-content">
                  <div class="insight-title">Resource Allocation</div>
                  <div class="insight-description">
                    Largest cluster: <?= $heatmap_data['clusters'][0]['name'] ?> (<?= $heatmap_data['clusters'][0]['applications'] ?> apps)
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="allocateResources()">Allocate</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">🔍</div>
                <div class="insight-content">
                  <div class="insight-title">Anomaly Detection</div>
                  <div class="insight-description">
                    <?= $heatmap_data['statistics']['avg_processing_days'] > 7 ? 'Processing times above target' : 'Processing times within target' ?>
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="investigateAnomalies()">Investigate</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js for data visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Initialize heatmap data
let heatmapData = <?= json_encode($heatmap_data) ?>;
let currentDistrict = '<?= e($district) ?>';

// Initialize charts
document.addEventListener('DOMContentLoaded', () => {
    initializeHourlyChart();
    initializeDailyChart();
    initializeHeatmap();
});

function initializeHourlyChart() {
    const ctx = document.getElementById('hourlyChart');
    if (!ctx) return;
    
    const hourlyData = heatmapData.temporal_analysis.hourly_distribution || [];
    const labels = Array.from({length: 24}, (_, i) => i + ':00');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Applications',
                data: hourlyData,
                backgroundColor: 'rgba(0, 123, 255, 0.6)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 1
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
                        text: 'Applications'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Hour of Day'
                    }
                }
            }
        }
    });
}

function initializeDailyChart() {
    const ctx = document.getElementById('dailyChart');
    if (!ctx) return;
    
    const dailyData = heatmapData.temporal_analysis.daily_distribution || [];
    const labels = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Applications',
                data: dailyData,
                backgroundColor: 'rgba(40, 167, 69, 0.6)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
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
                        text: 'Applications'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Day of Week'
                    }
                }
            }
        }
    });
}

function initializeHeatmap() {
    updateHeatmap();
}

function updateHeatmap() {
    const timeRange = document.getElementById('timeRange').value;
    const intensityFilter = document.getElementById('intensityFilter').value;
    const viewMode = document.getElementById('viewMode').value;
    
    console.log('Updating heatmap with:', { timeRange, intensityFilter, viewMode });
    
    // Simulate heatmap update based on selections
    const visualization = document.getElementById('heatmapVisualization');
    if (visualization) {
        // Update visualization based on selected filters
        updateVisualization(visualization, timeRange, intensityFilter, viewMode);
    }
}

function updateVisualization(container, timeRange, intensityFilter, viewMode) {
    // This would normally make an API call to get filtered data
    // For now, we'll simulate the update
    const boundary = document.getElementById('districtBoundary');
    if (boundary) {
        // Add visual feedback for the selected view mode
        boundary.className = 'district-boundary view-' + viewMode;
    }
}

function changeDistrict(district) {
    currentDistrict = district;
    window.location.href = '?district=' + encodeURIComponent(district);
}

function viewHighDensityAreas() {
    console.log('Viewing high density areas for', currentDistrict);
}

function optimizeProcessing() {
    console.log('Optimizing processing for', currentDistrict);
}

function allocateResources() {
    console.log('Allocating resources for', currentDistrict);
}

function investigateAnomalies() {
    console.log('Investigating anomalies for', currentDistrict);
}
</script>

<style>
/* Heatmaps & Cluster Analysis Styles */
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

.heatmap-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.heatmap-controls {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.control-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.control-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.heatmap-visualization {
    height: 400px;
    background: #f0f0f0;
    border-radius: 8px;
    position: relative;
    overflow: hidden;
}

.map-container {
    width: 100%;
    height: 100%;
    position: relative;
}

.map-background {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #e8f4f8 0%, #d1e7dd 100%);
    position: relative;
}

.district-boundary {
    position: absolute;
    top: 10%;
    left: 10%;
    width: 80%;
    height: 80%;
    border: 2px solid rgba(0, 123, 255, 0.3);
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.1);
}

.heat-point {
    position: absolute;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    opacity: 0.7;
    transition: all 0.3s ease;
    cursor: pointer;
}

.heat-point:hover {
    transform: scale(1.2);
    opacity: 1;
}

.heat-point.intensity-high {
    background: radial-gradient(circle, rgba(220, 53, 69, 0.8), rgba(220, 53, 69, 0.2));
    box-shadow: 0 0 20px rgba(220, 53, 69, 0.6);
}

.heat-point.intensity-medium {
    background: radial-gradient(circle, rgba(255, 193, 7, 0.8), rgba(255, 193, 7, 0.2));
    box-shadow: 0 0 15px rgba(255, 193, 7, 0.5);
}

.heat-point.intensity-low {
    background: radial-gradient(circle, rgba(40, 167, 69, 0.8), rgba(40, 167, 69, 0.2));
    box-shadow: 0 0 10px rgba(40, 167, 69, 0.4);
}

.heat-pulse {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 10px;
    height: 10px;
    border-radius: 50%;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
    }
    50% {
        transform: translate(-50%, -50%) scale(1.5);
        opacity: 0.5;
    }
    100% {
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
    }
}

.map-legend {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255, 255, 255, 0.9);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.legend-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.legend-items {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.legend-color {
    width: 20px;
    height: 12px;
    border-radius: 2px;
}

.legend-color.high {
    background: #dc3545;
}

.legend-color.medium {
    background: #ffc107;
}

.legend-color.low {
    background: #28a745;
}

.cluster-info {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 100%;
}

.cluster-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
    max-height: 400px;
    overflow-y: auto;
}

.cluster-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    transition: transform 0.3s ease;
}

.cluster-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
}

.cluster-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.cluster-name {
    font-weight: bold;
    color: #007bff;
}

.cluster-size {
    background: rgba(0, 123, 255, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    color: #007bff;
    font-weight: bold;
}

.cluster-metrics {
    display: grid;
    gap: 8px;
}

.metric-row {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.metric-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.metric-value {
    color: #212529;
    font-weight: bold;
}

.temporal-analysis {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.chart-container {
    background: white;
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
}

.temporal-summary {
    display: flex;
    justify-content: space-around;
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
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.hotspots-analysis {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.hotspots-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.hotspot-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    border-left: 4px solid #dc3545;
}

.hotspot-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.hotspot-icon {
    font-size: 1.5rem;
}

.hotspot-title {
    font-weight: bold;
    color: #dc3545;
}

.hotspot-details {
    display: grid;
    gap: 8px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.detail-label {
    font-weight: bold;
    color: #495057;
    font-size: 0.9rem;
}

.detail-value {
    color: #212529;
    font-weight: bold;
}

.insights-panel {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.insight-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: transform 0.3s ease;
}

.insight-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.insight-icon {
    font-size: 2rem;
    margin-bottom: 15px;
}

.insight-content {
    flex: 1;
}

.insight-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.insight-description {
    color: #6c757d;
    margin-bottom: 15px;
    line-height: 1.4;
}

.insight-action {
    margin-top: auto;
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
    .heatmap-controls {
        flex-direction: column;
        gap: 10px;
    }
    
    .control-group {
        flex-direction: row;
        align-items: center;
        gap: 10px;
    }
    
    .temporal-summary {
        flex-direction: column;
        gap: 10px;
    }
    
    .hotspots-grid {
        grid-template-columns: 1fr;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
    
    .cluster-list {
        max-height: 300px;
    }
}
</style>

<?php render_footer(); ?>
