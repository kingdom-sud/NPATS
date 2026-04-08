<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';

require_login();

render_header('Smart Notifications');
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Smart Notifications</h3>
          <div class="text-muted small">Intelligent alerts and predictive notifications system</div>
        </div>
      </div>

      <div class="notifications-container">
        <div class="notification-controls">
          <h5 class="mb-3">Notification Settings</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="control-group">
                <label class="form-label">Notification Type</label>
                <select class="form-select" id="notificationType">
                  <option value="all">All Notifications</option>
                  <option value="applications">Application Updates</option>
                  <option value="processing">Processing Alerts</option>
                  <option value="collection">Collection Ready</option>
                  <option value="system">System Messages</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="control-group">
                <label class="form-label">Delivery Method</label>
                <select class="form-select" id="deliveryMethod">
                  <option value="all">All Methods</option>
                  <option value="email">Email Only</option>
                  <option value="sms">SMS Only</option>
                  <option value="push">Push Notifications</option>
                  <option value="in-app">In-App Only</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="control-group">
                <label class="form-label">Priority Level</label>
                <select class="form-select" id="priorityLevel">
                  <option value="all">All Levels</option>
                  <option value="critical">Critical Only</option>
                  <option value="high">High & Above</option>
                  <option value="medium">Medium & Above</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="control-group">
                <label class="form-label">Time Range</label>
                <select class="form-select" id="timeRange">
                  <option value="today">Today</option>
                  <option value="week">This Week</option>
                  <option value="month">This Month</option>
                  <option value="all">All Time</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="notification-filters">
          <h5 class="mb-3">Smart Filters</h5>
          <div class="row g-2">
            <div class="col-md-3">
              <div class="filter-card">
                <div class="filter-icon">🔔</div>
                <div class="filter-content">
                  <h6>Unread</h6>
                  <div class="filter-count">3</div>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="filter-card">
                <div class="filter-icon">⚡</div>
                <div class="filter-content">
                  <h6>Urgent</h6>
                  <div class="filter-count">2</div>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="filter-card">
                <div class="filter-icon">📊</div>
                <div class="filter-content">
                  <h6>Processing</h6>
                  <div class="filter-count">5</div>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="filter-card">
                <div class="filter-icon">✅</div>
                <div class="filter-content">
                  <h6>Completed</h6>
                  <div class="filter-count">12</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="notifications-list">
          <h5 class="mb-3">Recent Notifications</h5>
          
          <!-- Critical Notification -->
          <div class="notification-item critical">
            <div class="notification-icon">🚨</div>
            <div class="notification-content">
              <div class="notification-header">
                <div class="notification-title">Passport Ready for Collection</div>
                <div class="notification-time">2 hours ago</div>
              </div>
              <div class="notification-body">
                Your passport NPATS-2024-001234 is ready for collection at Accra Main Office. Please bring your ID and collection receipt.
              </div>
              <div class="notification-actions">
                <button class="btn btn-sm btn-primary">View Details</button>
                <button class="btn btn-sm btn-outline-primary">Get Directions</button>
              </div>
            </div>
          </div>

          <!-- High Priority Notification -->
          <div class="notification-item high">
            <div class="notification-icon">⚡</div>
            <div class="notification-content">
              <div class="notification-header">
                <div class="notification-title">Document Verification Complete</div>
                <div class="notification-time">5 hours ago</div>
              </div>
              <div class="notification-body">
                Your submitted documents have been successfully verified. Your application is now in the biometric capture stage.
              </div>
              <div class="notification-actions">
                <button class="btn btn-sm btn-primary">Track Progress</button>
                <button class="btn btn-sm btn-outline-primary">View Timeline</button>
              </div>
            </div>
          </div>

          <!-- Medium Priority Notification -->
          <div class="notification-item medium">
            <div class="notification-icon">📋</div>
            <div class="notification-content">
              <div class="notification-header">
                <div class="notification-title">Additional Information Required</div>
                <div class="notification-time">1 day ago</div>
              </div>
              <div class="notification-body">
                Please upload a recent utility bill to complete your address verification. This is required for security purposes.
              </div>
              <div class="notification-actions">
                <button class="btn btn-sm btn-primary">Upload Document</button>
                <button class="btn btn-sm btn-outline-secondary">Dismiss</button>
              </div>
            </div>
          </div>

          <!-- Low Priority Notification -->
          <div class="notification-item low">
            <div class="notification-icon">ℹ️</div>
            <div class="notification-content">
              <div class="notification-header">
                <div class="notification-title">Processing Update</div>
                <div class="notification-time">2 days ago</div>
              </div>
              <div class="notification-body">
                Your application has moved to the background check stage. Estimated completion: 5-7 working days.
              </div>
              <div class="notification-actions">
                <button class="btn btn-sm btn-outline-primary">View Details</button>
              </div>
            </div>
          </div>

          <!-- Predictive Notification -->
          <div class="notification-item predictive">
            <div class="notification-icon">🤖</div>
            <div class="notification-content">
              <div class="notification-header">
                <div class="notification-title">AI Prediction: High Volume Expected</div>
                <div class="notification-time">3 days ago</div>
              </div>
              <div class="notification-body">
                Based on current trends, we expect high application volume next week. Consider express processing for urgent needs.
              </div>
              <div class="notification-actions">
                <button class="btn btn-sm btn-primary">Upgrade to Express</button>
                <button class="btn btn-sm btn-outline-info">View Analytics</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="notification-analytics">
        <h5 class="mb-3">Notification Analytics</h5>
        <div class="row g-3">
          <div class="col-md-3">
            <div class="stat-card">
              <div class="stat-value">22</div>
              <div class="stat-label">Total Notifications</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card">
              <div class="stat-value">3</div>
              <div class="stat-label">Unread</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card">
              <div class="stat-value">85%</div>
              <div class="stat-label">Open Rate</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card">
              <div class="stat-value">4.2 hours</div>
              <div class="stat-label">Avg. Response Time</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Smart Notifications JavaScript
