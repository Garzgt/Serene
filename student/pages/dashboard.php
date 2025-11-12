<?php
/**
 * Student Dashboard Page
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

    // Get dashboard statistics
    // Total Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $total_concerns = $stmt->fetch()['total'];

    // Pending Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ? AND status = 'Pending'");
    $stmt->execute([$student_id]);
    $pending_concerns = $stmt->fetch()['total'];

    // Resolved Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ? AND status = 'Resolved'");
    $stmt->execute([$student_id]);
    $resolved_concerns = $stmt->fetch()['total'];

    // Total Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $total_appointments = $stmt->fetch()['total'];

    // Pending Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE student_id = ? AND status = 'Pending'");
    $stmt->execute([$student_id]);
    $pending_appointments = $stmt->fetch()['total'];

    // Approved Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE student_id = ? AND status = 'Approved'");
    $stmt->execute([$student_id]);
    $approved_appointments = $stmt->fetch()['total'];

    // Mental Health Assessments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $total_assessments = $stmt->fetch()['total'];

    // Latest Assessment
    $stmt = $conn->prepare("
        SELECT assessment_type, total_score, severity_level, submitted_at 
        FROM tbl_mental_health_assessments 
        WHERE student_id = ? 
        ORDER BY submitted_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$student_id]);
    $latest_assessment = $stmt->fetch();

} catch (PDOException $e) {
    $total_concerns = 0;
    $pending_concerns = 0;
    $resolved_concerns = 0;
    $total_appointments = 0;
    $pending_appointments = 0;
    $approved_appointments = 0;
    $total_assessments = 0;
    $latest_assessment = null;
}
?>

<!-- Dashboard CSS -->
<link rel="stylesheet" href="style/dashboard.css">

<!-- Dashboard Content -->
<div class="student-dashboard-page">

    <!-- Welcome Section -->
    <div class="student-dashboard-welcome">
        <div class="student-dashboard-welcome-content">
            <h4>Welcome back, <?= htmlspecialchars($_SESSION['first_name'] ?? 'Student') ?>! 👋</h4>
            <p>Here's your mental health and counseling overview</p>
        </div>
        <div class="student-dashboard-welcome-actions">
            <button class="btn btn-maroon quick-action-btn" data-page="mental-health-checker">
                <i class="fas fa-brain me-2"></i>Take Assessment
            </button>
            <button class="btn btn-outline-maroon quick-action-btn" data-page="submit-concern">
                <i class="fas fa-comment-medical me-2"></i>Submit Concern
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <!-- Concerns Card -->
        <div class="col-md-3 col-sm-6">
            <div class="student-dashboard-stat-card bg-primary">
                <div class="student-dashboard-stat-icon">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div class="student-dashboard-stat-info">
                    <h6>My Concerns</h6>
                    <h3><?= $total_concerns ?></h3>
                    <p><?= $pending_concerns ?> pending</p>
                </div>
            </div>
        </div>

        <!-- Appointments Card -->
        <div class="col-md-3 col-sm-6">
            <div class="student-dashboard-stat-card bg-success">
                <div class="student-dashboard-stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="student-dashboard-stat-info">
                    <h6>Appointments</h6>
                    <h3><?= $total_appointments ?></h3>
                    <p><?= $pending_appointments ?> pending</p>
                </div>
            </div>
        </div>

        <!-- Mental Health Card -->
        <div class="col-md-3 col-sm-6">
            <div class="student-dashboard-stat-card bg-info">
                <div class="student-dashboard-stat-icon">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="student-dashboard-stat-info">
                    <h6>Assessments</h6>
                    <h3><?= $total_assessments ?></h3>
                    <p>Total taken</p>
                </div>
            </div>
        </div>

        <!-- Resolved Card -->
        <div class="col-md-3 col-sm-6">
            <div class="student-dashboard-stat-card bg-warning">
                <div class="student-dashboard-stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="student-dashboard-stat-info">
                    <h6>Resolved</h6>
                    <h3><?= $resolved_concerns ?></h3>
                    <p>Concerns closed</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Assessment Alert -->
    <?php if ($latest_assessment): 
        $severity_class = 'info';
        if ($latest_assessment['severity_level'] == 'Severe' || $latest_assessment['severity_level'] == 'Moderately Severe') {
            $severity_class = 'danger';
        } elseif ($latest_assessment['severity_level'] == 'Moderate') {
            $severity_class = 'warning';
        }
    ?>
    <div class="alert alert-<?= $severity_class ?> student-dashboard-alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-brain fa-2x me-3"></i>
            <div class="flex-grow-1">
                <strong>Latest Mental Health Assessment</strong>
                <p class="mb-0">
                    <?= $latest_assessment['assessment_type'] ?> - 
                    Score: <?= $latest_assessment['total_score'] ?> 
                    (<?= $latest_assessment['severity_level'] ?>) - 
                    <?= date('M d, Y', strtotime($latest_assessment['submitted_at'])) ?>
                </p>
            </div>
            <button class="btn btn-sm btn-outline-maroon quick-action-btn" data-page="mental-health-checker">
                View Details
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Activity Section -->
    <div class="row g-4">
        <!-- Recent Concerns -->
        <div class="col-lg-6">
            <div class="student-dashboard-card">
                <div class="student-dashboard-card-header">
                    <h5><i class="fas fa-comment-dots me-2"></i>Recent Concerns</h5>
                    <button class="btn btn-sm btn-link quick-action-btn" data-page="my-submissions">View All</button>
                </div>
                <div class="student-dashboard-card-body">
                    <div id="recentConcernsTable">
                        <div class="text-center py-3">
                            <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                            <p class="text-muted mt-2">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="col-lg-6">
            <div class="student-dashboard-card">
                <div class="student-dashboard-card-header">
                    <h5><i class="fas fa-calendar-check me-2"></i>Upcoming Appointments</h5>
                    <button class="btn btn-sm btn-link quick-action-btn" data-page="my-appointments">View All</button>
                </div>
                <div class="student-dashboard-card-body">
                    <div id="upcomingAppointmentsTable">
                        <div class="text-center py-3">
                            <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                            <p class="text-muted mt-2">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Dashboard JavaScript -->
<script src="script/dashboard.js"></script>