<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$counselor_id = $_SESSION['counselor_id'] ?? 0;
$counselor_name = ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '');
?>

<!-- Dashboard Container -->
<div class="counselor-dashboard-container">

    <!-- Welcome Header -->
    <div class="dashboard-welcome-header">
        <div class="welcome-content">
            <h2>Welcome back, <span class="text-maroon"><?= htmlspecialchars($_SESSION['first_name'] ?? 'Counselor') ?></span>!</h2>
            <p class="text-muted">Here's what's happening with your students today.</p>
        </div>
        <div class="welcome-date">
            <i class="fas fa-calendar-day"></i>
            <span id="currentDate"></span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="dashboard-stats-grid" id="statsCards">
        <!-- Loading State -->
        <div class="col-12 text-center py-4">
            <div class="spinner-border text-maroon" role="status">
                <span class="visually-hidden">Loading statistics...</span>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="dashboard-content-grid">

        <!-- Flagged Mental Health Reports -->
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h5><i class="fas fa-brain text-danger me-2"></i>Critical Mental Health Cases</h5>
                <button class="btn-refresh" data-refresh="flagged" title="Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
            <div class="dashboard-card-body" id="flaggedAssessmentsTable">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                    <p class="small text-muted mt-2">Loading...</p>
                </div>
            </div>
        </div>

        <!-- Recent Student Concerns -->
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h5><i class="fas fa-comment-dots text-primary me-2"></i>Recent Student Concerns</h5>
                <button class="btn-refresh" data-refresh="concerns" title="Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
            <div class="dashboard-card-body" id="recentConcernsTable">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                    <p class="small text-muted mt-2">Loading...</p>
                </div>
            </div>
        </div>

        <!-- Upcoming Appointments -->
        <div class="dashboard-card">
            <div class="dashboard-card-header">
                <h5><i class="fas fa-calendar-check text-success me-2"></i>Upcoming Appointments</h5>
                <button class="btn-refresh" data-refresh="appointments" title="Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
            <div class="dashboard-card-body" id="upcomingAppointmentsTable">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                    <p class="small text-muted mt-2">Loading...</p>
                </div>
            </div>
        </div>

    </div>

</div>