class SmartNotifications {
    constructor() {
        this.notifications = this.loadNotifications();
        this.filters = {
            type: 'all',
            method: 'all',
            priority: 'all',
            timeRange: 'all'
        };
        this.init();
    }

    init() {
        this.attachEventListeners();
        this.renderNotifications();
        this.startRealTimeUpdates();
    }

    attachEventListeners() {
        document.getElementById('notificationType')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.renderNotifications();
        });

        document.getElementById('deliveryMethod')?.addEventListener('change', (e) => {
            this.filters.method = e.target.value;
            this.renderNotifications();
        });

        document.getElementById('priorityLevel')?.addEventListener('change', (e) => {
            this.filters.priority = e.target.value;
            this.renderNotifications();
        });

        document.getElementById('timeRange')?.addEventListener('change', (e) => {
            this.filters.timeRange = e.target.value;
            this.renderNotifications();
        });
    }

    loadNotifications() {
        // Simulated notification data
        return [
            {
                id: 1,
                type: 'application',
                priority: 'critical',
                title: 'Passport Ready for Collection',
                message: 'Your passport NPATS-2024-001234 is ready for collection at Accra Main Office.',
                timestamp: new Date(Date.now() - 2 * 60 * 60 * 1000),
                read: false,
                actions: ['view_details', 'get_directions']
            },
            {
                id: 2,
                type: 'processing',
                priority: 'high',
                title: 'Document Verification Complete',
                message: 'Your submitted documents have been successfully verified.',
                timestamp: new Date(Date.now() - 5 * 60 * 60 * 1000),
                read: false,
                actions: ['track_progress', 'view_timeline']
            },
            {
                id: 3,
                type: 'application',
                priority: 'medium',
                title: 'Additional Information Required',
                message: 'Please upload a recent utility bill to complete your address verification.',
                timestamp: new Date(Date.now() - 24 * 60 * 60 * 1000),
                read: false,
                actions: ['upload_document', 'dismiss']
            },
            {
                id: 4,
                type: 'processing',
                priority: 'low',
                title: 'Processing Update',
                message: 'Your application has moved to the background check stage.',
                timestamp: new Date(Date.now() - 2 * 24 * 60 * 60 * 1000),
                read: true,
                actions: ['view_details']
            },
            {
                id: 5,
                type: 'system',
                priority: 'predictive',
                title: 'AI Prediction: High Volume Expected',
                message: 'Based on current trends, we expect high application volume next week.',
                timestamp: new Date(Date.now() - 3 * 24 * 60 * 60 * 1000),
                read: true,
                actions: ['upgrade_express', 'view_analytics']
            }
        ];
    }

    renderNotifications() {
        const container = document.querySelector('.notifications-list');
        if (!container) return;

        const filteredNotifications = this.filterNotifications();
        
        let html = '<h5 class="mb-3">Recent Notifications</h5>';
        filteredNotifications.forEach(notification => {
            html += this.renderNotificationItem(notification);
        });

        container.innerHTML = html;
        this.attachNotificationActions();
    }

    filterNotifications() {
        return this.notifications.filter(notification => {
            // Type filter
            if (this.filters.type !== 'all' && notification.type !== this.filters.type) {
                return false;
            }

            // Priority filter
            if (this.filters.priority !== 'all') {
                const priorityLevels = { critical: 4, high: 3, medium: 2, low: 1, predictive: 0 };
                const minLevel = priorityLevels[this.filters.priority] || 0;
                if (priorityLevels[notification.priority] < minLevel) {
                    return false;
                }
            }

            // Time range filter
            if (this.filters.timeRange !== 'all') {
                const now = new Date();
                const notificationTime = new Date(notification.timestamp);
                
                switch (this.filters.timeRange) {
                    case 'today':
                        return notificationTime.toDateString() === now.toDateString();
                    case 'week':
                        const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                        return notificationTime >= weekAgo;
                    case 'month':
                        const monthAgo = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);
                        return notificationTime >= monthAgo;
                }
            }

            return true;
        });
    }

    renderNotificationItem(notification) {
        const priorityClass = notification.priority;
        const timeAgo = this.getTimeAgo(notification.timestamp);
        const isRead = notification.read ? 'read' : 'unread';

        return `
            <div class="notification-item ${priorityClass} ${isRead}">
                <div class="notification-icon">${this.getNotificationIcon(notification.type, notification.priority)}</div>
                <div class="notification-content">
                    <div class="notification-header">
                        <div class="notification-title">${notification.title}</div>
                        <div class="notification-time">${timeAgo}</div>
                    </div>
                    <div class="notification-body">${notification.message}</div>
                    <div class="notification-actions">
                        ${notification.actions.map(action => this.renderActionButton(action, notification.id)).join('')}
                    </div>
                </div>
            </div>
        `;
    }

    getNotificationIcon(type, priority) {
        const icons = {
            critical: '🚨',
            high: '⚡',
            medium: '📋',
            low: 'ℹ️',
            predictive: '🤖'
        };
        return icons[priority] || '📢';
    }

    getTimeAgo(timestamp) {
        const now = new Date();
        const diff = now - new Date(timestamp);
        const minutes = Math.floor(diff / (1000 * 60));
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));

        if (days > 0) return `${days} days ago`;
        if (hours > 0) return `${hours} hours ago`;
        if (minutes > 0) return `${minutes} minutes ago`;
        return 'Just now';
    }

    renderActionButton(action, notificationId) {
        const actions = {
            view_details: '<button class="btn btn-sm btn-primary" onclick="viewNotificationDetails(' + notificationId + ')">View Details</button>',
            get_directions: '<button class="btn btn-sm btn-outline-primary" onclick="getDirections()">Get Directions</button>',
            track_progress: '<button class="btn btn-sm btn-primary" onclick="trackProgress()">Track Progress</button>',
            view_timeline: '<button class="btn btn-sm btn-outline-primary" onclick="viewTimeline()">View Timeline</button>',
            upload_document: '<button class="btn btn-sm btn-primary" onclick="uploadDocument()">Upload Document</button>',
            dismiss: '<button class="btn btn-sm btn-outline-secondary" onclick="dismissNotification(' + notificationId + ')">Dismiss</button>',
            upgrade_express: '<button class="btn btn-sm btn-primary" onclick="upgradeToExpress()">Upgrade to Express</button>',
            view_analytics: '<button class="btn btn-sm btn-outline-info" onclick="viewAnalytics()">View Analytics</button>',
            view_details: '<button class="btn btn-sm btn-outline-primary" onclick="viewNotificationDetails(' + notificationId + ')">View Details</button>'
        };

        return actions[action] || '';
    }

    attachNotificationActions() {
        // Attach event listeners to notification action buttons
        document.querySelectorAll('.notification-actions button').forEach(button => {
            button.addEventListener('click', (e) => {
                const action = e.target.textContent.toLowerCase();
                this.handleNotificationAction(action);
            });
        });
    }

    handleNotificationAction(action) {
        console.log('Handling notification action:', action);
        
        // Show appropriate response based on action
        const responses = {
            'view details': 'Opening notification details...',
            'get directions': 'Getting directions to collection point...',
            'track progress': 'Opening application tracking...',
            'view timeline': 'Loading application timeline...',
            'upload document': 'Opening document upload page...',
            'dismiss': 'Notification dismissed',
            'upgrade to express': 'Loading express processing options...',
            'view analytics': 'Opening notification analytics...'
        };

        this.showNotificationResponse(responses[action] || 'Processing action...');
    }

    showNotificationResponse(message) {
        // Create temporary response notification
        const response = document.createElement('div');
        response.className = 'notification-response';
        response.textContent = message;
        response.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0, 123, 255, 0.9);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 1001;
            max-width: 300px;
        `;

        document.body.appendChild(response);

        // Remove after 3 seconds
        setTimeout(() => response.remove(), 3000);
    }

    startRealTimeUpdates() {
        // Simulate real-time updates
        setInterval(() => {
            // Randomly add new notifications (in production, this would be WebSocket or Server-Sent Events)
            if (Math.random() < 0.1) { // 10% chance every 30 seconds
                this.simulateNewNotification();
            }
        }, 30000); // Every 30 seconds
    }

    simulateNewNotification() {
        const types = ['application', 'processing', 'system'];
        const priorities = ['low', 'medium', 'high'];
        
        const newNotification = {
            id: Date.now(),
            type: types[Math.floor(Math.random() * types.length)],
            priority: priorities[Math.floor(Math.random() * priorities.length)],
            title: 'New Update Available',
            message: 'A new update is available for your application.',
            timestamp: new Date(),
            read: false,
            actions: ['view_details']
        };

        this.notifications.unshift(newNotification);
        this.renderNotifications();
        
        // Show browser notification if permitted
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(newNotification.title, {
                body: newNotification.message,
                icon: '/favicon.ico'
            });
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    new SmartNotifications();
});
</script>

<style>
/* Smart Notifications Styles */
.notifications-container {
    margin-bottom: 30px;
}

.notification-controls {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.control-group {
    margin-bottom: 15px;
}

.control-group label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.notification-filters {
    background: rgba(0, 123, 255, 0.05);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.filter-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.2);
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.filter-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.filter-content h6 {
    color: #007bff;
    margin-bottom: 5px;
}

.filter-count {
    font-size: 1.5rem;
    font-weight: bold;
    color: #212529;
}

.notifications-list {
    max-height: 600px;
    overflow-y: auto;
}

.notification-item {
    display: flex;
    margin-bottom: 15px;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #6c757d;
    background: rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
}

.notification-item.critical {
    border-left-color: #dc3545;
    background: rgba(220, 53, 69, 0.1);
}

.notification-item.high {
    border-left-color: #ffc107;
    background: rgba(255, 193, 7, 0.1);
}

.notification-item.medium {
    border-left-color: #17a2b8;
    background: rgba(23, 162, 184, 0.1);
}

.notification-item.low {
    border-left-color: #28a745;
    background: rgba(40, 167, 69, 0.1);
}

.notification-item.predictive {
    border-left-color: #6f42c1;
    background: rgba(111, 66, 193, 0.1);
}

.notification-item.unread {
    background: rgba(0, 123, 255, 0.1);
    border-left-width: 6px;
}

.notification-icon {
    font-size: 1.5rem;
    margin-right: 15px;
    flex-shrink: 0;
}

.notification-content {
    flex: 1;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.notification-title {
    font-weight: bold;
    color: #212529;
}

.notification-time {
    color: #6c757d;
    font-size: 0.9rem;
}

.notification-body {
    color: #495057;
    line-height: 1.4;
    margin-bottom: 12px;
}

.notification-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.notification-analytics {
    background: rgba(0, 123, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.stat-value {
    font-size: 1.8rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.notification-response {
    animation: slideInRight 0.3s ease;
}

/* Responsive */
@media (max-width: 768px) {
    .notification-item {
        flex-direction: column;
        padding: 15px;
    }
    
    .notification-icon {
        margin-right: 0;
        margin-bottom: 10px;
        align-self: flex-start;
    }
    
    .notification-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .notification-actions {
        margin-top: 10px;
    }
}
</style>

<?php render_footer(); ?>
