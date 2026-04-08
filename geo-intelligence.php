<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

render_header('Geo-Intelligence Map');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-12">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Geo-Intelligence Map</h3>
          <div class="text-muted small">Real-time application distribution and demand forecasting</div>
        </div>
      </div>

      <div class="geo-map-container">
        <div class="map-controls">
          <h5 class="mb-3">Map Controls</h5>
          <div class="d-grid gap-2">
            <div class="control-group">
              <label class="form-label">Region</label>
              <select class="form-select" id="regionFilter">
                <option value="all">All Regions</option>
                <option value="accra">Accra</option>
                <option value="ashanti">Ashanti</option>
                <option value="brong-ahafo">Brong Ahafo</option>
                <option value="central">Central</option>
                <option value="eastern">Eastern</option>
                <option value="greater-accra">Greater Accra</option>
                <option value="northern">Northern</option>
                <option value="upper-east">Upper East</option>
                <option value="upper-west">Upper West</option>
                <option value="volta">Volta</option>
                <option value="western">Western</option>
              </select>
            </div>
            <div class="control-group">
              <label class="form-label">Time Period</label>
              <select class="form-select" id="timeFilter">
                <option value="today">Today</option>
                <option value="week">This Week</option>
                <option value="month">This Month</option>
                <option value="quarter">This Quarter</option>
                <option value="year">This Year</option>
              </select>
            </div>
            <div class="control-group">
              <label class="form-label">View Mode</label>
              <select class="form-select" id="viewMode">
                <option value="applications">Applications</option>
                <option value="processing">Processing Load</option>
                <option value="offices">Office Locations</option>
                <option value="demand">Demand Heatmap</option>
                <option value="efficiency">Efficiency Analysis</option>
              </select>
            </div>
          </div>
        </div>

        <div class="map-visualization" id="geoMap">
          <!-- Interactive map will be rendered here by JavaScript -->
        </div>

        <div class="map-legend">
          <h5 class="mb-3">Legend</h5>
          <div class="legend-items">
            <div class="legend-item">
              <div class="legend-color high-demand"></div>
              <div class="legend-label">High Demand (>50 applications)</div>
            </div>
            <div class="legend-item">
              <div class="legend-color medium-demand"></div>
              <div class="legend-label">Medium Demand (20-50 applications)</div>
            </div>
            <div class="legend-item">
              <div class="legend-color low-demand"></div>
              <div class="legend-label">Low Demand (<20 applications)</div>
            </div>
            <div class="legend-item">
              <div class="legend-color office"></div>
              <div class="legend-label">Passport Office</div>
            </div>
            <div class="legend-item">
              <div class="legend-color processing-center"></div>
              <div class="legend-label">Processing Center</div>
            </div>
          </div>
        </div>

        <div class="geo-stats">
          <h5 class="mb-3">Regional Statistics</h5>
          <div class="row g-3">
            <div class="col-md-3">
              <div class="stat-card">
                <div class="stat-value">1,247</div>
                <div class="stat-label">Total Applications</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="stat-card">
                <div class="stat-value">892</div>
                <div class="stat-label">In Processing</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="stat-card">
                <div class="stat-value">234</div>
                <div class="stat-label">Ready for Collection</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="stat-card">
                <div class="stat-value">7.2 days</div>
                <div class="stat-label">Avg. Processing Time</div>
              </div>
            </div>
          </div>
        </div>

        <div class="demand-forecast">
          <h5 class="mb-3">Demand Forecasting</h5>
          <div class="forecast-container">
            <div class="forecast-item">
              <div class="forecast-period">Next Month</div>
              <div class="forecast-prediction">
                <div class="prediction-value">↑ 12%</div>
                <div class="prediction-label">Expected increase</div>
              </div>
            </div>
            <div class="forecast-item">
              <div class="forecast-period">Next Quarter</div>
              <div class="forecast-prediction">
                <div class="prediction-value">↑ 8%</div>
                <div class="prediction-label">Expected increase</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Simulated geo-intelligence data
