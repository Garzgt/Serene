<?php
/**
 * Active Cases Page - Admin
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
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases");
    $total_cases = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'Active'");
    $active_cases = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'On-hold'");
    $on_hold = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'Follow-up Required'");
    $follow_up = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'Closed'");
    $closed_cases = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE severity IN ('High', 'Critical')");
    $critical_cases = $stmt->fetch()['total'];

} catch (PDOException $e) {
    $total_cases = 0;
    $active_cases = 0;
    $on_hold = 0;
    $follow_up = 0;
    $closed_cases = 0;
    $critical_cases = 0;
}
?>

<!-- Active Cases Content -->
<div class="ac-container">

    <!-- Page Header -->
    <div class="ac-header">
        <div>
            <h2><i class="fas fa-folder-open me-2"></i>Active Cases</h2>
            <p class="text-muted">Monitor and manage ongoing counseling cases</p>
        </div>
        <button class="btn-create-case" id="btnCreateCase">
            <i class="fas fa-plus me-2"></i>Create New Case
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="ac-stats">
        <div class="stat-card-ac stat-primary-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($total_cases) ?></h3>
                <p>Total Cases</p>
            </div>
        </div>

        <div class="stat-card-ac stat-success-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($active_cases) ?></h3>
                <p>Active</p>
            </div>
        </div>

        <div class="stat-card-ac stat-warning-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-pause-circle"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($on_hold) ?></h3>
                <p>On-Hold</p>
            </div>
        </div>

        <div class="stat-card-ac stat-info-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($follow_up) ?></h3>
                <p>Follow-up Required</p>
            </div>
        </div>

        <div class="stat-card-ac stat-secondary-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-archive"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($closed_cases) ?></h3>
                <p>Closed</p>
            </div>
        </div>

        <div class="stat-card-ac stat-danger-ac">
            <div class="stat-icon-ac">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info-ac">
                <h3><?= number_format($critical_cases) ?></h3>
                <p>Critical Severity</p>
            </div>
        </div>
    </div>

    <!-- Critical Alert -->
    <?php if ($critical_cases > 0): ?>
    <div class="ac-alert">
        <div class="alert-critical-ac">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong><?= $critical_cases ?> Critical Case(s) Require Attention!</strong>
                <p>High or critical severity cases need continuous monitoring.</p>
            </div>
            <button class="btn-view-critical-ac" id="btnViewCriticalAC">View Critical</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filters & Search -->
    <div class="ac-filters">
        <div class="filter-group-ac">
            <div class="search-box-ac">
                <i class="fas fa-search"></i>
                <input type="text" id="searchAC" placeholder="Search case number, student, or title...">
            </div>

            <select class="filter-select-ac" id="filterTypeAC">
                <option value="">All Types</option>
                <option value="Mental Health">Mental Health</option>
                <option value="Academic">Academic</option>
                <option value="Behavioral">Behavioral</option>
                <option value="Family">Family</option>
                <option value="Social">Social</option>
                <option value="Crisis">Crisis</option>
                <option value="Others">Others</option>
            </select>

            <select class="filter-select-ac" id="filterSeverityAC">
                <option value="">All Severity</option>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
                <option value="Critical">Critical</option>
            </select>

            <select class="filter-select-ac" id="filterStatusAC">
                <option value="">All Status</option>
                <option value="Active">Active</option>
                <option value="On-hold">On-hold</option>
                <option value="Follow-up Required">Follow-up Required</option>
                <option value="Closed">Closed</option>
                <option value="Referred">Referred</option>
            </select>

            <button class="btn-reset-filter-ac" id="btnResetFilterAC">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>
    </div>

    <!-- Cases Table -->
    <div class="ac-table-container">
        <div class="table-responsive">
            <table class="ac-table" id="acTable">
                <thead>
                    <tr>
                        <th>Case Number</th>
                        <th>Student</th>
                        <th>Counselor</th>
                        <th>Case Title</th>
                        <th>Type</th>
                        <th>Severity</th>
                        <th>Sessions</th>
                        <th>Status</th>
                        <th>Last Update</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="acTableBody">
                    <tr>
                        <td colspan="10" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading cases...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-container-ac" id="paginationContainerAC">
            <!-- Pagination loaded via JS -->
        </div>
    </div>

</div>

<!-- View Case Modal -->
<div class="modal fade" id="viewCaseModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-folder-open me-2"></i>Case Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewCaseContent">
                <!-- Content loaded via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnAddSession">
                    <i class="fas fa-plus me-2"></i>Add Session
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit Case Modal -->
<div class="modal fade" id="caseModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="caseModalTitle">
                    <i class="fas fa-folder-open me-2"></i>Create New Case
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="caseForm">
                    <input type="hidden" id="caseId" name="case_id">

                    <!-- Basic Information -->
                    <div class="form-section-ac">
                        <h6 class="section-title-ac"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Student <span class="text-danger">*</span></label>
                                <select class="form-select" id="studentIdAC" name="student_id" required>
                                    <option value="">Select Student</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigned Counselor <span class="text-danger">*</span></label>
                                <select class="form-select" id="counselorIdAC" name="counselor_id" required>
                                    <option value="">Select Counselor</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Case Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="caseNumber" name="case_number" required placeholder="e.g., CASE-2024-001">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Case Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="caseType" name="case_type" required>
                                    <option value="">Select Type</option>
                                    <option value="Mental Health">Mental Health</option>
                                    <option value="Academic">Academic</option>
                                    <option value="Behavioral">Behavioral</option>
                                    <option value="Family">Family</option>
                                    <option value="Social">Social</option>
                                    <option value="Crisis">Crisis</option>
                                    <option value="Others">Others</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Case Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="caseTitle" name="case_title" required placeholder="Brief title of the case">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Severity <span class="text-danger">*</span></label>
                                <select class="form-select" id="caseSeverity" name="severity" required>
                                    <option value="">Select</option>
                                    <option value="Low">Low</option>
                                    <option value="Medium">Medium</option>
                                    <option value="High">High</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Case Description</label>
                            <textarea class="form-control" id="caseDescription" name="case_description" rows="3" placeholder="Detailed description of the case..."></textarea>
                        </div>
                    </div>

                    <!-- Case Management -->
                    <div class="form-section-ac">
                        <h6 class="section-title-ac"><i class="fas fa-tasks me-2"></i>Case Management</h6>

                        <div class="mb-3">
                            <label class="form-label">Intervention Plan</label>
                            <textarea class="form-control" id="interventionPlan" name="intervention_plan" rows="3" placeholder="Planned interventions and strategies..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Goals</label>
                            <textarea class="form-control" id="caseGoals" name="goals" rows="3" placeholder="Expected outcomes and goals..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Progress Notes</label>
                            <textarea class="form-control" id="caseProgress" name="progress" rows="3" placeholder="Current progress and observations..."></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Next Session Date</label>
                                <input type="date" class="form-control" id="nextSessionDate" name="next_session_date">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="caseStatus" name="status">
                                    <option value="Active" selected>Active</option>
                                    <option value="On-hold">On-hold</option>
                                    <option value="Follow-up Required">Follow-up Required</option>
                                    <option value="Closed">Closed</option>
                                    <option value="Referred">Referred</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveCase">
                    <i class="fas fa-save me-2"></i>Save Case
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Session Modal -->
<div class="modal fade" id="addSessionModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus me-2"></i>Add Session Note
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="sessionForm">
                    <input type="hidden" id="sessionCaseId" name="case_id">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Session Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="sessionDate" name="session_date" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Session Time</label>
                            <input type="time" class="form-control" id="sessionTime" name="session_time">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Session Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="sessionType" name="session_type" required>
                                <option value="">Select Type</option>
                                <option value="Individual">Individual</option>
                                <option value="Group">Group</option>
                                <option value="Family">Family</option>
                                <option value="Online">Online</option>
                                <option value="Phone">Phone</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Duration (minutes)</label>
                            <input type="number" class="form-control" id="sessionDuration" name="duration_minutes" min="15" max="180" placeholder="60">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Attendance Status</label>
                            <select class="form-select" id="attendanceStatus" name="attendance_status">
                                <option value="Present" selected>Present</option>
                                <option value="Absent">Absent</option>
                                <option value="Late">Late</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Student Mood</label>
                            <select class="form-select" id="studentMood" name="student_mood">
                                <option value="">Not assessed</option>
                                <option value="Positive">Positive</option>
                                <option value="Neutral">Neutral</option>
                                <option value="Negative">Negative</option>
                                <option value="Distressed">Distressed</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Session Notes <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="sessionNotes" name="session_notes" rows="4" required placeholder="What was discussed during this session..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Progress Rating (1-10)</label>
                        <input type="range" class="form-range" id="progressRating" name="progress_rating" min="1" max="10" value="5">
                        <div class="d-flex justify-content-between">
                            <small class="text-muted">Poor (1)</small>
                            <strong id="progressRatingValue">5</strong>
                            <small class="text-muted">Excellent (10)</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Homework/Tasks Assigned</label>
                        <textarea class="form-control" id="homeworkAssigned" name="homework_assigned" rows="2" placeholder="Tasks or activities for the student..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Next Session Plan</label>
                        <textarea class="form-control" id="nextSessionPlan" name="next_session_plan" rows="2" placeholder="Plans for the next session..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveSession">
                    <i class="fas fa-save me-2"></i>Save Session
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load Active Cases CSS & JS -->
<link rel="stylesheet" href="style/active_cases.css">
<script src="script/active_cases.js"></script>