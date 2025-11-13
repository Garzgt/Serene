<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;
?>

<!-- Notifications Container -->
<div class="counselor-notifications-container">

    <!-- Page Header -->
    <div class="notifications-page-header">
        <div class="header-content">
            <h3><i class="fas fa-bell me-2"></i>Notifications Center</h3>
            <p class="mb-0">Stay updated with all your notifications</p>
        </div>
    </div>

    <!-- Filter & Actions Bar -->
    <div class="notifications-filter-card">
        <div class="row g-3 align-items-end">
            <!-- Search Box -->
            <div class="col-md-4">
                <label class="filter-label"><i class="fas fa-search me-1"></i> Search</label>
                <input 
                    type="text" 
                    class="form-control" 
                    id="searchInput" 
                    placeholder="Search notifications...">
            </div>

            <!-- Type Filter -->
            <div class="col-md-2">
                <label class="filter-label"><i class="fas fa-filter me-1"></i> Type</label>
                <select class="form-select" id="filterType">
                    <option value="">All Types</option>
                    <option value="assessment">Assessments</option>
                    <option value="concern">Concerns</option>
                    <option value="appointment">Appointments</option>
                    <option value="incident">Incidents</option>
                    <option value="case">Cases</option>
                    <option value="system">System</option>
                </select>
            </div>

            <!-- Priority Filter -->
            <div class="col-md-2">
                <label class="filter-label"><i class="fas fa-exclamation-circle me-1"></i> Priority</label>
                <select class="form-select" id="filterPriority">
                    <option value="">All Priorities</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="normal">Normal</option>
                    <option value="low">Low</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="col-md-2">
                <label class="filter-label"><i class="fas fa-check-circle me-1"></i> Status</label>
                <select class="form-select" id="filterStatus">
                    <option value="">All Status</option>
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                </select>
            </div>

            <!-- Refresh Button -->
            <div class="col-md-2">
                <button class="btn btn-maroon w-100" id="refreshBtn">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Bulk Actions -->
        <div class="bulk-actions-bar mt-3">
            <button class="btn btn-outline-success btn-sm" id="markAllReadBtn">
                <i class="fas fa-check-double me-1"></i> Mark All as Read
            </button>
            <button class="btn btn-outline-danger btn-sm" id="deleteAllReadBtn">
                <i class="fas fa-trash me-1"></i> Delete All Read
            </button>
            <span class="notification-count-badge ms-3">
                <i class="fas fa-bell me-1"></i>
                <span id="totalCount">0</span> Total | 
                <span id="unreadCount">0</span> Unread
            </span>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="notifications-list-card">
        <div id="notificationsContainer">
            <!-- Loading State -->
            <div class="text-center py-5">
                <div class="spinner-border text-maroon" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading notifications...</p>
            </div>
        </div>
    </div>

</div>

<!-- View Notification Details Modal -->
<div class="modal fade" id="viewNotificationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-bell me-2"></i>Notification Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="notificationDetailsContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>