const geoData = {
    regions: {
        accra: { center: [5.6037, -0.1860], applications: 342, processing: 287, offices: 3 },
        ashanti: { center: [6.6881, -1.6244], applications: 156, processing: 134, offices: 2 },
        brong_ahafo: { center: [7.9463, -1.0236], applications: 89, processing: 76, offices: 1 },
        central: { center: [7.9463, -1.0236], applications: 234, processing: 198, offices: 2 },
        eastern: { center: [0.4729, -1.4747], applications: 456, processing: 389, offices: 4 },
        greater_accra: { center: [5.6037, -0.1860], applications: 123, processing: 98, offices: 1 },
        northern: { center: [9.4055, -0.8398], applications: 267, processing: 234, offices: 3 },
        upper_east: { center: [6.6881, -1.6244], applications: 345, processing: 298, offices: 2 },
        upper_west: { center: [2.2794, -0.6244], applications: 189, processing: 167, offices: 2 },
        volta: { center: [5.6037, -0.1860], applications: 78, processing: 65, offices: 1 },
        western: { center: [2.2794, -0.6244], applications: 456, processing: 389, offices: 4 }
    },
    offices: [
        { id: 1, name: 'Accra Main Office', region: 'accra', lat: 5.6037, lng: -0.1860, capacity: 150 },
        { id: 2, name: 'Ashanti Regional Office', region: 'ashanti', lat: 6.6881, lng: -1.6244, capacity: 100 },
        { id: 3, name: 'Brong Ahafo Office', region: 'brong_ahafo', lat: 7.9463, lng: -1.0236, capacity: 80 },
        { id: 4, name: 'Central Regional Hub', region: 'central', lat: 7.9463, lng: -1.0236, capacity: 200 },
        { id: 5, name: 'Eastern Regional Office', region: 'eastern', lat: 0.4729, lng: -1.4747, capacity: 120 },
        { id: 6, name: 'Northern Regional Office', region: 'northern', lat: 9.4055, lng: -0.8398, capacity: 90 },
        { id: 7, name: 'Upper East Regional Office', region: 'upper_east', lat: 6.6881, lng: -1.6244, capacity: 110 },
        { id: 8, name: 'Upper West Regional Office', region: 'upper_west', lat: 2.2794, lng: -0.6244, capacity: 130 },
        { id: 9, name: 'Volta Regional Office', region: 'volta', lat: 5.6037, lng: -0.1860, capacity: 85 },
        { id: 10, name: 'Western Regional Office', region: 'western', lat: 2.2794, lng: -0.6244, capacity: 140 }
    ]
};

// Initialize map
document.addEventListener('DOMContentLoaded', () => {
    initializeGeoMap();
});

function initializeGeoMap() {
    const mapContainer = document.getElementById('geoMap');
    if (!mapContainer) return;
    
    // Create simple interactive map
    mapContainer.innerHTML = `
        <div class="map-base">
            <div class="map-title">NPATS Geo-Intelligence Map</div>
            <div class="map-subtitle">Real-time application distribution and demand forecasting</div>
            
            <div class="offices-layer">
                ${geoData.offices.map(office => `
                    <div class="office-marker" data-office-id="${office.id}" style="left: ${getRandomPosition(80)}%; top: ${getRandomPosition(80)}%;">
                        <div class="office-icon">🏢</div>
                    </div>
                `).join('')}
            </div>
            
            <div class="regions-layer">
                ${Object.entries(geoData.regions).map(([region, data]) => `
                    <div class="region-overlay" data-region="${region}" style="opacity: 0.3;">
                        <div class="region-heat" style="background: rgba(255, 0, 0, ${getHeatmapIntensity(data.applications)});"></div>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
    
    // Add interactivity
    addMapInteractivity();
    updateGeoStats();
}

function getHeatmapIntensity(applications) {
    const max = Math.max(...Object.values(geoData.regions).map(r => r.applications));
    return (applications / max) * 0.8;
}

function getRandomPosition(max) {
    return Math.random() * (max - 10) + 5;
}

function addMapInteractivity() {
    // Office marker clicks
    document.querySelectorAll('.office-marker').forEach(marker => {
        marker.addEventListener('click', function() {
            const officeId = this.dataset.officeId;
            const office = geoData.offices.find(o => o.id == officeId);
            if (office) {
                showOfficeDetails(office);
            }
        });
    });
    
    // Region hover effects
    document.querySelectorAll('.region-overlay').forEach(region => {
        region.addEventListener('mouseenter', function() {
            this.style.opacity = '0.6';
        });
        
        region.addEventListener('mouseleave', function() {
            this.style.opacity = '0.3';
        });
    });
}

