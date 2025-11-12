<?php
/**
 * Notifications Page - Student Module
 * SERENE System - PamSU
 */

require_once '../../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'];

// Get notification statistics
try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
            SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as `read`
        FROM tbl_notifications 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Handle null values if no notifications exist
    if (!$stats) {
        $stats = [
            'total' => 0,
            'unread' => 0,
            'read' => 0
        ];
    }

} catch (PDOException $e) {
    // Fallback stats on error
    $stats = [
        'total' => 0,
        'unread' => 0,
        'read' => 0
    ];
    // Optionally log the error
    error_log('Notification stats error: ' . $e->getMessage());
}
?>

<!-- Notifications CSS -->
<link rel="stylesheet" href="style/notifications.css">

<!-- Notifications Content -->
<div class="sn-container">
    
    <!-- Header Card -->
    <div class="sn-header-card">
        <div class="sn-header-content">
            <h4><i class="fas fa-bell"></i> Notifications</h4>
            <p>Stay updated with your appointments and concerns</p>
        </div>
        <div class="sn-header-stats">
            <div class="sn-stat-item">
                <i class="fas fa-envelope"></i>
                <div>
                    <span class="sn-stat-label">Total</span>
                    <span class="sn-stat-value"><?= $stats['total'] ?? 0 ?></span>
                </div>
            </div>
            <div class="sn-stat-item">
                <i class="fas fa-envelope-open"></i>
                <div>
                    <span class="sn-stat-label">Unread</span>
                    <span class="sn-stat-value text-warning"><?= $stats['unread'] ?? 0 ?></span>
                </div>
            </div>
            <div class="sn-stat-item">
                <i class="fas fa-check-circle"></i>
                <div>
                    <span class="sn-stat-label">Read</span>
                    <span class="sn-stat-value text-success"><?= $stats['read'] ?? 0 ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="sn-filters-card">
        <div class="sn-filter-group">
            <label><i class="fas fa-search"></i> Search:</label>
            <input type="text" class="sn-search-input" id="searchInput" placeholder="Search notifications...">
        </div>
        
        <div class="sn-filter-group">
            <label><i class="fas fa-filter"></i> Filter by Type:</label>
            <select class="sn-filter-select" id="typeFilter">
                <option value="">All Types</option>
                <option value="info">Info</option>
                <option value="warning">Warning</option>
                <option value="success">Success</option>
                <option value="danger">Danger</option>
                <option value="primary">Primary</option>
            </select>
        </div>
        
        <div class="sn-filter-group">
            <label><i class="fas fa-eye"></i> Status:</label>
            <select class="sn-filter-select" id="statusFilter">
                <option value="">All</option>
                <option value="unread">Unread</option>
                <option value="read">Read</option>
            </select>
        </div>
        
        <div class="sn-action-buttons">
            <button class="sn-btn-action" id="markAllReadBtn" title="Mark all as read">
                <i class="fas fa-check-double"></i> Mark All Read
            </button>
            <button class="sn-btn-action sn-btn-danger" id="deleteAllReadBtn" title="Delete all read">
                <i class="fas fa-trash"></i> Delete Read
            </button>
            <button class="sn-btn-refresh" id="refreshBtn" title="Refresh">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    <!-- Notifications List Card -->
    <div class="sn-list-card">
        <div class="sn-list-header">
            <h5><i class="fas fa-list"></i> Notifications List</h5>
            <span class="sn-record-count" id="recordCount">Loading...</span>
        </div>
        
        <div class="sn-list-wrapper" id="notificationsList">
            <!-- Loading state -->
            <div class="sn-loading">
                <div class="sn-spinner"></div>
                <p>Loading notifications...</p>
            </div>
        </div>
    </div>

</div>

<!-- View Notification Modal -->
<div class="sn-modal" id="viewNotificationModal">
    <div class="sn-modal-content">
        <div class="sn-modal-header">
            <h5><i class="fas fa-envelope-open"></i> Notification Details</h5>
            <button class="sn-modal-close" id="closeModalBtn">&times;</button>
        </div>
        <div class="sn-modal-body" id="notificationDetailsContent">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>

<!-- ✅ NO SCRIPT TAG HERE - Loaded dynamically by index_student.js -->