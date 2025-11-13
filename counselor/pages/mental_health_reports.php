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
?>

<!-- Mental Health Reports Container -->
<div class="counselor-mental-health-container">

    <!-- Page Header -->
    <div class="mh-page-header">
        <div class="header-content">
            <h3><i class="fas fa-brain me-2"></i>Mental Health Reports</h3>
            <p class="text-muted mb-0">Monitor and review student mental health assessments</p>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="mh-filters-card">
        <div class="row g-3">
            <!-- Search Box -->
            <div class="col-md-4">
                <div class="filter-group">
                    <label><i class="fas fa-search me-1"></i> Search Student</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="searchInput" 
                        placeholder="Search by name or student number...">
                </div>
            </div>

            <!-- Assessment Type Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-filter me-1"></i> Assessment Type</label>
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="PHQ-9">PHQ-9 (Depression)</option>
                        <option value="GAD-7">GAD-7 (Anxiety)</option>
                    </select>
                </div>
            </div>

            <!-- Severity Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-exclamation-triangle me-1"></i> Severity</label>
                    <select class="form-select" id="filterSeverity">
                        <option value="">All Levels</option>
                        <option value="Severe">Severe</option>
                        <option value="Moderately Severe">Moderately Severe</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Mild">Mild</option>
                        <option value="Minimal">Minimal</option>
                    </select>
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tasks me-1"></i> Status</label>
                    <select class="form-select" id="filterStatus">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="reviewed">Reviewed</option>
                        <option value="forwarded">Forwarded</option>
                    </select>
                </div>
            </div>

            <!-- Refresh Button -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label class="d-block opacity-0">Refresh</label>
                    <button class="btn btn-maroon w-100" id="refreshBtn">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="mh-stats-row">
        <div class="mh-stat-card stat-total">
            <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
            <div class="stat-info">
                <h4 id="statTotal">0</h4>
                <p>Total Assessments</p>
            </div>
        </div>
        <div class="mh-stat-card stat-critical">
            <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-info">
                <h4 id="statCritical">0</h4>
                <p>Critical Cases</p>
            </div>
        </div>
        <div class="mh-stat-card stat-pending">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h4 id="statPending">0</h4>
                <p>Pending Review</p>
            </div>
        </div>
        <div class="mh-stat-card stat-reviewed">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h4 id="statReviewed">0</h4>
                <p>Reviewed</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="mh-table-card">
        <div class="table-responsive" id="assessmentsTableContainer">
            <!-- Loading State -->
            <div class="text-center py-5">
                <div class="spinner-border text-maroon" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading mental health reports...</p>
            </div>
        </div>
    </div>

</div>

<!-- View Assessment Details Modal -->
<div class="modal fade" id="viewAssessmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-brain me-2"></i>Assessment Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="assessmentDetailsContent">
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