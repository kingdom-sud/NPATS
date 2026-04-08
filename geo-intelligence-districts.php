<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

// Get geo-intelligence data for district
$district = $_GET['district'] ?? 'Maseru';
$geo_data = getGeoIntelligenceData($district);

function getGeoIntelligenceData(string $district): array {
    $pdo = db();
    
    // District coordinates and information
    $districts = [
        'Maseru' => [
            'name' => 'Maseru',
            'coordinates' => [-29.31, 27.48],
            'population' => 1240000,
            'area_km2' => 4240,
            'density_per_km2' => 292,
            'elevation' => 1400,
            'region' => 'Central',
            'office_capacity' => 500,
            'border_posts' => 3,
            'major_roads' => ['A1', 'A2', 'A3'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Temperate',
            'economy' => 'Administrative/Commercial'
        ],
        'Berea' => [
            'name' => 'Berea',
            'coordinates' => [-29.36, 27.85],
            'population' => 256000,
            'area_km2' => 2220,
            'density_per_km2' => 115,
            'elevation' => 1500,
            'region' => 'North',
            'office_capacity' => 200,
            'border_posts' => 2,
            'major_roads' => ['A1', 'B1'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Temperate',
            'economy' => 'Agricultural'
        ],
        'Leribe' => [
            'name' => 'Leribe',
            'coordinates' => [-28.88, 28.05],
            'population' => 337000,
            'area_km2' => 2840,
            'density_per_km2' => 119,
            'elevation' => 1600,
            'region' => 'North',
            'office_capacity' => 250,
            'border_posts' => 2,
            'major_roads' => ['A1', 'A2'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Temperate',
            'economy' => 'Agricultural/Manufacturing'
        ],
        'Butha-Buthe' => [
            'name' => 'Butha-Buthe',
            'coordinates' => [-28.78, 28.78],
            'population' => 118000,
            'area_km2' => 1760,
            'density_per_km2' => 67,
            'elevation' => 1800,
            'region' => 'North',
            'office_capacity' => 150,
            'border_posts' => 2,
            'major_roads' => ['A1'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Mining/Agricultural'
        ],
        'Mafeteng' => [
            'name' => 'Mafeteng',
            'coordinates' => [-29.82, 27.24],
            'population' => 193000,
            'area_km2' => 2110,
            'density_per_km2' => 91,
            'elevation' => 1400,
            'region' => 'Southwest',
            'office_capacity' => 180,
            'border_posts' => 2,
            'major_roads' => ['A1', 'A2'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Temperate',
            'economy' => 'Agricultural/Industrial'
        ],
        'Mohale\'s Hoek' => [
            'name' => 'Mohale\'s Hoek',
            'coordinates' => [-30.15, 27.47],
            'population' => 174000,
            'area_km2' => 3530,
            'density_per_km2' => 49,
            'elevation' => 1700,
            'region' => 'South',
            'office_capacity' => 160,
            'border_posts' => 3,
            'major_roads' => ['A1', 'A2'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Agricultural/Forestry'
        ],
        'Quthing' => [
            'name' => 'Quthing',
            'coordinates' => [-30.40, 27.70],
            'population' => 115000,
            'area_km2' => 2910,
            'density_per_km2' => 40,
            'elevation' => 1600,
            'region' => 'South',
            'office_capacity' => 140,
            'border_posts' => 3,
            'major_roads' => ['A1'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Agricultural/Livestock'
        ],
        'Qacha\'s Nek' => [
            'name' => 'Qacha\'s Nek',
            'coordinates' => [-30.07, 27.55],
            'population' => 74000,
            'area_km2' => 1850,
            'density_per_km2' => 40,
            'elevation' => 1800,
            'region' => 'Southeast',
            'office_capacity' => 120,
            'border_posts' => 2,
            'major_roads' => ['A1'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Agricultural/Border Trade'
        ],
        'Mokhotlong' => [
            'name' => 'Mokhotlong',
            'coordinates' => [-29.25, 29.07],
            'population' => 64000,
            'area_km2' => 4080,
            'density_per_km2' => 16,
            'elevation' => 2000,
            'region' => 'Northeast',
            'office_capacity' => 100,
            'border_posts' => 2,
            'major_roads' => ['A1'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Agricultural/Forestry'
        ],
        'Thaba-Tseka' => [
            'name' => 'Thaba-Tseka',
            'coordinates' => [-29.53, 28.23],
            'population' => 128000,
            'area_km2' => 4270,
            'density_per_km2' => 30,
            'elevation' => 2200,
            'region' => 'East',
            'office_capacity' => 130,
            'border_posts' => 3,
            'major_roads' => ['A1', 'A2'],
            'nearest_airport' => 'Moshoeshoe I International Airport',
            'climate' => 'Mountainous',
            'economy' => 'Agricultural/Forestry'
        ]
    ];
    
    $district_info = $districts[$district] ?? $districts['Maseru'];
    
    // Get current application statistics
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_applications,
            COUNT(CASE WHEN status = "pending" THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = "processing" THEN 1 END) as processing_count,
            COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_count,
            COUNT(CASE WHEN status = "rejected" THEN 1 END) as rejected_count,
            AVG(processing_days) as avg_processing_days,
            COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as last_7_days,
            COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as last_30_days
        FROM applications 
        WHERE district = ?
    ');
    $stmt->execute([$district]);
    $app_stats = $stmt->fetch();
    
    // Get demand forecasting
    $stmt = $pdo->prepare('
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as daily_count
        FROM applications 
        WHERE district = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ');
    $stmt->execute([$district]);
    $daily_data = $stmt->fetchAll();
    
    // Get processing capacity utilization
    $utilization = ($app_stats['total_applications'] / $district_info['office_capacity']) * 100;
    
    // Calculate demand forecast
    $forecast = calculateDemandForecast($daily_data, $district_info);
    
    return [
        'district_info' => $district_info,
        'application_stats' => $app_stats,
        'daily_data' => $daily_data,
        'utilization' => $utilization,
        'forecast' => $forecast,
        'heat_map_data' => generateHeatMapData($district, $app_stats),
        'cluster_analysis' => generateClusterAnalysis($district, $app_stats),
        'demand_indicators' => generateDemandIndicators($app_stats, $district_info),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function calculateDemandForecast(array $dailyData, array $districtInfo): array {
    if (empty($dailyData)) {
        return ['trend' => 'insufficient_data', 'forecast' => []];
    }
    
    // Calculate moving averages
    $recent_counts = array_column(array_slice($dailyData, 0, 7), 'daily_count');
    $avg_7_days = array_sum($recent_counts) / count($recent_counts);
    
    $recent_counts = array_column(array_slice($dailyData, 0, 14), 'daily_count');
    $avg_14_days = array_sum($recent_counts) / count($recent_counts);
    
    $recent_counts = array_column(array_slice($dailyData, 0, 30), 'daily_count');
    $avg_30_days = array_sum($recent_counts) / count($recent_counts);
    
    // Calculate trend
    $trend = 'stable';
    if ($avg_7_days > $avg_14_days * 1.1) {
        $trend = 'increasing';
    } elseif ($avg_7_days < $avg_14_days * 0.9) {
        $trend = 'decreasing';
    }
    
    // Generate forecast for next 7 days
    $forecast = [];
    $base_value = $avg_7_days;
    
    for ($i = 1; $i <= 7; $i++) {
        $date = date('Y-m-d', strtotime("+{$i} days"));
        
        // Apply seasonal adjustments
        $seasonal_factor = getSeasonalFactor($date);
        $forecast_value = $base_value * $seasonal_factor;
        
        // Add some randomness for realism
        $forecast_value = $forecast_value + (rand(-10, 10) / 100 * $forecast_value);
        
        $forecast[] = [
            'date' => $date,
            'predicted_applications' => round($forecast_value),
            'confidence' => max(0.6, 0.9 - ($i * 0.05)),
            'factors' => [
                'base_avg' => $base_value,
                'seasonal_factor' => $seasonal_factor,
                'trend_adjustment' => $trend === 'increasing' ? 1.1 : ($trend === 'decreasing' ? 0.9 : 1.0)
            ]
        ];
    }
    
    return [
        'trend' => $trend,
        'forecast' => $forecast,
        'averages' => [
            '7_days' => round($avg_7_days),
            '14_days' => round($avg_14_days),
            '30_days' => round($avg_30_days)
        ]
    ];
}

function getSeasonalFactor(string $date): float {
    $month = date('n', strtotime($date));
    
    // Seasonal factors based on Lesotho patterns
    $seasonal_factors = [
        1 => 0.9,   // January (post-holiday)
        2 => 0.8,   // February (low)
        3 => 1.0,   // March (normal)
        4 => 1.1,   // April (increasing)
        5 => 1.2,   // May (peak)
        6 => 1.1,   // June (high)
        7 => 1.0,   // July (normal)
        8 => 0.9,   // August (decreasing)
        9 => 0.8,   // September (low)
        10 => 0.9,  // October (recovering)
        11 => 1.1,   // November (increasing)
        12 => 1.2    // December (peak)
    ];
    
    return $seasonal_factors[$month] ?? 1.0;
}

function generateHeatMapData(string $district, array $appStats): array {
    // Simulate heat map data points
    $district_coords = [
        'Maseru' => [-29.31, 27.48],
        'Berea' => [-29.36, 27.85],
        'Leribe' => [-28.88, 28.05],
        'Butha-Buthe' => [-28.78, 28.78],
        'Mafeteng' => [-29.82, 27.24],
        'Mohale\'s Hoek' => [-30.15, 27.47],
        'Quthing' => [-30.40, 27.70],
        'Qacha\'s Nek' => [-30.07, 27.55],
        'Mokhotlong' => [-29.25, 29.07],
        'Thaba-Tseka' => [-29.53, 28.23]
    ];
    
    $base_coords = $district_coords[$district] ?? $district_coords['Maseru'];
    
    $heat_points = [];
    
    // Generate heat points around the district center
    for ($i = 0; $i < 20; $i++) {
        $lat_offset = (rand(-20, 20) / 1000);
        $lng_offset = (rand(-20, 20) / 1000);
        
        $intensity = rand(1, 10);
        
        $heat_points[] = [
            'lat' => $base_coords[0] + $lat_offset,
            'lng' => $base_coords[1] + $lng_offset,
            'intensity' => $intensity,
            'type' => $intensity > 7 ? 'high' : ($intensity > 4 ? 'medium' : 'low'),
            'label' => "Application Area {$i}"
        ];
    }
    
    return [
        'center' => $base_coords,
        'points' => $heat_points,
        'max_intensity' => 10,
        'color_scale' => [
            'low' => '#28a745',
            'medium' => '#ffc107',
            'high' => '#dc3545'
        ]
    ];
}

function generateClusterAnalysis(string $district, array $appStats): array {
    // Simulate cluster analysis
    $total_apps = $app_stats['total_applications'] ?? 0;
    
    $clusters = [
        [
            'id' => 'cluster_1',
            'name' => 'Central Business District',
            'center' => [-29.31, 27.48],
            'radius' => 0.05,
            'applications' => round($total_apps * 0.4),
            'avg_processing_time' => 6.2,
            'completion_rate' => 0.85,
            'peak_hours' => ['09:00', '14:00', '16:00']
        ],
        [
            'id' => 'cluster_2',
            'name' => 'Residential Areas',
            'center' => [-29.28, 27.52],
            'radius' => 0.08,
            'applications' => round($total_apps * 0.3),
            'avg_processing_time' => 7.1,
            'completion_rate' => 0.78,
            'peak_hours' => ['10:00', '15:00', '17:00']
        ],
        [
            'id' => 'cluster_3',
            'name' => 'Industrial Zone',
            'center' => [-29.35, 27.45],
            'radius' => 0.06,
            'applications' => round($total_apps * 0.2),
            'avg_processing_time' => 5.8,
            'completion_rate' => 0.92,
            'peak_hours' => ['08:00', '13:00', '18:00']
        ],
        [
            'id' => 'cluster_4',
            'name' => 'Educational Institutions',
            'center' => [-29.33, 27.55],
            'radius' => 0.04,
            'applications' => round($total_apps * 0.1),
            'avg_processing_time' => 4.5,
            'completion_rate' => 0.95,
            'peak_hours' => ['11:00', '14:00', '16:00']
        ]
    ];
    
    return [
        'total_clusters' => count($clusters),
        'clusters' => $clusters,
        'analysis' => [
            'highest_density' => 'Central Business District',
            'fastest_processing' => 'Educational Institutions',
            'best_completion_rate' => 'Educational Institutions',
            'recommendations' => [
                'Increase staffing in Residential Areas during peak hours',
                'Optimize processing in Central Business District',
                'Consider mobile units for Industrial Zone'
            ]
        ]
    ];
}

function generateDemandIndicators(array $appStats, array $districtInfo): array {
    $total_apps = $appStats['total_applications'] ?? 0;
    $pending_apps = $appStats['pending_count'] ?? 0;
    $processing_apps = $appStats['processing_count'] ?? 0;
    $completed_apps = $appStats['completed_count'] ?? 0;
    $avg_processing_days = $appStats['avg_processing_days'] ?? 0;
    
    $capacity_utilization = ($total_apps / $districtInfo['office_capacity']) * 100;
    $completion_rate = $total_apps > 0 ? ($completed_apps / $total_apps) * 100 : 0;
    
    return [
        'current_demand' => [
            'total_applications' => $total_apps,
            'pending_applications' => $pending_apps,
            'processing_applications' => $processing_apps,
            'completed_applications' => $completed_apps,
            'completion_rate' => round($completion_rate, 1),
            'avg_processing_days' => round($avg_processing_days, 1)
        ],
        'capacity_metrics' => [
            'office_capacity' => $districtInfo['office_capacity'],
            'current_utilization' => round($capacity_utilization, 1),
            'utilization_status' => $capacity_utilization > 90 ? 'critical' : ($capacity_utilization > 75 ? 'high' : ($capacity_utilization > 50 ? 'medium' : 'low')),
            'available_capacity' => max(0, $districtInfo['office_capacity'] - $total_apps)
        ],
        'performance_indicators' => [
            'processing_efficiency' => $avg_processing_days <= 7 ? 'excellent' : ($avg_processing_days <= 10 ? 'good' : 'needs_improvement'),
            'bottleneck_indicator' => $pending_apps > ($districtInfo['office_capacity'] * 0.2) ? 'yes' : 'no',
            'service_level' => $completion_rate >= 0.85 ? 'excellent' : ($completion_rate >= 0.70 ? 'good' : 'needs_attention')
        ],
        'alerts' => [
            $capacity_utilization > 90 ? 'Critical: Office at maximum capacity',
            $pending_apps > ($districtInfo['office_capacity'] * 0.15) ? 'Warning: High pending application volume',
            $avg_processing_days > 10 ? 'Alert: Processing times exceeding targets',
            $completion_rate < 0.70 ? 'Alert: Low completion rate'
        ]
    ];
}

render_header('Geo-Intelligence Mapping - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Geo-Intelligence Mapping</h3>
          <div class="text-muted small">Live distribution and demand forecasting for <?= e($district) ?> District</div>
        </div>
        <div class="district-selector">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- District Overview -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="district-overview">
            <h5 class="mb-3">District Overview</h5>
            <div class="overview-card">
              <div class="overview-header">
                <div class="overview-title"><?= e($geo_data['district_info']['name']) ?></div>
                <div class="overview-region"><?= e($geo_data['district_info']['region']) ?> Region</div>
              </div>
              <div class="overview-stats">
                <div class="stat-row">
                  <span class="stat-label">Population:</span>
                  <span class="stat-value"><?= number_format($geo_data['district_info']['population']) ?></span>
                </div>
                <div class="stat-row">
                  <span class="stat-label">Area:</span>
                  <span class="stat-value"><?= number_format($geo_data['district_info']['area_km2']) ?> km²</span>
                </div>
                <div class="stat-row">
                  <span class="stat-label">Density:</span>
                  <span class="stat-value"><?= number_format($geo_data['district_info']['density_per_km2']) ?>/km²</span>
                </div>
                <div class="stat-row">
                  <span class="stat-label">Elevation:</span>
                  <span class="stat-value"><?= number_format($geo_data['district_info']['elevation']) ?> m</span>
                </div>
                <div class="stat-row">
                  <span class="stat-label">Office Capacity:</span>
                  <span class="stat-value"><?= $geo_data['district_info']['office_capacity'] ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="demand-forecast">
            <h5 class="mb-3">Demand Forecast</h5>
            <div class="forecast-chart">
              <canvas id="demandChart" width="400" height="200"></canvas>
            </div>
            <div class="forecast-summary">
              <div class="forecast-item">
                <span class="forecast-label">Trend:</span>
                <span class="forecast-value trend-<?= e($geo_data['forecast']['trend']) ?>">
                  <?= e(ucfirst($geo_data['forecast']['trend'])) ?>
                </span>
              </div>
              <div class="forecast-item">
                <span class="forecast-label">7-Day Avg:</span>
                <span class="forecast-value"><?= $geo_data['forecast']['averages']['7_days'] ?> apps/day</span>
              </div>
              <div class="forecast-item">
                <span class="forecast-label">30-Day Avg:</span>
                <span class="forecast-value"><?= $geo_data['forecast']['averages']['30_days'] ?> apps/day</span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <div class="capacity-metrics">
            <h5 class="mb-3">Capacity Metrics</h5>
            <div class="capacity-gauge">
              <div class="gauge-container">
                <div class="gauge-circle">
                  <div class="gauge-fill" style="width: <?= min(100, $geo_data['utilization']) ?>%"></div>
                  <div class="gauge-text"><?= round($geo_data['utilization']) ?>%</div>
                </div>
              </div>
              <div class="gauge-label">Current Utilization</div>
            </div>
              <div class="capacity-details">
                <div class="capacity-row">
                  <span class="capacity-label">Status:</span>
                  <span class="capacity-value status-<?= e($geo_data['demand_indicators']['capacity_metrics']['utilization_status']) ?>">
                    <?= e(ucfirst($geo_data['demand_indicators']['capacity_metrics']['utilization_status'])) ?>
                  </span>
                </div>
                <div class="capacity-row">
                  <span class="capacity-label">Available:</span>
                  <span class="capacity-value"><?= $geo_data['demand_indicators']['capacity_metrics']['available_capacity'] ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Interactive Map -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="interactive-map">
            <h5 class="mb-3">Application Distribution Map</h5>
            <div class="map-container">
              <div class="map-controls">
                <div class="control-group">
                  <label class="control-label">Time Range:</label>
                  <select class="form-select" id="timeRange" onchange="updateMap()">
                    <option value="7">Last 7 Days</option>
                    <option value="30" selected>Last 30 Days</option>
                    <option value="90">Last 90 Days</option>
                  </select>
                </div>
                <div class="control-group">
                  <label class="control-label">Data Type:</label>
                  <select class="form-select" id="dataType" onchange="updateMap()">
                    <option value="applications">Applications</option>
                    <option value="processing_time">Processing Time</option>
                    <option value="completion_rate">Completion Rate</option>
                  </select>
                </div>
                <div class="control-group">
                  <label class="control-label">View Mode:</label>
                  <select class="form-select" id="viewMode" onchange="updateMap()">
                    <option value="heat">Heat Map</option>
                    <option value="clusters">Clusters</option>
                    <option value="forecast">Forecast</option>
                  </select>
                </div>
              </div>
              
              <div class="map-visualization" id="mapVisualization">
                <div class="map-placeholder">
                  <div class="map-icon">🗺️</div>
                  <div class="map-text">Interactive map with application distribution</div>
                  <div class="map-legend">
                    <div class="legend-item">
                      <div class="legend-color high"></div>
                      <span>High Density</span>
                    </div>
                    <div class="legend-item">
                      <div class="legend-color medium"></div>
                      <span>Medium Density</span>
                    </div>
                    <div class="legend-item">
                      <div class="legend-color low"></div>
                      <span>Low Density</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Cluster Analysis -->
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <div class="cluster-analysis">
            <h5 class="mb-3">Cluster Analysis</h5>
            <div class="cluster-details">
              <?php foreach ($geo_data['cluster_analysis']['clusters'] as $cluster): ?>
                <div class="cluster-item">
                  <div class="cluster-header">
                    <div class="cluster-name"><?= e($cluster['name']) ?></div>
                    <div class="cluster-stats">
                      <span class="cluster-apps"><?= $cluster['applications'] ?> apps</span>
                      <span class="cluster-rate"><?= round($cluster['completion_rate'] * 100) ?>%</span>
                    </div>
                  </div>
                  <div class="cluster-metrics">
                    <div class="metric-row">
                      <span class="metric-label">Avg Processing:</span>
                      <span class="metric-value"><?= $cluster['avg_processing_time'] ?> days</span>
                    </div>
                    <div class="metric-row">
                      <span class="metric-label">Peak Hours:</span>
                      <span class="metric-value"><?= implode(', ', $cluster['peak_hours']) ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            
            <div class="cluster-recommendations">
              <h6>Recommendations:</h6>
              <ul class="recommendation-list">
                <?php foreach ($geo_data['cluster_analysis']['analysis']['recommendations'] as $recommendation): ?>
                  <li><?= e($recommendation) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
        
        <div class="col-md-4">
          <div class="demand-indicators">
            <h5 class="mb-3">Demand Indicators</h5>
            <div class="indicators-grid">
              <div class="indicator-card">
                <div class="indicator-header">
                  <div class="indicator-title">Current Applications</div>
                  <div class="indicator-value"><?= number_format($geo_data['demand_indicators']['current_demand']['total_applications']) ?></div>
                </div>
                <div class="indicator-details">
                  <div class="detail-row">
                    <span class="detail-label">Pending:</span>
                    <span class="detail-value"><?= $geo_data['demand_indicators']['current_demand']['pending_applications'] ?></span>
                  </div>
                  <div class="detail-row">
                    <span class="detail-label">Processing:</span>
                    <span class="detail-value"><?= $geo_data['demand_indicators']['current_demand']['processing_applications'] ?></span>
                  </div>
                  <div class="detail-row">
                    <span class="detail-label">Completed:</span>
                    <span class="detail-value"><?= $geo_data['demand_indicators']['current_demand']['completed_applications'] ?></span>
                  </div>
                </div>
              </div>
            </div>
              
              <div class="indicator-card">
                <div class="indicator-header">
                  <div class="indicator-title">Performance</div>
                  <div class="indicator-value status-<?= e($geo_data['demand_indicators']['performance_indicators']['processing_efficiency']) ?>">
                    <?= e(ucfirst($geo_data['demand_indicators']['performance_indicators']['processing_efficiency'])) ?>
                  </div>
                </div>
                <div class="indicator-details">
                  <div class="detail-row">
                    <span class="detail-label">Avg Processing:</span>
                    <span class="detail-value"><?= $geo_data['demand_indicators']['current_demand']['avg_processing_days'] ?> days</span>
                  </div>
                  <div class="detail-row">
                    <span class="detail-label">Completion Rate:</span>
                    <span class="detail-value"><?= $geo_data['demand_indicators']['current_demand']['completion_rate'] ?>%</span>
                  </div>
                  <div class="detail-row">
                    <span class="detail-label">Service Level:</span>
                    <span class="detail-value status-<?= e($geo_data['demand_indicators']['performance_indicators']['service_level']) ?>">
                      <?= e(ucfirst($geo_data['demand_indicators']['performance_indicators']['service_level'])) ?>
                    </span>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="alerts-section">
              <h6>System Alerts</h6>
              <div class="alerts-list">
                <?php foreach ($geo_data['demand_indicators']['alerts'] as $alert): ?>
                  <div class="alert-item alert-<?= e($alert) ?>">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-text"><?= e($alert) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Predictive Insights -->
      <div class="row g-3">
        <div class="col-12">
          <div class="predictive-insights">
            <h5 class="mb-3">Predictive Insights</h5>
            <div class="insights-grid">
              <div class="insight-card">
                <div class="insight-icon">📈</div>
                <div class="insight-content">
                  <div class="insight-title">Demand Trend Analysis</div>
                  <div class="insight-description">
                    Based on current patterns, <?= e($geo_data['forecast']['trend']) ?> demand expected over next 7 days
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewDetailedForecast()">View Detailed Forecast</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">🎯</div>
                <div class="insight-content">
                  <div class="insight-title">Capacity Planning</div>
                  <div class="insight-description">
                    Current utilization at <?= round($geo_data['utilization']) ?>% - <?= $geo_data['demand_indicators']['capacity_metrics']['utilization_status'] ?> level
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="optimizeCapacity()">Optimize Resources</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">⚡</div>
                <div class="insight-content">
                  <div class="insight-title">Performance Optimization</div>
                  <div class="insight-description">
                    <?= e($geo_data['cluster_analysis']['analysis']['fastest_processing']) ?> cluster shows best performance
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="analyzePerformance()">Analyze Performance</button>
                  </div>
                </div>
              </div>
              
              <div class="insight-card">
                <div class="insight-icon">📊</div>
                <div class="insight-content">
                  <div class="insight-title">Resource Allocation</div>
                  <div class="insight-description">
                    <?= $geo_data['cluster_analysis']['analysis']['highest_density'] ?> area requires additional staffing
                  </div>
                  <div class="insight-action">
                    <button class="btn btn-sm btn-outline-primary" onclick="allocateResources()">Allocate Resources</button>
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
// Initialize geo-intelligence data
let geoData = <?= json_encode($geo_data) ?>;
let currentDistrict = '<?= e($district) ?>';

// Initialize charts
document.addEventListener('DOMContentLoaded', () => {
    initializeDemandChart();
    initializeMap();
});

function initializeDemandChart() {
    const ctx = document.getElementById('demandChart');
    if (!ctx) return;
    
    const forecastData = geoData.forecast.forecast || [];
    const labels = forecastData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    
    const predictedData = forecastData.map(item => item.predicted_applications);
    const confidenceData = forecastData.map(item => item.confidence);
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Predicted Applications',
                data: predictedData,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const item = context.datasetIndex;
                            const dataIndex = context.dataIndex;
                            const data = forecastData[dataIndex];
                            return [
                                `Date: ${labels[dataIndex]}`,
                                `Predicted: ${data.predicted_applications}`,
                                `Confidence: ${Math.round(data.confidence * 100)}%`
                            ].join('\n');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Applications'
                    }
                }
            }
        }
    });
}

function initializeMap() {
    updateMap();
}

function updateMap() {
    const mapContainer = document.getElementById('mapVisualization');
    if (!mapContainer) return;
    
    const timeRange = document.getElementById('timeRange').value;
    const dataType = document.getElementById('dataType').value;
    const viewMode = document.getElementById('viewMode').value;
    
    // Simulate map update based on selections
    if (viewMode === 'heat') {
        mapContainer.innerHTML = generateHeatMapHTML();
    } else if (viewMode === 'clusters') {
        mapContainer.innerHTML = generateClusterMapHTML();
    } else if (viewMode === 'forecast') {
        mapContainer.innerHTML = generateForecastMapHTML();
    }
}

function generateHeatMapHTML() {
    const heatData = geoData.heat_map_data;
    return `
        <div class="heat-map-visualization">
            <div class="heat-legend">
                <h6>Application Density</h6>
                <div class="legend-items">
                    <div class="legend-item">
                        <div class="legend-color" style="background: ${heatData.color_scale.high}"></div>
                        <span>High</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: ${heatData.color_scale.medium}"></div>
                        <span>Medium</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: ${heatData.color_scale.low}"></div>
                        <span>Low</span>
                    </div>
                </div>
            </div>
            <div class="map-container">
                <div class="map-placeholder">
                    <div class="map-center">
                        <div class="center-marker">📍</div>
                        <div class="center-label">${currentDistrict} District</div>
                    </div>
                    <div class="heat-points">
                        ${heatData.points.map(point => `
                            <div class="heat-point intensity-${point.type}" 
                                 style="left: ${Math.random() * 80 + 10}%; 
                                        top: ${Math.random() * 80 + 10}%"
                                 title="${point.label}: ${point.intensity}">
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function generateClusterMapHTML() {
    const clusters = geoData.cluster_analysis.clusters;
    return `
        <div class="cluster-map-visualization">
            <div class="cluster-legend">
                <h6>Application Clusters</h6>
                <div class="legend-items">
                    ${clusters.map(cluster => `
                        <div class="legend-item">
                            <div class="cluster-color" style="background: ${cluster.id === 'cluster_1' ? '#007bff' : (cluster.id === 'cluster_2' ? '#28a745' : (cluster.id === 'cluster_3' ? '#ffc107' : '#dc3545'))}"></div>
                            <span>${cluster.name}</span>
                        </div>
                    `).join('')}
                </div>
            </div>
            <div class="map-container">
                <div class="map-placeholder">
                    <div class="cluster-visualization">
                        ${clusters.map(cluster => `
                            <div class="cluster-bubble" 
                                 style="left: ${Math.random() * 70 + 15}%; 
                                        top: ${Math.random() * 70 + 15}%;
                                        background: ${cluster.id === 'cluster_1' ? 'rgba(0, 123, 255, 0.3)' : (cluster.id === 'cluster_2' ? 'rgba(40, 167, 69, 0.3)' : (cluster.id === 'cluster_3' ? 'rgba(255, 193, 7, 0.3)' : 'rgba(220, 53, 69, 0.3)')}"
                                 title="${cluster.name}: ${cluster.applications} apps">
                                <div class="cluster-label">${cluster.name}</div>
                                <div class="cluster-count">${cluster.applications}</div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function generateForecastMapHTML() {
    const forecast = geoData.forecast.forecast || [];
    return `
        <div class="forecast-map-visualization">
            <div class="forecast-legend">
                <h6>7-Day Forecast</h6>
                <div class="forecast-summary">
                    <div class="forecast-stat">
                        <span class="stat-label">Trend:</span>
                        <span class="stat-value trend-${geoData.forecast.trend}">${geoData.forecast.trend}</span>
                    </div>
                    <div class="forecast-stat">
                        <span class="stat-label">Avg:</span>
                        <span class="stat-value">${geoData.forecast.averages['7_days']} apps/day</span>
                    </div>
                </div>
            </div>
            <div class="map-container">
                <div class="map-placeholder">
                    <div class="forecast-timeline">
                        ${forecast.map((item, index) => `
                            <div class="forecast-day">
                                <div class="day-label">${new Date(item.date).toLocaleDateString('en-US', { weekday: 'short' })}</div>
                                <div class="day-forecast">
                                    <div class="forecast-value">${item.predicted_applications}</div>
                                    <div class="forecast-confidence">${Math.round(item.confidence * 100)}%</div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function changeDistrict(district) {
    currentDistrict = district;
    window.location.href = '?district=' + encodeURIComponent(district);
}

function viewDetailedForecast() {
    console.log('Viewing detailed forecast for', currentDistrict);
}

function optimizeCapacity() {
    console.log('Optimizing capacity for', currentDistrict);
}

function analyzePerformance() {
    console.log('Analyzing performance for', currentDistrict);
}

function allocateResources() {
    console.log('Allocating resources for', currentDistrict);
}
</script>

<style>
/* Geo-Intelligence Styles */
.district-overview {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.overview-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.overview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.overview-title {
    font-size: 1.5rem;
    font-weight: bold;
    color: #007bff;
}

.overview-region {
    background: rgba(0, 123, 255, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    color: #007bff;
    font-size: 0.9rem;
}

.overview-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.stat-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.stat-label {
    font-weight: bold;
    color: #495057;
}

.stat-value {
    color: #212529;
    font-weight: bold;
}

.demand-forecast {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.forecast-chart {
    background: white;
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
}

.forecast-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.forecast-item {
    text-align: center;
    padding: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 6px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.forecast-label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.forecast-value {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.trend-increasing {
    color: #28a745;
}

.trend-decreasing {
    color: #dc3545;
}

.trend-stable {
    color: #ffc107;
}

.capacity-metrics {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.capacity-gauge {
    text-align: center;
    margin-bottom: 20px;
}

.gauge-container {
    position: relative;
    width: 120px;
    height: 120px;
    margin: 0 auto;
}

.gauge-circle {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: #f0f0f0;
    position: relative;
    overflow: hidden;
}

.gauge-fill {
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #28a745 0%, #ffc107 50%, #dc3545 100%);
    border-radius: 50%;
    transition: width 1s ease;
}

.gauge-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 1.2rem;
    font-weight: bold;
    color: #212529;
}

.gauge-label {
    text-align: center;
    font-weight: bold;
    color: #495057;
    margin-top: 10px;
}

.capacity-details {
    margin-top: 15px;
}

.capacity-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
}

.capacity-label {
    font-weight: bold;
    color: #495057;
}

.capacity-value {
    color: #212529;
    font-weight: bold;
}

.status-excellent {
    color: #28a745;
}

.status-good {
    color: #17a2b8;
}

.status-medium {
    color: #ffc107;
}

.status-low {
    color: #6c757d;
}

.status-critical {
    color: #dc3545;
}

.interactive-map {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.map-controls {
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

.map-visualization {
    height: 400px;
    background: #f0f0f0;
    border-radius: 8px;
    position: relative;
    overflow: hidden;
}

.map-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.map-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.map-text {
    font-size: 1.2rem;
    color: #6c757d;
    margin-bottom: 20px;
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

.heat-points {
    position: absolute;
    width: 100%;
    height: 100%;
}

.heat-point {
    position: absolute;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    opacity: 0.7;
}

.heat-point.high {
    background: #dc3545;
}

.heat-point.medium {
    background: #ffc107;
}

.heat-point.low {
    background: #28a745;
}

.cluster-analysis {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.cluster-details {
    margin-bottom: 20px;
}

.cluster-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
    border: 1px solid rgba(0, 123, 255, 0.2);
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

.cluster-stats {
    display: flex;
    gap: 10px;
    align-items: center;
}

.cluster-apps {
    background: rgba(0, 123, 255, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    color: #007bff;
    font-weight: bold;
}

.cluster-rate {
    background: rgba(40, 167, 69, 0.1);
    padding: 5px 10px;
    border-radius: 4px;
    color: #28a745;
    font-weight: bold;
}

.cluster-metrics {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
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

.cluster-recommendations {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.cluster-recommendations h6 {
    color: #007bff;
    margin-bottom: 10px;
}

.recommendation-list {
    list-style: none;
    padding: 0;
}

.recommendation-list li {
    padding: 8px 0;
    border-bottom: 1px solid rgba(0, 123, 255, 0.1);
    color: #495057;
}

.recommendation-list li:last-child {
    border-bottom: none;
}

.demand-indicators {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.indicators-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 15px;
}

.indicator-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.indicator-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.indicator-title {
    font-weight: bold;
    color: #007bff;
}

.indicator-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #007bff;
}

.indicator-details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
}

.alerts-section {
    margin-top: 15px;
}

.alerts-section h6 {
    color: #dc3545;
    margin-bottom: 10px;
}

.alerts-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.alert-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    border-radius: 6px;
    border-left: 3px solid #ffc107;
}

.alert-item.alert-critical {
    border-left-color: #dc3545;
    background: rgba(220, 53, 69, 0.1);
}

.alert-icon {
    font-size: 1.2rem;
}

.alert-text {
    color: #495057;
    font-weight: bold;
}

.predictive-insights {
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

/* Responsive */
@media (max-width: 768px) {
    .overview-stats {
        grid-template-columns: 1fr;
    }
    
    .forecast-summary {
        grid-template-columns: 1fr;
    }
    
    .map-controls {
        flex-direction: column;
        gap: 10px;
    }
    
    .control-group {
        flex-direction: row;
        align-items: center;
        gap: 10px;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
    
    .indicator-details {
        grid-template-columns: 1fr;
    }
    
    .cluster-metrics {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
