<?php
/**
 * Incident Management Page - Admin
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

// Get statistics
try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_incidents");
    $total_incidents = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_incidents WHERE status = 'Submitted'");
    $pending_review = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_incidents WHERE incident_category = 'Critical'");
    $critical_incidents = $stmt->fetch()['total'];

} catch (PDOException $e) {
    $total_incidents = 0;
    $pending_review = 0;
    $critical_incidents = 0;
}
?>

<!-- Incident Management Content -->
<div class="incidents-container">

    <!-- Page Header -->
    <div class="incidents-header">
        <div>
            <h2><i class="fas fa-file-alt me-2"></i>Incident Management</h2>
            <p class="text-muted">Monitor and manage all incident reports</p>
        </div>
        <button class="btn-create-incident" id="btnCreateIncident">
            <i class="fas fa-plus me-2"></i>Create New Incident
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="incidents-stats">
        <div class="stat-card-incident stat-primary">
            <div class="stat-icon-incident">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-info-incident">
                <h3><?= number_format($total_incidents) ?></h3>
                <p>Total Incidents</p>
            </div>
        </div>

        <div class="stat-card-incident stat-warning">
            <div class="stat-icon-incident">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info-incident">
                <h3><?= number_format($pending_review) ?></h3>
                <p>Pending Review</p>
            </div>
        </div>

        <div class="stat-card-incident stat-danger">
            <div class="stat-icon-incident">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info-incident">
                <h3><?= number_format($critical_incidents) ?></h3>
                <p>Critical Cases</p>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="incidents-filters">
        <div class="filter-group">
            <div class="search-box-incident">
                <i class="fas fa-search"></i>
                <input type="text" id="searchIncidents" placeholder="Search student, counselor, type...">
            </div>

            <select class="filter-select" id="filterStatus">
                <option value="">All Status</option>
                <option value="Draft">Draft</option>
                <option value="Submitted">Submitted</option>
                <option value="Under Review">Under Review</option>
                <option value="Reviewed">Reviewed</option>
                <option value="Closed">Closed</option>
            </select>

            <select class="filter-select" id="filterType">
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

            <select class="filter-select" id="filterCategory">
                <option value="">All Categories</option>
                <option value="Minor">Minor</option>
                <option value="Moderate">Moderate</option>
                <option value="Major">Major</option>
                <option value="Critical">Critical</option>
            </select>

            <button class="btn-reset-filter" id="btnResetFilter">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>
    </div>

    <!-- Incidents Table -->
    <div class="incidents-table-container">
        <div class="table-responsive">
            <table class="incidents-table" id="incidentsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Counselor</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="incidentsTableBody">
                    <!-- Data loaded via AJAX -->
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading incidents...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-container" id="paginationContainer">
            <!-- Pagination loaded via JS -->
        </div>
    </div>

</div>

<!-- Create/Edit Incident Modal -->
<div class="modal fade" id="incidentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="incidentModalTitle">
                    <i class="fas fa-file-alt me-2"></i>Create New Incident
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="incidentForm">
                    <input type="hidden" id="incidentId" name="incident_id">

                    <!-- Basic Information -->
                    <div class="form-section">
                        <h6 class="section-title"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student <span class="text-danger">*</span></label>
                                <select class="form-select" id="studentId" name="student_id" required>
                                    <option value="">Select Student</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigned Counselor <span class="text-danger">*</span></label>
                                <select class="form-select" id="counselorId" name="counselor_id" required>
                                    <option value="">Select Counselor</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Incident Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="incidentType" name="incident_type" required>
                                    <option value="">Select Type</option>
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

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="incidentCategory" name="incident_category" required>
                                    <option value="">Select Category</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Moderate">Moderate</option>
                                    <option value="Major">Major</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Incident <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="incidentDate" name="incident_date" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Time of Incident</label>
                                <input type="time" class="form-control" id="incidentTime" name="incident_time">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" id="incidentLocation" name="incident_location" placeholder="e.g., Cafeteria, Classroom 101">
                        </div>
                    </div>

                    <!-- Incident Details -->
                    <div class="form-section">
                        <h6 class="section-title"><i class="fas fa-align-left me-2"></i>Incident Details</h6>

                        <div class="mb-3">
                            <label class="form-label">Description/Narrative <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="incidentDescription" name="description" rows="4" required placeholder="Detailed description of what happened..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Action Taken</label>
                            <textarea class="form-control" id="actionTaken" name="action_taken" rows="3" placeholder="What actions were taken to address the incident..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Witnesses</label>
                            <textarea class="form-control" id="witnesses" name="witnesses" rows="2" placeholder="List of witnesses (if any)..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="2" placeholder="Additional remarks or notes..."></textarea>
                        </div>
                    </div>

                    <!-- Persons Involved -->
                    <div class="form-section">
                        <h6 class="section-title">
                            <i class="fas fa-users me-2"></i>Persons Involved
                            <button type="button" class="btn-add-person" id="btnAddPerson">
                                <i class="fas fa-plus"></i> Add Person
                            </button>
                        </h6>
                        <div id="personsContainer">
                            <!-- Persons will be added dynamically -->
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="form-section">
                        <h6 class="section-title"><i class="fas fa-flag me-2"></i>Status</h6>
                        <div class="mb-3">
                            <label class="form-label">Report Status</label>
                            <select class="form-select" id="incidentStatus" name="status">
                                <option value="Draft">Draft</option>
                                <option value="Submitted" selected>Submitted</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Reviewed">Reviewed</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveIncident">
                    <i class="fas fa-save me-2"></i>Save Incident
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Incident Modal -->
<div class="modal fade" id="viewIncidentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-eye me-2"></i>Incident Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewIncidentContent">
                <!-- Content loaded via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnPrintIncident">
                    <i class="fas fa-print me-2"></i>Print
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load Incidents CSS & JS -->
<link rel="stylesheet" href="style/incidents.css">
<script src="script/incidents.js"></script>