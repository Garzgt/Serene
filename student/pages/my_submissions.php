<?php
/**
 * My Submissions Page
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

// Get student_id
try {
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $student_data = $stmt->fetch();
    
    if (!$student_data) {
        echo '<div class="alert alert-danger m-4">Student record not found</div>';
        exit;
    }
    
    $student_id = $student_data['student_id'];

    // Get statistics
    $stmt = $conn->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
        FROM tbl_student_concerns WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error</div>';
    exit;
}
?>

<!-- My Submissions CSS -->
<link rel="stylesheet" href="style/my_submissions.css">

<!-- My Submissions Content -->
<div class="ms-container">
    
    <!-- Header Card -->
    <div class="ms-header-card">
        <div class="ms-header-content">
            <h4><i class="fas fa-clipboard-list"></i>My Submissions</h4>
            <p>Track the status of your submitted concerns</p>
        </div>
        <div class="ms-header-actions">
            <button class="ms-btn ms-btn-primary quick-action-btn" data-page="submit-concern">
                <i class="fas fa-plus-circle me-2"></i>New Concern
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="ms-stats-row">
        <div class="ms-stat-card ms-stat-total">
            <div class="ms-stat-icon">
                <i class="fas fa-list"></i>
            </div>
            <div class="ms-stat-info">
                <span class="ms-stat-label">Total Submissions</span>
                <span class="ms-stat-value"><?= $stats['total'] ?></span>
            </div>
        </div>
        <div class="ms-stat-card ms-stat-pending">
            <div class="ms-stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="ms-stat-info">
                <span class="ms-stat-label">Pending</span>
                <span class="ms-stat-value"><?= $stats['pending'] ?></span>
            </div>
        </div>
        <div class="ms-stat-card ms-stat-progress">
            <div class="ms-stat-icon">
                <i class="fas fa-spinner"></i>
            </div>
            <div class="ms-stat-info">
                <span class="ms-stat-label">In Progress</span>
                <span class="ms-stat-value"><?= $stats['in_progress'] ?></span>
            </div>
        </div>
        <div class="ms-stat-card ms-stat-resolved">
            <div class="ms-stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="ms-stat-info">
                <span class="ms-stat-label">Resolved</span>
                <span class="ms-stat-value"><?= $stats['resolved'] ?></span>
            </div>
        </div>
    </div>

    <!-- Filters Only (No Search) -->
<div class="ms-filters-card">
    <div class="ms-filters-left">
        <h6 class="ms-filter-title">
            <i class="fas fa-filter me-2"></i>Filter Submissions
        </h6>
    </div>
    <div class="ms-filters-right">
        <select id="statusFilter" class="ms-filter-select">
            <option value="">All Status</option>
            <option value="Pending">Pending</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
            <option value="Closed">Closed</option>
            <option value="Cancelled">Cancelled</option>
        </select>
        <select id="urgencyFilter" class="ms-filter-select">
            <option value="">All Urgency</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
        </select>
        <button class="ms-btn ms-btn-secondary" id="refreshBtn" title="Refresh">
            <i class="fas fa-sync-alt"></i>
        </button>
    </div>
</div>

    <!-- Table Card -->
    <div class="ms-table-card">
        <div class="ms-table-responsive">
            <table class="ms-table">
                <thead>
                    <tr>
                        <th>Ref #</th>
                        <th>Concern Type</th>
                        <th>Description</th>
                        <th>Urgency</th>
                        <th>Status</th>
                        <th>Counselor</th>
                        <th>Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="concernsTableBody">
                    <tr>
                        <td colspan="8" class="ms-table-loading">
                            <div class="ms-loading-spinner"></div>
                            <p>Loading submissions...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- View Concern Modal -->
<div class="ms-modal" id="viewConcernModal">
    <div class="ms-modal-dialog">
        <div class="ms-modal-content">
            <div class="ms-modal-header">
                <h5><i class="fas fa-file-alt me-2"></i>Concern Details</h5>
                <button class="ms-modal-close" id="closeModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="ms-modal-body" id="modalBody">
                <div class="text-center py-4">
                    <div class="ms-loading-spinner"></div>
                    <p>Loading details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- My Submissions JavaScript -->
<script src="script/my_submissions.js"></script>