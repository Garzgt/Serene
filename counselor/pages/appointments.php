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

<!-- Appointments Container -->
<div class="counselor-appointments-container">

    <!-- Page Header -->
    <div class="appointments-page-header">
        <div class="header-content">
            <h3><i class="fas fa-calendar-check me-2"></i>Appointments Management</h3>
            <p class="mb-0">Manage and track student counseling appointments</p>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="appointments-filters-card">
        <div class="row g-3">
            <!-- Search Box -->
            <div class="col-md-3">
                <div class="filter-group">
                    <label><i class="fas fa-search me-1"></i> Search</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="searchInput" 
                        placeholder="Search student or reason...">
                </div>
            </div>

            <!-- Date Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-calendar me-1"></i> Date Range</label>
                    <select class="form-select" id="filterDate">
                        <option value="">All Dates</option>
                        <option value="today">Today</option>
                        <option value="tomorrow">Tomorrow</option>
                        <option value="this_week">This Week</option>
                        <option value="next_week">Next Week</option>
                        <option value="this_month">This Month</option>
                    </select>
                </div>
            </div>

            <!-- Appointment Type Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tag me-1"></i> Type</label>
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="Initial Consultation">Initial Consultation</option>
                        <option value="Follow-up">Follow-up</option>
                        <option value="Crisis Intervention">Crisis Intervention</option>
                        <option value="Academic Advising">Academic Advising</option>
                        <option value="Career Counseling">Career Counseling</option>
                        <option value="Others">Others</option>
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
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                        <option value="No Show">No Show</option>
                    </select>
                </div>
            </div>

            <!-- Mode Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-video me-1"></i> Mode</label>
                    <select class="form-select" id="filterMode">
                        <option value="">All Modes</option>
                        <option value="Face-to-face">Face-to-face</option>
                        <option value="Online">Online</option>
                        <option value="Phone Call">Phone Call</option>
                    </select>
                </div>
            </div>

            <!-- Refresh Button -->
            <div class="col-md-1">
                <div class="filter-group">
                    <label class="d-block opacity-0">Refresh</label>
                    <button class="btn btn-maroon w-100" id="refreshBtn">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="appointments-stats-row">
        <div class="appointment-stat-card stat-total">
            <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
            <div class="stat-info">
                <h4 id="statTotal">0</h4>
                <p>Total</p>
            </div>
        </div>
        <div class="appointment-stat-card stat-today">
            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-info">
                <h4 id="statToday">0</h4>
                <p>Today</p>
            </div>
        </div>
        <div class="appointment-stat-card stat-pending">
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="stat-info">
                <h4 id="statPending">0</h4>
                <p>Pending</p>
            </div>
        </div>
        <div class="appointment-stat-card stat-approved">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h4 id="statApproved">0</h4>
                <p>Approved</p>
            </div>
        </div>
        <div class="appointment-stat-card stat-completed">
            <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
            <div class="stat-info">
                <h4 id="statCompleted">0</h4>
                <p>Completed</p>
            </div>
        </div>
    </div>

    <!-- Appointments Tabs -->
    <div class="appointments-tabs-container">
        <ul class="nav nav-tabs appointments-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#pendingTab">
                    <i class="fas fa-clock me-1"></i> Pending Requests
                    <span class="badge bg-warning ms-1" id="pendingCount">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#upcomingTab">
                    <i class="fas fa-calendar-check me-1"></i> Upcoming
                    <span class="badge bg-info ms-1" id="upcomingCount">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#allTab">
                    <i class="fas fa-list me-1"></i> All Appointments
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Pending Tab -->
            <div class="tab-pane fade show active" id="pendingTab">
                <div class="appointments-table-card">
                    <div class="table-responsive" id="pendingTableContainer">
                        <div class="text-center py-5">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Tab -->
            <div class="tab-pane fade" id="upcomingTab">
                <div class="appointments-table-card">
                    <div class="table-responsive" id="upcomingTableContainer">
                        <div class="text-center py-5">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- All Tab -->
            <div class="tab-pane fade" id="allTab">
                <div class="appointments-table-card">
                    <div class="table-responsive" id="allTableContainer">
                        <div class="text-center py-5">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- View Appointment Details Modal -->
<div class="modal fade" id="viewAppointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-calendar-check me-2"></i>Appointment Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="appointmentDetailsContent">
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