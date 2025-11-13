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

<!-- Active Cases Container -->
<div class="counselor-cases-container">

    <!-- Page Header -->
    <div class="cases-page-header">
        <div class="header-content">
            <h3><i class="fas fa-folder-open me-2"></i>Active Cases Management</h3>
            <p class="mb-0">Monitor and manage ongoing counseling cases</p>
        </div>
        <button class="btn btn-create-case" id="createCaseBtn">
            <i class="fas fa-plus-circle me-2"></i>New Case
        </button>
    </div>

    <!-- Filters Section -->
    <div class="cases-filters-card">
        <div class="row g-3">
            <!-- Search Box -->
            <div class="col-md-4">
                <div class="filter-group">
                    <label><i class="fas fa-search me-1"></i> Search</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="searchInput" 
                        placeholder="Search student, case title, or number...">
                </div>
            </div>

            <!-- Case Type Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-tag me-1"></i> Case Type</label>
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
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

            <!-- Severity Filter -->
            <div class="col-md-2">
                <div class="filter-group">
                    <label><i class="fas fa-exclamation-triangle me-1"></i> Severity</label>
                    <select class="form-select" id="filterSeverity">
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
                        <option value="Active">Active</option>
                        <option value="On-hold">On-hold</option>
                        <option value="Follow-up Required">Follow-up Required</option>
                        <option value="Closed">Closed</option>
                        <option value="Referred">Referred</option>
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
    <div class="cases-stats-row">
        <div class="case-stat-card stat-total">
            <div class="stat-icon"><i class="fas fa-folder"></i></div>
            <div class="stat-info">
                <h4 id="statTotal">0</h4>
                <p>Total Cases</p>
            </div>
        </div>
        <div class="case-stat-card stat-active">
            <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
            <div class="stat-info">
                <h4 id="statActive">0</h4>
                <p>Active</p>
            </div>
        </div>
        <div class="case-stat-card stat-critical">
            <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-info">
                <h4 id="statCritical">0</h4>
                <p>Critical</p>
            </div>
        </div>
        <div class="case-stat-card stat-followup">
            <div class="stat-icon"><i class="fas fa-bell"></i></div>
            <div class="stat-info">
                <h4 id="statFollowup">0</h4>
                <p>Follow-up Required</p>
            </div>
        </div>
        <div class="case-stat-card stat-sessions">
            <div class="stat-icon"><i class="fas fa-comments"></i></div>
            <div class="stat-info">
                <h4 id="statSessions">0</h4>
                <p>Total Sessions</p>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="cases-table-card">
        <div class="table-responsive" id="casesTableContainer">
            <!-- Loading State -->
            <div class="text-center py-5">
                <div class="spinner-border text-maroon" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-2">Loading active cases...</p>
            </div>
        </div>
    </div>

</div>

<!-- Create/Edit Case Modal -->
<div class="modal fade" id="caseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title" id="caseModalTitle">
                    <i class="fas fa-folder-plus me-2"></i>Create New Case
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="caseForm">
                <div class="modal-body">
                    <div class="row">
                        <!-- Student Selection -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-user me-1"></i>Student</label>
                            <select class="form-select" id="studentId" required>
                                <option value="">Select Student...</option>
                            </select>
                        </div>

                        <!-- Case Type -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-tag me-1"></i>Case Type</label>
                            <select class="form-select" id="caseType" required>
                                <option value="">Select Type...</option>
                                <option value="Mental Health">Mental Health</option>
                                <option value="Academic">Academic</option>
                                <option value="Behavioral">Behavioral</option>
                                <option value="Family">Family</option>
                                <option value="Social">Social</option>
                                <option value="Crisis">Crisis</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>

                        <!-- Case Title -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label"><i class="fas fa-heading me-1"></i>Case Title</label>
                            <input type="text" class="form-control" id="caseTitle" placeholder="Enter case title" required>
                        </div>

                        <!-- Severity Level -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-exclamation-triangle me-1"></i>Severity</label>
                            <select class="form-select" id="caseSeverity" required>
                                <option value="">Select Severity...</option>
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                                <option value="Critical">Critical</option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-tasks me-1"></i>Initial Status</label>
                            <select class="form-select" id="caseStatus">
                                <option value="Active" selected>Active</option>
                                <option value="On-hold">On-hold</option>
                                <option value="Follow-up Required">Follow-up Required</option>
                            </select>
                        </div>

                        <!-- Case Description -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label"><i class="fas fa-file-text me-1"></i>Case Description</label>
                            <textarea class="form-control" id="caseDescription" rows="3" placeholder="Describe the case details..." required></textarea>
                        </div>

                        <!-- Intervention Plan -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label"><i class="fas fa-clipboard-list me-1"></i>Intervention Plan</label>
                            <textarea class="form-control" id="interventionPlan" rows="3" placeholder="Outline the intervention strategy..."></textarea>
                        </div>

                        <!-- Goals -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label"><i class="fas fa-bullseye me-1"></i>Goals</label>
                            <textarea class="form-control" id="caseGoals" rows="2" placeholder="Define case goals and objectives..."></textarea>
                        </div>

                        <!-- Next Session Date -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-calendar-alt me-1"></i>Next Session Date</label>
                            <input type="date" class="form-control" id="nextSessionDate">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-maroon">
                        <i class="fas fa-save me-1"></i>Create Case
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Case Details Modal -->
<div class="modal fade" id="viewCaseModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-folder-open me-2"></i>Case Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="caseDetailsContent">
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

<!-- Add Session Modal -->
<div class="modal fade" id="addSessionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Session Notes</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="sessionForm">
                <div class="modal-body">
                    <input type="hidden" id="sessionCaseId">
                    
                    <!-- Session Date -->
                    <div class="mb-3">
                        <label class="form-label">Session Date</label>
                        <input type="date" class="form-control" id="sessionDate" required>
                    </div>

                    <!-- Session Type -->
                    <div class="mb-3">
                        <label class="form-label">Session Type</label>
                        <select class="form-select" id="sessionType" required>
                            <option value="Individual">Individual</option>
                            <option value="Group">Group</option>
                            <option value="Family">Family</option>
                            <option value="Online">Online</option>
                            <option value="Phone">Phone</option>
                        </select>
                    </div>

                    <!-- Session Notes -->
                    <div class="mb-3">
                        <label class="form-label">Session Notes</label>
                        <textarea class="form-control" id="sessionNotes" rows="4" placeholder="Enter session notes..." required></textarea>
                    </div>

                    <!-- Student Mood -->
                    <div class="mb-3">
                        <label class="form-label">Student Mood</label>
                        <select class="form-select" id="studentMood">
                            <option value="">Select mood...</option>
                            <option value="Positive">Positive</option>
                            <option value="Neutral">Neutral</option>
                            <option value="Negative">Negative</option>
                            <option value="Distressed">Distressed</option>
                        </select>
                    </div>

                    <!-- Progress Rating -->
                    <div class="mb-3">
                        <label class="form-label">Progress Rating (1-10)</label>
                        <input type="number" class="form-control" id="progressRating" min="1" max="10" placeholder="Rate progress from 1-10">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-maroon">
                        <i class="fas fa-save me-1"></i>Save Session
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>