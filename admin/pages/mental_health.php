<?php
/**
 * Mental Health Concerns Page - Admin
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
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments");
    $total_assessments = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE status = 'pending'");
    $pending_review = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments 
                          WHERE severity_level IN ('Severe', 'Moderately Severe')");
    $critical_cases = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE status = 'reviewed'");
    $reviewed = $stmt->fetch()['total'];

} catch (PDOException $e) {
    $total_assessments = 0;
    $pending_review = 0;
    $critical_cases = 0;
    $reviewed = 0;
}

// PHQ-9 Questions
$phq9_questions = [
    1 => "Little interest or pleasure in doing things",
    2 => "Feeling down, depressed, or hopeless",
    3 => "Trouble falling or staying asleep, or sleeping too much",
    4 => "Feeling tired or having little energy",
    5 => "Poor appetite or overeating",
    6 => "Feeling bad about yourself - or that you are a failure or have let yourself or your family down",
    7 => "Trouble concentrating on things, such as reading the newspaper or watching television",
    8 => "Moving or speaking so slowly that other people could have noticed. Or the opposite - being so fidgety or restless that you have been moving around a lot more than usual",
    9 => "Thoughts that you would be better off dead, or of hurting yourself in some way"
];

// GAD-7 Questions
$gad7_questions = [
    1 => "Feeling nervous, anxious, or on edge",
    2 => "Not being able to stop or control worrying",
    3 => "Worrying too much about different things",
    4 => "Trouble relaxing",
    5 => "Being so restless that it is hard to sit still",
    6 => "Becoming easily annoyed or irritable",
    7 => "Feeling afraid, as if something awful might happen"
];
?>

<!-- Mental Health Concerns Content -->
<div class="mh-container">

    <!-- Page Header -->
    <div class="mh-header">
        <div>
            <h2><i class="fas fa-brain me-2"></i>Mental Health Concerns</h2>
            <p class="text-muted">Monitor and manage student mental health assessments</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="mh-stats">
        <div class="stat-card-mh stat-primary-mh">
            <div class="stat-icon-mh">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-info-mh">
                <h3><?= number_format($total_assessments) ?></h3>
                <p>Total Assessments</p>
            </div>
        </div>

        <div class="stat-card-mh stat-warning-mh">
            <div class="stat-icon-mh">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="stat-info-mh">
                <h3><?= number_format($pending_review) ?></h3>
                <p>Pending Review</p>
            </div>
        </div>

        <div class="stat-card-mh stat-danger-mh">
            <div class="stat-icon-mh">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info-mh">
                <h3><?= number_format($critical_cases) ?></h3>
                <p>Critical Cases</p>
            </div>
        </div>

        <div class="stat-card-mh stat-success-mh">
            <div class="stat-icon-mh">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info-mh">
                <h3><?= number_format($reviewed) ?></h3>
                <p>Reviewed</p>
            </div>
        </div>
    </div>

    <!-- Critical Alert -->
    <?php if ($critical_cases > 0): ?>
    <div class="mh-alert">
        <div class="alert-critical-mh">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong><?= $critical_cases ?> Critical Case(s) Require Immediate Attention!</strong>
                <p>Students with severe/moderately severe scores need counseling intervention.</p>
            </div>
            <button class="btn-view-critical" id="btnViewCritical">View Critical</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filters & Search -->
    <div class="mh-filters">
        <div class="filter-group-mh">
            <div class="search-box-mh">
                <i class="fas fa-search"></i>
                <input type="text" id="searchMH" placeholder="Search student name or number...">
            </div>

            <select class="filter-select-mh" id="filterType">
                <option value="">All Types</option>
                <option value="PHQ-9">PHQ-9 (Depression)</option>
                <option value="GAD-7">GAD-7 (Anxiety)</option>
            </select>

            <select class="filter-select-mh" id="filterSeverity">
                <option value="">All Severity</option>
                <option value="Minimal">Minimal</option>
                <option value="Mild">Mild</option>
                <option value="Moderate">Moderate</option>
                <option value="Moderately Severe">Moderately Severe</option>
                <option value="Severe">Severe</option>
            </select>

            <select class="filter-select-mh" id="filterStatus">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="reviewed">Reviewed</option>
                <option value="forwarded">Forwarded</option>
            </select>

            <select class="filter-select-mh" id="filterSentToCounselor">
                <option value="">Sent to Counselor</option>
                <option value="1">Yes</option>
                <option value="0">No</option>
            </select>

            <button class="btn-reset-filter-mh" id="btnResetFilterMH">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>
    </div>

    <!-- Assessments Table -->
    <div class="mh-table-container">
        <div class="table-responsive">
            <table class="mh-table" id="mhTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Type</th>
                        <th>Score</th>
                        <th>Severity</th>
                        <th>Sent to Counselor</th>
                        <th>Assigned Counselor</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="mhTableBody">
                    <tr>
                        <td colspan="10" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading assessments...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-container-mh" id="paginationContainerMH">
            <!-- Pagination loaded via JS -->
        </div>
    </div>

</div>

<!-- View Assessment Modal -->
<div class="modal fade" id="viewAssessmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-clipboard-list me-2"></i>Mental Health Assessment Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewAssessmentContent">
                <!-- Content loaded via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnPrintAssessment">
                    <i class="fas fa-print me-2"></i>Print
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Counselor Modal -->
<div class="modal fade" id="assignCounselorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-md me-2"></i>Assign Counselor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="assignCounselorForm">
                    <input type="hidden" id="assignAssessmentId" name="assessment_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <input type="text" class="form-control" id="assignStudentName" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Assessment Details</label>
                        <input type="text" class="form-control" id="assignAssessmentDetails" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Select Counselor <span class="text-danger">*</span></label>
                        <select class="form-select" id="assignCounselorSelect" name="counselor_id" required>
                            <option value="">Choose counselor...</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Remarks (Optional)</label>
                        <textarea class="form-control" id="assignRemarks" name="remarks" rows="3" placeholder="Additional notes..."></textarea>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="notifyCounselor" name="notify_counselor" checked>
                        <label class="form-check-label" for="notifyCounselor">
                            Send notification to counselor
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveAssignment">
                    <i class="fas fa-user-plus me-2"></i>Assign Counselor
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-flag me-2"></i>Update Assessment Status
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="updateStatusForm">
                    <input type="hidden" id="statusAssessmentId" name="assessment_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Status</label>
                        <input type="text" class="form-control" id="currentStatus" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="newStatus" name="status" required>
                            <option value="">Select status...</option>
                            <option value="pending">Pending</option>
                            <option value="reviewed">Reviewed</option>
                            <option value="forwarded">Forwarded</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea class="form-control" id="statusRemarks" name="remarks" rows="3" placeholder="Add remarks about status change..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveStatus">
                    <i class="fas fa-check me-2"></i>Update Status
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Store questions as JSON for JS -->
<script>
    const PHQ9_QUESTIONS = <?= json_encode($phq9_questions) ?>;
    const GAD7_QUESTIONS = <?= json_encode($gad7_questions) ?>;
</script>

<!-- Load Mental Health CSS & JS -->
<link rel="stylesheet" href="style/mental_health.css">
<script src="script/mental_health.js"></script>