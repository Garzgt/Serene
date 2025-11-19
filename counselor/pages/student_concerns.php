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

<!-- Student Concerns Container -->
<div class="counselor-concerns-container">

    <!-- Page Header -->
    <div class="concerns-page-header">
        <div class="header-content">
            <h3><i class="fas fa-comment-dots me-2"></i>Student Concerns</h3>
            <p class="mb-0">Manage and respond to student concerns</p>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="concerns-filters-card">
        <div class="row g-3">
            <!-- Search Box -->
            <div class="col-md-4">
                <div class="filter-group">
                    <label><i class="fas fa-search me-1"></i> Search</label>
                    <input
                        type="text"
                        class="form-control"
                        id="searchInput"
                        placeholder="Search student name or concern...">
                </div>
            </div>

            <!-- Concern Type Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tag me-1"></i> Type</label>
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="Academic">Academic</option>
                        <option value="Personal">Personal</option>
                        <option value="Social">Social</option>
                        <option value="Family">Family</option>
                        <option value="Financial">Financial</option>
                        <option value="Mental Health">Mental Health</option>
                        <option value="Career">Career</option>
                        <option value="Relationship">Relationship</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
            </div>

            <!-- Urgency Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-exclamation-circle me-1"></i> Urgency</label>
                    <select class="form-select" id="filterUrgency">
                        <option value="">All Levels</option>
                        <option value="Critical">Critical</option>
                        <option value="High">High</option>
                        <option value="Medium">Medium</option>
                        <option value="Low">Low</option>
                    </select>
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tasks me-1"></i> Status</label>
                    <select class="form-select" id="filterStatus">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="On Hold">On Hold</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Closed">Closed</option>
                        <option value="Cancelled">Cancelled</option>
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
    <div class="concerns-stats-row">
        <div class="concern-stat-card stat-total">
            <div class="stat-icon"><i class="fas fa-comments"></i></div>
            <div class="stat-info">
                <h4 id="statTotal">0</h4>
                <p>Total Concerns</p>
            </div>
        </div>
        <div class="concern-stat-card stat-critical">
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stat-info">
                <h4 id="statCritical">0</h4>
                <p>Critical</p>
            </div>
        </div>
        <div class="concern-stat-card stat-pending">
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="stat-info">
                <h4 id="statPending">0</h4>
                <p>Pending</p>
            </div>
        </div>
        <div class="concern-stat-card stat-in-progress">
            <div class="stat-icon"><i class="fas fa-spinner"></i></div>
            <div class="stat-info">
                <h4 id="statInProgress">0</h4>
                <p>In Progress</p>
            </div>
        </div>
        <div class="concern-stat-card stat-on-hold">
            <div class="stat-icon">
                <!-- ✅ Unicode Pause Icon as Fallback -->
                <span style="font-size: 28px; font-weight: bold; color: white;">⏸</span>
            </div>
            <div class="stat-info">
                <h4 id="statOnHold">0</h4>
                <p>On Hold</p>
            </div>
        </div>
        <div class="concern-stat-card stat-resolved">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h4 id="statResolved">0</h4>
                <p>Resolved</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="concerns-table-card">
        <div class="table-responsive" id="concernsTableContainer">
            <!-- Loading State -->
            <div class="text-center py-5">
                <div class="spinner-border text-maroon" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading student concerns...</p>
            </div>
        </div>
    </div>

</div>

<!-- View Concern Details Modal -->
<div class="modal fade" id="viewConcernModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-comment-dots me-2"></i>Concern Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="concernDetailsContent">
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