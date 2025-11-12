<?php
/**
 * Notifications Page - Admin
 * SERENE System - PamSU Sto. Tomas
 */

require_once '../../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'];

// Get statistics
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_notifications = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_notifications = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND is_read = 1");
    $stmt->execute([$user_id]);
    $read_notifications = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND priority = 'urgent'");
    $stmt->execute([$user_id]);
    $urgent_notifications = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND type = 'info'");
    $stmt->execute([$user_id]);
    $info_notifications = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND type = 'warning'");
    $stmt->execute([$user_id]);
    $warning_notifications = $stmt->fetch()['total'];

} catch (PDOException $e) {
    $total_notifications = 0;
    $unread_notifications = 0;
    $read_notifications = 0;
    $urgent_notifications = 0;
    $info_notifications = 0;
    $warning_notifications = 0;
}
?>

<!-- Notifications Content -->
<div class="notif-container">

    <!-- Page Header -->
    <div class="notif-header">
        <div>
            <h2><i class="fas fa-bell me-2"></i>Notifications</h2>
            <p class="text-muted">Manage your system notifications</p>
        </div>
        <div class="header-actions">
            <button class="btn-mark-all-read" id="btnMarkAllRead">
                <i class="fas fa-check-double me-2"></i>Mark All as Read
            </button>
            <button class="btn-delete-all" id="btnDeleteAll">
                <i class="fas fa-trash me-2"></i>Delete All Read
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="notif-stats">
        <div class="stat-card-notif stat-primary-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-bell"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($total_notifications) ?></h3>
                <p>Total Notifications</p>
            </div>
        </div>

        <div class="stat-card-notif stat-warning-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-envelope"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($unread_notifications) ?></h3>
                <p>Unread</p>
            </div>
        </div>

        <div class="stat-card-notif stat-success-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-envelope-open"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($read_notifications) ?></h3>
                <p>Read</p>
            </div>
        </div>

        <div class="stat-card-notif stat-danger-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($urgent_notifications) ?></h3>
                <p>Urgent</p>
            </div>
        </div>

        <div class="stat-card-notif stat-info-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-info-circle"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($info_notifications) ?></h3>
                <p>Info</p>
            </div>
        </div>

        <div class="stat-card-notif stat-alert-notif">
            <div class="stat-icon-notif">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info-notif">
                <h3><?= number_format($warning_notifications) ?></h3>
                <p>Warnings</p>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="notif-filters">
        <div class="filter-group-notif">
            <div class="search-box-notif">
                <i class="fas fa-search"></i>
                <input type="text" id="searchNotif" placeholder="Search notifications...">
            </div>

            <select class="filter-select-notif" id="filterTypeNotif">
                <option value="">All Types</option>
                <option value="info">Info</option>
                <option value="warning">Warning</option>
                <option value="success">Success</option>
                <option value="danger">Danger</option>
                <option value="primary">Primary</option>
            </select>

            <select class="filter-select-notif" id="filterStatusNotif">
                <option value="">All Status</option>
                <option value="unread">Unread</option>
                <option value="read">Read</option>
            </select>

            <select class="filter-select-notif" id="filterPriorityNotif">
                <option value="">All Priority</option>
                <option value="urgent">Urgent</option>
                <option value="high">High</option>
                <option value="normal">Normal</option>
                <option value="low">Low</option>
            </select>

            <select class="filter-select-notif" id="filterRelatedNotif">
                <option value="">All Categories</option>
                <option value="concern">Concerns</option>
                <option value="appointment">Appointments</option>
                <option value="incident">Incidents</option>
                <option value="assessment">Assessments</option>
                <option value="case">Cases</option>
                <option value="system">System</option>
                <option value="account">Account</option>
            </select>

            <button class="btn-reset-filter-notif" id="btnResetFilterNotif">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="notif-list-container" id="notifListContainer">
        <!-- Notifications loaded via AJAX -->
        <div class="text-center py-5">
            <div class="spinner-border text-maroon" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading notifications...</p>
        </div>
    </div>

    <!-- Pagination -->
    <div class="pagination-container-notif" id="paginationContainerNotif">
        <!-- Pagination loaded via JS -->
    </div>

</div>

<!-- Notification Detail Modal -->
<div class="modal fade" id="notificationDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-bell me-2"></i>Notification Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="notificationDetailContent">
                <!-- Content loaded via JS -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="btnDeleteNotification">
                    <i class="fas fa-trash me-2"></i>Delete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load Notifications CSS & JS -->
<link rel="stylesheet" href="style/notifications.css">
<script src="script/notifications.js"></script>