<?php
/**
 * My Appointments Page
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

    // Get appointment statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled
        FROM tbl_appointments 
        WHERE student_id = ?
    ");
    $stmt->execute([$student_id]);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error</div>';
    exit;
}
?>

<!-- My Appointments CSS -->
<link rel="stylesheet" href="style/my_appointments.css">

<!-- My Appointments Content -->
<div class="ma-container">
    
    <!-- Header Card -->
    <div class="ma-header-card">
        <div class="ma-header-content">
            <h4><i class="fas fa-calendar-check"></i> My Appointments</h4>
            <p>View and manage your counseling appointments</p>
        </div>
        <div class="ma-header-stats">
            <div class="ma-stat-item">
                <i class="fas fa-calendar"></i>
                <div>
                    <span class="ma-stat-label">Total</span>
                    <span class="ma-stat-value"><?= $stats['total'] ?></span>
                </div>
            </div>
            <div class="ma-stat-item">
                <i class="fas fa-clock"></i>
                <div>
                    <span class="ma-stat-label">Pending</span>
                    <span class="ma-stat-value text-warning"><?= $stats['pending'] ?></span>
                </div>
            </div>
            <div class="ma-stat-item">
                <i class="fas fa-check-circle"></i>
                <div>
                    <span class="ma-stat-label">Approved</span>
                    <span class="ma-stat-value text-success"><?= $stats['approved'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="ma-filters-card">
        <div class="ma-filter-group">
            <label><i class="fas fa-filter"></i> Filter by Status:</label>
            <select class="ma-filter-select" id="statusFilter">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="Approved">Approved</option>
                <option value="Rejected">Rejected</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>
        </div>
        
        <button class="ma-btn-refresh" id="refreshBtn" title="Refresh">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
    </div>

    <!-- Appointments Table Card -->
    <div class="ma-table-card">
        <div class="ma-table-header">
            <h5><i class="fas fa-list"></i> Appointments List</h5>
            <span class="ma-record-count" id="recordCount">Loading...</span>
        </div>
        
        <div class="ma-table-wrapper">
            <table class="ma-table" id="appointmentsTable">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Counselor</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="appointmentsTableBody">
                    <tr>
                        <td colspan="6" class="ma-loading">
                            <div class="ma-spinner"></div>
                            <p>Loading appointments...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- View Appointment Modal -->
<div class="ma-modal" id="viewAppointmentModal">
    <div class="ma-modal-content">
        <div class="ma-modal-header">
            <h5><i class="fas fa-calendar-alt"></i> Appointment Details</h5>
            <button class="ma-modal-close" id="closeModalBtn">&times;</button>
        </div>
        <div class="ma-modal-body" id="appointmentDetailsContent">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>

<!-- My Appointments JavaScript -->
<script src="script/my_appointments.js"></script>