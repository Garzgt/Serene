<?php

/**
 * Student Concerns Page - Admin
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
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns");
    $total_concerns = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'Pending'");
    $pending_concerns = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'In Progress'");
    $in_progress = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'Resolved'");
    $resolved_concerns = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE urgency IN ('High', 'Critical')");
    $critical_concerns = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $total_concerns = 0;
    $pending_concerns = 0;
    $in_progress = 0;
    $resolved_concerns = 0;
    $critical_concerns = 0;
}
?>

<!-- Student Concerns Content -->
<div class="sc-container">

    <!-- Page Header -->
    <div class="sc-header">
        <div>
            <h2><i class="fas fa-comment-dots me-2"></i>Student Concerns</h2>
            <p class="text-muted">Monitor and manage all student-submitted concerns</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="sc-stats">
        <div class="stat-card-sc stat-primary-sc">
            <div class="stat-icon-sc">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div class="stat-info-sc">
                <h3><?= number_format($total_concerns) ?></h3>
                <p>Total Concerns</p>
            </div>
        </div>

        <div class="stat-card-sc stat-warning-sc">
            <div class="stat-icon-sc">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="stat-info-sc">
                <h3><?= number_format($pending_concerns) ?></h3>
                <p>Pending</p>
            </div>
        </div>

        <div class="stat-card-sc stat-info-sc">
            <div class="stat-icon-sc">
                <i class="fas fa-spinner"></i>
            </div>
            <div class="stat-info-sc">
                <h3><?= number_format($in_progress) ?></h3>
                <p>In Progress</p>
            </div>
        </div>

        <div class="stat-card-sc stat-success-sc">
            <div class="stat-icon-sc">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info-sc">
                <h3><?= number_format($resolved_concerns) ?></h3>
                <p>Resolved</p>
            </div>
        </div>

        <div class="stat-card-sc stat-danger-sc">
            <div class="stat-icon-sc">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info-sc">
                <h3><?= number_format($critical_concerns) ?></h3>
                <p>High/Critical</p>
            </div>
        </div>
    </div>

    <!-- Critical Alert -->
    <?php if ($critical_concerns > 0): ?>
        <div class="sc-alert">
            <div class="alert-critical-sc">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong><?= $critical_concerns ?> High/Critical Concern(s) Require Attention!</strong>
                    <p>Students with high or critical urgency concerns need immediate response.</p>
                </div>
                <button class="btn-view-critical-sc" id="btnViewCriticalSC">View Critical</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filters & Search -->
    <div class="sc-filters">
        <div class="filter-group-sc">
            <div class="search-box-sc">
                <i class="fas fa-search"></i>
                <input type="text" id="searchSC" placeholder="Search student name, number, or concern...">
            </div>

            <select class="filter-select-sc" id="filterTypeSC">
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

            <select class="filter-select-sc" id="filterUrgencySC">
                <option value="">All Urgency</option>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
                <option value="Critical">Critical</option>
            </select>

            <select class="filter-select-sc" id="filterStatusSC">
                <option value="">All Status</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Resolved">Resolved</option>
                <option value="Closed">Closed</option>
                <option value="Cancelled">Cancelled</option>
            </select>

            <button class="btn-reset-filter-sc" id="btnResetFilterSC">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>
    </div>

    <!-- Concerns Table -->
    <div class="sc-table-container">
        <div class="table-responsive">
            <table class="sc-table" id="scTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Concern Type</th>
                        <th>Urgency</th>
                        <th>Preferred Response</th>
                        <th>Assigned Counselor</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="scTableBody">
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading concerns...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-container-sc" id="paginationContainerSC">
            <!-- Pagination loaded via JS -->
        </div>
    </div>

</div>

<!-- View Concern Modal -->
<div class="modal fade" id="viewConcernModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-comment-dots me-2"></i>Concern Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewConcernContent">
                <!-- Content loaded via AJAX -->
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

<!-- Assign Counselor Modal -->
<div class="modal fade" id="assignCounselorModalSC" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-md me-2"></i>Assign Counselor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="assignCounselorFormSC">
                    <input type="hidden" id="assignConcernId" name="concern_id">

                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <input type="text" class="form-control" id="assignStudentNameSC" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Concern Type</label>
                        <input type="text" class="form-control" id="assignConcernType" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Select Counselor <span class="text-danger">*</span></label>
                        <select class="form-select" id="assignCounselorSelectSC" name="counselor_id" required>
                            <option value="">Choose counselor...</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">  
                            <i class="fas fa-lock text-warning"></i> Notes for Counselor
                            <span class="text-muted">(Internal - Only counselor will see this)</span>
                        </label>
                        <textarea class="form-control" id="assignNotesSC" name="counselor_notes" rows="3"
                            placeholder="Private notes for counselor (e.g., background info, special instructions)..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-user text-info"></i> Notes for Student
                            <span class="text-muted">(Student will see this)</span>
                        </label>
                        <textarea class="form-control" id="assignStudentNotesSC" name="student_notes" rows="3"
                            placeholder="Message for student (e.g., next steps, what to expect, preparation needed)..."></textarea>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="notifyCounselorSC" name="notify_counselor" checked>
                        <label class="form-check-label" for="notifyCounselorSC">
                            Send notification to counselor
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveAssignmentSC">
                    <i class="fas fa-user-plus me-2"></i>Assign Counselor
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModalSC" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-flag me-2"></i>Update Concern Status
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="updateStatusFormSC">
                    <input type="hidden" id="statusConcernId" name="concern_id">

                    <div class="mb-3">
                        <label class="form-label">Current Status</label>
                        <input type="text" class="form-control" id="currentStatusSC" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="newStatusSC" name="status" required>
                            <option value="">Select status...</option>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Closed">Closed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Resolution Notes</label>
                        <textarea class="form-control" id="resolutionNotesSC" name="resolution_notes" rows="3" placeholder="Add notes about status change..."></textarea>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="notifyStudentSC" name="notify_student" checked>
                        <label class="form-check-label" for="notifyStudentSC">
                            Send notification to student
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveStatusSC">
                    <i class="fas fa-check me-2"></i>Update Status
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load Student Concerns CSS & JS -->
<link rel="stylesheet" href="style/student_concerns.css">
<script src="script/student_concerns.js"></script>