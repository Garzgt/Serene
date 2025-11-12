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

    // Critical Mental Health Cases (Severe/Moderately Severe)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments 
                          WHERE severity_level IN ('Severe', 'Moderately Severe') 
                          AND status = 'pending'");
    $critical_mh_cases = $stmt->fetch()['total'];

    // Pending Appointments
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_appointments WHERE status = 'Pending'");
    $pending_appointments = $stmt->fetch()['total'];

    // Recent Mental Health Assessments (Last 7 days)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments 
                          WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recent_assessments = $stmt->fetch()['total'];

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
    // CRITICAL MENTAL HEALTH CASES (Flagged)
    // ============================================
    $stmt = $conn->query("
        SELECT 
            mha.assessment_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            s.student_number,
            mha.assessment_type,
            mha.total_score,
            mha.severity_level,
            mha.status,
            mha.submitted_at
        FROM tbl_mental_health_assessments mha
        JOIN tbl_students s ON mha.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        WHERE mha.severity_level IN ('Severe', 'Moderately Severe')
        AND mha.status = 'pending'
        ORDER BY mha.submitted_at DESC
        LIMIT 5
    ");
    $critical_mh = $stmt->fetchAll();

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

    // ============================================
    // MENTAL HEALTH SEVERITY DISTRIBUTION
    // ============================================
    $stmt = $conn->query("
        SELECT 
            severity_level,
            COUNT(*) as count
        FROM tbl_mental_health_assessments
        GROUP BY severity_level
        ORDER BY FIELD(severity_level, 'Minimal', 'Mild', 'Moderate', 'Moderately Severe', 'Severe')
    ");
    $mh_severity = $stmt->fetchAll();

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
            <p class="text-muted">Here's what's happening with your system today.</p>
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
        <?php if ($critical_mh_cases > 0): ?>
        <div class="alert-card alert-danger-custom">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong><?= $critical_mh_cases ?> Critical Mental Health Case(s)</strong>
                <p>Students with severe/moderately severe assessments need immediate attention.</p>
            </div>
            <button class="btn btn-sm btn-light" onclick="viewCriticalCases()">View</button>
        </div>
        <?php endif; ?>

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

        <!-- Critical Mental Health Cases -->
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-brain me-2"></i>Critical Mental Health Cases</h5>
                <a href="#mental-health" class="quick-action-btn" data-page="mental-health">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($critical_mh)): ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <p>No critical cases at the moment</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Type</th>
                                    <th>Score</th>
                                    <th>Severity</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($critical_mh as $mh): 
                                    $severity_class = $mh['severity_level'] === 'Severe' ? 'danger' : 'warning';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($mh['student_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($mh['student_number']) ?></small>
                                    </td>
                                    <td><?= $mh['assessment_type'] ?></td>
                                    <td><strong><?= $mh['total_score'] ?></strong></td>
                                    <td><span class="badge bg-<?= $severity_class ?>"><?= $mh['severity_level'] ?></span></td>
                                    <td><?= date('M j, Y', strtotime($mh['submitted_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Charts Row -->
    <div class="dashboard-charts">
        
        <!-- Concerns Status Chart -->
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-chart-pie me-2"></i>Concerns by Status</h5>
            </div>
            <div class="card-body">
                <canvas id="concernsStatusChart"></canvas>
            </div>
        </div>

        <!-- Mental Health Severity Chart -->
        <div class="dashboard-card">
            <div class="card-header">
                <h5><i class="fas fa-chart-bar me-2"></i>Mental Health Severity</h5>
            </div>
            <div class="card-body">
                <canvas id="mhSeverityChart"></canvas>
            </div>
        </div>

    </div>

    <!-- Quick Stats Footer -->
    <div class="dashboard-footer">
        <div class="footer-stat">
            <i class="fas fa-brain text-primary"></i>
            <div>
                <strong><?= $recent_assessments ?></strong>
                <span>Assessments (Last 7 days)</span>
            </div>
        </div>
        <div class="footer-stat">
            <i class="fas fa-calendar-check text-success"></i>
            <div>
                <strong><?= $pending_appointments ?></strong>
                <span>Pending Appointments</span>
            </div>
        </div>
        <div class="footer-stat">
            <i class="fas fa-exclamation-circle text-danger"></i>
            <div>
                <strong><?= $critical_mh_cases ?></strong>
                <span>Critical Cases</span>
            </div>
        </div>
    </div>

</div>

<!-- Pass data to JavaScript -->
<script>
    // Chart Data
    const concernsStatusData = <?= json_encode($concerns_by_status) ?>;
    const mhSeverityData = <?= json_encode($mh_severity) ?>;
</script>

<!-- Load Dashboard JS -->
<link rel="stylesheet" href="style/dashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="script/dashboard.js"></script>