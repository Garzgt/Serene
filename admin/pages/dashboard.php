<?php
/**
 * Admin Dashboard Page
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

// ============================================
// GET DASHBOARD STATISTICS
// ============================================

try {
    // Total Students
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_students");
    $total_students = $stmt->fetch()['total'];

    // Total Counselors
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_counselors");
    $total_counselors = $stmt->fetch()['total'];

    // Total Admins
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE role = 'admin'");
    $total_admins = $stmt->fetch()['total'];

    // Total Users
    $total_users = $total_students + $total_counselors + $total_admins;

    // Total Incidents
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_incidents");
    $total_incidents = $stmt->fetch()['total'];

    // Total Student Concerns
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns");
    $total_concerns = $stmt->fetch()['total'];

    // Pending Concerns
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'Pending'");
    $pending_concerns = $stmt->fetch()['total'];

    // Total Active Cases
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'Active'");
    $total_active_cases = $stmt->fetch()['total'];

    // Pending Appointments
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_appointments WHERE status = 'Pending'");
    $pending_appointments = $stmt->fetch()['total'];

    // ============================================
    // RECENT ACTIVITIES (Last 5)
    // ============================================
    $stmt = $conn->query("
        SELECT 
            'concern' as type,
            sc.concern_id as id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            sc.concern_type as title,
            sc.status,
            sc.urgency,
            sc.submitted_at as created_at
        FROM tbl_student_concerns sc
        JOIN tbl_students s ON sc.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        ORDER BY sc.submitted_at DESC
        LIMIT 5
    ");
    $recent_concerns = $stmt->fetchAll();

    // ============================================
    // CONCERNS BY STATUS (For Chart)
    // ============================================
    $stmt = $conn->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM tbl_student_concerns
        GROUP BY status
    ");
    $concerns_by_status = $stmt->fetchAll();

} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error loading dashboard data: ' . $e->getMessage() . '</div>';
    exit;
}
?>

<!-- Dashboard Content -->
<div class="dashboard-container">

    <!-- Welcome Header -->
    <div class="dashboard-welcome">
        <div>
            <h2>Welcome back, <?= htmlspecialchars($_SESSION['first_name']) ?>! 👋</h2>
            <p style="color: white; opacity: 0.95;">Here's what's happening with your system today.</p>
        </div>
        <div class="dashboard-date">
            <i class="fas fa-calendar-alt"></i>
            <span><?= date('l, F j, Y') ?></span>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="dashboard-stats">
        <div class="stat-card stat-card-primary">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= number_format($total_users) ?></h3>
                <p class="stat-label">Total Users</p>
                <small class="stat-detail"><?= $total_students ?> Students | <?= $total_counselors ?> Counselors</small>
            </div>
        </div>

        <div class="stat-card stat-card-warning">
            <div class="stat-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= number_format($total_incidents) ?></h3>
                <p class="stat-label">Total Incidents</p>
                <small class="stat-detail">All incident reports</small>
            </div>
        </div>

        <div class="stat-card stat-card-info">
            <div class="stat-icon">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= number_format($total_concerns) ?></h3>
                <p class="stat-label">Student Concerns</p>
                <small class="stat-detail"><?= $pending_concerns ?> Pending</small>
            </div>
        </div>

        <div class="stat-card stat-card-success">
            <div class="stat-icon">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="stat-content">
                <h3 class="stat-number"><?= number_format($total_active_cases) ?></h3>
                <p class="stat-label">Active Cases</p>
                <small class="stat-detail">Ongoing counseling</small>
            </div>
        </div>
    </div>

    <!-- Alert Cards for Critical Items -->
    <div class="dashboard-alerts">
        <?php if ($pending_appointments > 0): ?>
        <div class="alert-card alert-warning-custom">
            <i class="fas fa-calendar-check"></i>
            <div>
                <strong><?= $pending_appointments ?> Pending Appointment(s)</strong>
                <p>Appointments waiting for counselor approval.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid">

        <!-- Recent Concerns -->
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-comment-dots me-2"></i>Recent Student Concerns</h5>
                <a href="#student-concerns" class="quick-action-btn" data-page="student-concerns">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_concerns)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No recent concerns</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recent_concerns as $concern): 
                            $urgency_class = strtolower($concern['urgency']);
                            $status_class = strtolower(str_replace(' ', '-', $concern['status']));
                        ?>
                        <div class="activity-item">
                            <div class="activity-icon bg-primary">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="activity-content">
                                <h6><?= htmlspecialchars($concern['student_name']) ?></h6>
                                <p><?= htmlspecialchars($concern['title']) ?></p>
                                <div class="activity-meta">
                                    <span class="badge bg-<?= $status_class ?>"><?= $concern['status'] ?></span>
                                    <span class="badge bg-<?= $urgency_class ?>"><?= $concern['urgency'] ?></span>
                                    <span class="text-muted"><?= date('M j, Y', strtotime($concern['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Charts Row with Side Stats -->
    <div class="dashboard-charts-wrapper">
        
        <!-- LEFT: Concerns Status Chart -->
        <div class="dashboard-card chart-card">
            <div class="card-header">
                <h5><i class="fas fa-chart-pie me-2"></i>Concerns by Status</h5>
            </div>
            <div class="card-body">
                <canvas id="concernsStatusChart"></canvas>
            </div>
        </div>

        <!-- RIGHT: Quick Stats Vertical Cards -->
        <div class="dashboard-quick-stats">
            <div class="quick-stat-card stat-success">
                <div class="quick-stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="quick-stat-content">
                    <strong><?= $pending_appointments ?></strong>
                    <span>Pending Appointments</span>
                </div>
            </div>

            <div class="quick-stat-card stat-info">
                <div class="quick-stat-icon">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div class="quick-stat-content">
                    <strong><?= $pending_concerns ?></strong>
                    <span>Pending Concerns</span>
                </div>
            </div>

            <div class="quick-stat-card stat-primary">
                <div class="quick-stat-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="quick-stat-content">
                    <strong><?= $total_active_cases ?></strong>
                    <span>Active Cases</span>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- ============================================
     SCRIPTS AND DATA
     ============================================ -->

<!-- Pass data to JavaScript -->
<script>
console.log('🔍 DEBUG: Dashboard PHP loaded');
console.log('📊 Concerns data:', <?= json_encode($concerns_by_status) ?>);

// Make data globally available
const concernsStatusData = <?= json_encode($concerns_by_status) ?>;

// Debug: Check if jQuery is loaded
if (typeof jQuery === 'undefined') {
    console.error('❌ jQuery is NOT loaded!');
} else {
    console.log('✅ jQuery loaded:', jQuery.fn.jquery);
}
</script>

<!-- Load Dashboard CSS -->
<link rel="stylesheet" href="style/dashboard.css">

<!-- Load Chart.js FIRST (Critical for chart rendering) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Debug: Check if Chart.js loaded successfully
if (typeof Chart === 'undefined') {
    console.error('❌ Chart.js FAILED to load from CDN!');
} else {
    console.log('✅ Chart.js loaded successfully:', Chart.version);
}
</script>

<!-- Load Dashboard JavaScript AFTER Chart.js -->
<script src="script/dashboard.js"></script>

<!-- Debug: Verify all scripts loaded -->
<script>
console.log('🔍 DEBUG: Script loading order check:');
console.log('  - jQuery:', typeof jQuery !== 'undefined' ? '✅' : '❌');
console.log('  - Chart.js:', typeof Chart !== 'undefined' ? '✅' : '❌');
console.log('  - Canvas element:', document.getElementById('concernsStatusChart') ? '✅' : '❌');
console.log('  - Concerns data:', typeof concernsStatusData !== 'undefined' ? '✅ (' + concernsStatusData.length + ' items)' : '❌');
</script>