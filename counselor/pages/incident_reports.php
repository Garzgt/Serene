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
$counselor_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
?>

<!-- Incident Reports Container -->
<div class="counselor-incidents-container">

    <!-- Page Header -->
    <div class="incidents-page-header">
        <div class="header-content">
            <h3><i class="fas fa-file-alt me-2"></i>Incident Reports</h3>
            <p class="mb-0">Create and manage student incident reports</p>
        </div>
        <button class="btn btn-create-incident" id="createIncidentBtn">
            <i class="fas fa-plus-circle me-2"></i>Create New Report
        </button>
    </div>

    <!-- Filters Section -->
    <div class="incidents-filters-card">
        <div class="row g-3">
            <!-- Search Box -->
            <div class="col-md-4">
                <div class="filter-group">
                    <label><i class="fas fa-search me-1"></i> Search</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="searchInput" 
                        placeholder="Search student, type, or description...">
                </div>
            </div>

            <!-- Incident Type Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tag me-1"></i> Type</label>
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="Academic Advising">Academic Advising</option>
                        <option value="Discipline Concern">Discipline Concern</option>
                        <option value="Behavioral Issue">Behavioral Issue</option>
                        <option value="Mental Health Crisis">Mental Health Crisis</option>
                        <option value="Bullying">Bullying</option>
                        <option value="Harassment">Harassment</option>
                        <option value="Substance Abuse">Substance Abuse</option>
                        <option value="Family Issue">Family Issue</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
            </div>

            <!-- Category Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-exclamation-triangle me-1"></i> Category</label>
                    <select class="form-select" id="filterCategory">
                        <option value="">All Categories</option>
                        <option value="Minor">Minor</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Major">Major</option>
                        <option value="Critical">Critical</option>
                    </select>
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tasks me-1"></i> Status</label>
                    <select class="form-select" id="filterStatus">
                        <option value="">All Status</option>
                        <option value="Draft">Draft</option>
                        <option value="Submitted">Submitted</option>
                        <option value="Under Review">Under Review</option>
                        <option value="Reviewed">Reviewed</option>
                        <option value="Closed">Closed</option>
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
    <div class="incidents-stats-row">
        <div class="incident-stat-card stat-total">
            <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
            <div class="stat-info">
                <h4 id="statTotal">0</h4>
                <p>Total Reports</p>
            </div>
        </div>
        <div class="incident-stat-card stat-draft">
            <div class="stat-icon"><i class="fas fa-edit"></i></div>
            <div class="stat-info">
                <h4 id="statDraft">0</h4>
                <p>Drafts</p>
            </div>
        </div>
        <div class="incident-stat-card stat-submitted">
            <div class="stat-icon"><i class="fas fa-paper-plane"></i></div>
            <div class="stat-info">
                <h4 id="statSubmitted">0</h4>
                <p>Submitted</p>
            </div>
        </div>
        <div class="incident-stat-card stat-critical">
            <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-info">
                <h4 id="statCritical">0</h4>
                <p>Critical</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="incidents-table-card">
        <div class="table-responsive" id="incidentsTableContainer">
            <!-- Loading State -->
            <div class="text-center py-5">
                <div class="spinner-border text-maroon" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading incident reports...</p>
            </div>
        </div>
    </div>

</div>

<!-- Create/Edit Incident Modal -->
<div class="modal fade" id="incidentModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title" id="incidentModalTitle">
                    <i class="fas fa-file-alt me-2"></i>Create Incident Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="incidentForm">
                <div class="modal-body">
                    <!-- PamSU Header for Form -->
                    <div class="form-header-official text-center mb-4">
                        <h6 class="fw-bold">PAMANTASAN NG SILANGAN - STO. TOMAS CAMPUS</h6>
                        <p class="mb-0">Office of Student Affairs</p>
                        <h5 class="mt-2 text-maroon">INCIDENT REPORT FORM</h5>
                    </div>

                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <!-- Date and Time -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label"><i class="fas fa-calendar me-1"></i>Date</label>
                                    <input type="date" class="form-control" id="incidentDate" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><i class="fas fa-clock me-1"></i>Time</label>
                                    <input type="time" class="form-control" id="incidentTime" required>
                                </div>
                            </div>

                            <!-- Student Involved -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-user me-1"></i>Student Involved</label>
                                <select class="form-select" id="studentId" required>
                                    <option value="">Select Student...</option>
                                </select>
                            </div>

                            <!-- Incident Type -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-tag me-1"></i>Nature of Concern</label>
                                <select class="form-select" id="incidentType" required>
                                    <option value="">Select Type...</option>
                                    <option value="Academic Advising">Academic Advising</option>
                                    <option value="Discipline Concern">Discipline Concern</option>
                                    <option value="Behavioral Issue">Behavioral Issue</option>
                                    <option value="Mental Health Crisis">Mental Health Crisis</option>
                                    <option value="Bullying">Bullying</option>
                                    <option value="Harassment">Harassment</option>
                                    <option value="Substance Abuse">Substance Abuse</option>
                                    <option value="Family Issue">Family Issue</option>
                                    <option value="Others">Others</option>
                                </select>
                            </div>

                            <!-- Incident Category -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-exclamation-triangle me-1"></i>Severity Category</label>
                                <select class="form-select" id="incidentCategory" required>
                                    <option value="">Select Category...</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Moderate">Moderate</option>
                                    <option value="Major">Major</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>

                            <!-- Location -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Location</label>
                                <input type="text" class="form-control" id="incidentLocation" placeholder="Where did the incident occur?" required>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-6">
                            <!-- Narrative Report -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-file-text me-1"></i>Narrative Report of Concern</label>
                                <textarea class="form-control" id="incidentDescription" rows="6" placeholder="Provide detailed description of the incident..." required></textarea>
                            </div>

                            <!-- Action Taken -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-clipboard-check me-1"></i>Action Taken</label>
                                <textarea class="form-control" id="actionTaken" rows="4" placeholder="Describe the immediate action taken..." required></textarea>
                            </div>

                            <!-- Witnesses -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-users me-1"></i>Witnesses (Optional)</label>
                                <input type="text" class="form-control" id="witnesses" placeholder="Names of witnesses, if any">
                            </div>

                            <!-- Remarks -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-comment me-1"></i>Remarks</label>
                                <textarea class="form-control" id="remarks" rows="2" placeholder="Additional notes or remarks"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Prepared By Section -->
                    <div class="prepared-by-section mt-4 pt-3 border-top">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Prepared by:</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($counselor_name) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Position:</label>
                                <input type="text" class="form-control" value="Guidance Counselor" readonly>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="saveDraftBtn">
                        <i class="fas fa-save me-1"></i>Save as Draft
                    </button>
                    <button type="submit" class="btn btn-maroon">
                        <i class="fas fa-paper-plane me-1"></i>Submit Report
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Incident Details Modal -->
<div class="modal fade" id="viewIncidentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-file-alt me-2"></i>Incident Report Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="incidentDetailsContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="printIncidentBtn">
                    <i class="fas fa-print me-1"></i>Print Report
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>