function showOfficeDetails(office) {
    const modal = document.createElement('div');
    modal.className = 'geo-modal';
    modal.innerHTML = `
        <div class="geo-modal-content">
            <h5>${office.name}</h5>
            <p><strong>Region:</strong> ${office.region}</p>
            <p><strong>Capacity:</strong> ${office.capacity} applications/month</p>
            <p><strong>Current Load:</strong> ${Math.round((office.applications / office.capacity) * 100)}%</p>
            <p><strong>Location:</strong> ${office.lat.toFixed(4)}, ${office.lng.toFixed(4)}</p>
            <button class="btn btn-primary" onclick="this.parentElement.remove()">Close</button>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function updateGeoStats() {
    const regionFilter = document.getElementById('regionFilter');
    const timeFilter = document.getElementById('timeFilter');
    const viewMode = document.getElementById('viewMode');
    
    if (regionFilter) {
        regionFilter.addEventListener('change', updateMapVisualization);
    }
    
    if (timeFilter) {
        timeFilter.addEventListener('change', updateMapVisualization);
    }
    
    if (viewMode) {
        viewMode.addEventListener('change', updateMapVisualization);
    }
    
    updateMapVisualization();
}

function updateMapVisualization() {
    const regionFilter = document.getElementById('regionFilter')?.value || 'all';
    const timeFilter = document.getElementById('timeFilter')?.value || 'today';
    const viewMode = document.getElementById('viewMode')?.value || 'applications';
    
    // Update map based on filters
    console.log('Updating map visualization:', { regionFilter, timeFilter, viewMode });
    
    // This would connect to real backend API for filtered data
    // For demo, we'll show filtered statistics
    updateStatistics(regionFilter, timeFilter, viewMode);
}

function updateStatistics(region, time, view) {
    const statsContainer = document.querySelector('.geo-stats');
    if (!statsContainer) return;
    
    // Simulate filtered statistics
    let filteredData = geoData.regions;
    if (region !== 'all') {
        filteredData = { [region]: geoData.regions[region] };
    }
    
    const totalApplications = Object.values(filteredData).reduce((sum, region) => sum + region.applications, 0);
    const totalProcessing = Object.values(filteredData).reduce((sum, region) => sum + region.processing, 0);
    const totalReady = Object.values(filteredData).reduce((sum, region) => sum + Math.floor(region.applications * 0.15), 0); // ~15% ready
    
    // Update statistics display
    statsContainer.innerHTML = `
        <div class="row g-3">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">${totalApplications.toLocaleString()}</div>
                    <div class="stat-label">Total Applications</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">${totalProcessing.toLocaleString()}</div>
                    <div class="stat-label">In Processing</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">${totalReady.toLocaleString()}</div>
                    <div class="stat-label">Ready for Collection</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value">${Math.round((totalProcessing / totalApplications) * 100)}%</div>
                    <div class="stat-label">Processing Rate</div>
                </div>
            </div>
        </div>
    `;
}
</script>

<style>
/* Geo-Intelligence Map Styles */
.geo-map-container {
    position: relative;
    height: 600px;
    background: linear-gradient(135deg, #1a1a2e 0%, #2d2d44 100%);
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 20px;
}

.map-base {
    position: relative;
    width: 100%;
    height: 100%;
}

.map-title {
    position: absolute;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    color: white;
    font-size: 1.5rem;
    font-weight: bold;
    text-align: center;
    z-index: 10;
}

.map-subtitle {
    position: absolute;
    top: 50px;
    left: 50%;
    transform: translateX(-50%);
    color: rgba(255, 255, 255, 0.9);
    font-size: 0.9rem;
    text-align: center;
}

.offices-layer {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.regions-layer {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.office-marker {
    position: absolute;
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 50%;
    border: 2px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: transform 0.3s ease;
    z-index: 5;
}

.office-marker:hover {
    transform: scale(1.2);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.4);
}

.office-icon {
    font-size: 18px;
    color: white;
}

.region-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    transition: opacity 0.3s ease;
}

.region-heat {
    width: 100%;
    height: 100%;
    background: radial-gradient(circle, rgba(255, 0, 0, 0.6), rgba(255, 0, 0, 0.2));
}

.map-legend {
    position: absolute;
    bottom: 20px;
    left: 20px;
    background: rgba(0, 0, 0, 0.8);
    padding: 15px;
    border-radius: 8px;
    z-index: 10;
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

.legend-label {
    color: white;
    font-size: 0.8rem;
}

.high-demand {
    background: #dc3545;
}

.medium-demand {
    background: #ffc107;
}

.low-demand {
    background: #28a745;
}

.office {
    background: #6c757d;
}

.processing-center {
    background: #17a2b8;
}

.geo-stats {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.demand-forecast {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
}

.forecast-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.forecast-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 15px;
    border-radius: 8px;
    text-align: center;
}

.forecast-period {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 8px;
}

.prediction-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #28a745;
}

.prediction-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.geo-modal {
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

.geo-modal-content {
    background: white;
    padding: 40px;
    border-radius: 12px;
    max-width: 400px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.geo-modal-content h5 {
    color: #007bff;
    margin-bottom: 15px;
}

.geo-modal-content p {
    color: #212529;
    margin-bottom: 10px;
}

.geo-modal-content strong {
    color: #212529;
}

/* Responsive */
@media (max-width: 768px) {
    .geo-map-container {
        height: 400px;
    }
    
    .map-title {
        font-size: 1.2rem;
    }
    
    .map-subtitle {
        font-size: 0.8rem;
    }
    
    .office-marker {
        width: 30px;
        height: 30px;
    }
    
    .map-legend {
        bottom: 10px;
        left: 10px;
        right: 10px;
    }
    
    .geo-stats {
        margin-bottom: 10px;
    }
    
    .forecast-container {
        grid-template-columns: 1fr;
    }
}
</style>

<?php render_footer(); ?>
