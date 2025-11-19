/**
 * SERENE Counselor - Active Cases Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    let editingCaseId = null;

    // Load cases on page load
    loadCases();
    loadStudents();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadCases();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterSeverity, #filterStatus').on('change', function() {
        loadCases();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadCases();
        loadStudents();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // Create new case button
    $('#createCaseBtn').on('click', function() {
        editingCaseId = null;
        $('#caseModalTitle').html('<i class="fas fa-folder-plus me-2"></i>Create New Case');
        $('#caseForm')[0].reset();
        $('#caseModal').modal('show');
    });

    // Submit case form
    $('#caseForm').on('submit', function(e) {
        e.preventDefault();
        submitCase();
    });

    // Submit session form
    $('#sessionForm').on('submit', function(e) {
        e.preventDefault();
        submitSession();
    });

    // View case details
    $(document).on('click', '.btn-view-case', function() {
        const caseId = $(this).data('id');
        viewCaseDetails(caseId);
    });

    // Add session button
    $(document).on('click', '.btn-add-session', function() {
        const caseId = $(this).data('id');
        openSessionModal(caseId);
    });

    // ============================================
    // LOAD CASES FUNCTION
    // ============================================
    function loadCases() {
        const filters = {
            search: $('#searchInput').val().trim(),
            type: $('#filterType').val(),
            severity: $('#filterSeverity').val(),
            status: $('#filterStatus').val()
        };

        $.ajax({
            url: 'ajax/active_cases/get_cases.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderCasesTable(response.data);
                    updateStatistics(response.stats);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load active cases');
            }
        });
    }

    // ============================================
    // LOAD STUDENTS DROPDOWN
    // ============================================
    function loadStudents() {
        $.ajax({
            url: 'ajax/active_cases/get_students.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Select Student...</option>';
                    response.data.forEach(student => {
                        options += `<option value="${student.student_id}">${student.first_name} ${student.last_name} (${student.student_number})</option>`;
                    });
                    $('#studentId').html(options);
                }
            },
            error: function() {
                console.error('Failed to load students');
            }
        });
    }

    // ============================================
    // RENDER CASES TABLE
    // ============================================
    function renderCasesTable(data) {
        if (data.length === 0) {
            const emptyHtml = `
                <div class="empty-state-ac">
                    <i class="fas fa-folder-open"></i>
                    <h5>No Active Cases Found</h5>
                    <p>No cases match your current filters.</p>
                </div>
            `;
            $('#casesTableContainer').html(emptyHtml);
            return;
        }

        let html = `
            <table class="cases-table">
                <thead>
                    <tr>
                        <th>Case #</th>
                        <th>Student</th>
                        <th>Case Title</th>
                        <th>Type</th>
                        <th>Severity</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th>Last Update</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const severityBadge = getSeverityBadge(item.severity);
            const statusBadge = getStatusBadge(item.status);
            const progress = calculateProgress(item.sessions_count);

            html += `
                <tr>
                    <td><span class="case-number">${item.case_number}</span></td>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-ac">${initials}</div>
                            <div class="student-details-ac">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>${item.case_title}</td>
                    <td>${item.case_type}</td>
                    <td>${severityBadge}</td>
                    <td>
                        <div class="progress-container">
                            <div class="progress">
                                <div class="progress-bar" style="width: ${progress}%"></div>
                            </div>
                            <div class="progress-text">${item.sessions_count} session${item.sessions_count !== 1 ? 's' : ''}</div>
                        </div>
                    </td>
                    <td>${statusBadge}</td>
                    <td><small>${formatDate(item.last_update || item.created_at)}</small></td>
                    <td>
                        <button class="btn btn-action btn-view btn-view-case" data-id="${item.case_id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-action btn-session btn-add-session" data-id="${item.case_id}" title="Add Session">
                            <i class="fas fa-plus"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#casesTableContainer').html(html);
    }

    // ============================================
    // UPDATE STATISTICS
    // ============================================
    function updateStatistics(stats) {
        $('#statTotal').text(stats.total || 0);
        $('#statActive').text(stats.active || 0);
        $('#statCritical').text(stats.critical || 0);
        $('#statFollowup').text(stats.followup || 0);
        $('#statSessions').text(stats.total_sessions || 0);
    }

    // ============================================
    // SUBMIT CASE
    // ============================================
    function submitCase() {
        const formData = {
            case_id: editingCaseId,
            student_id: $('#studentId').val(),
            case_type: $('#caseType').val(),
            case_title: $('#caseTitle').val(),
            severity: $('#caseSeverity').val(),
            status: $('#caseStatus').val(),
            case_description: $('#caseDescription').val(),
            intervention_plan: $('#interventionPlan').val(),
            goals: $('#caseGoals').val(),
            next_session_date: $('#nextSessionDate').val()
        };

        // Validate required fields
        if (!formData.student_id || !formData.case_type || !formData.case_title || 
            !formData.severity || !formData.case_description) {
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Form',
                text: 'Please fill all required fields.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        $.ajax({
            url: 'ajax/active_cases/create_case.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Case created successfully',
                        confirmButtonColor: '#800000'
                    });
                    $('#caseModal').modal('hide');
                    loadCases();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to create case',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

   // ============================================
// VIEW CASE DETAILS - WITH DEBUGGING
// ============================================
function viewCaseDetails(caseId) {
    $('#viewCaseModal').modal('show');
    $('#caseDetailsContent').html(`
        <div class="text-center py-4">
            <div class="spinner-border text-maroon" role="status"></div>
            <p class="text-muted mt-2">Loading case details...</p>
        </div>
    `);

    $.ajax({
        url: 'ajax/active_cases/get_case_details.php',
        method: 'POST',
        data: { case_id: caseId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // 👇 ADD THESE DEBUG LINES
                console.log('Full Case Data:', response.data);
                console.log('Case Description:', response.data.case_description);
                console.log('Description Length:', response.data.case_description ? response.data.case_description.length : 0);
                
                renderCaseDetails(response.data);
            } else {
                $('#caseDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        ${response.message}
                    </div>
                `);
            }
        },
        error: function() {
            $('#caseDetailsContent').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to load case details
                </div>
            `);
        }
    });
}
   // ============================================
// RENDER CASE DETAILS - FIXED VISIBILITY
// ============================================
function renderCaseDetails(data) {
    const severityBadge = getSeverityBadge(data.severity);
    const statusBadge = getStatusBadge(data.status);
    
    // Ensure description is visible
    const descriptionText = data.case_description ? data.case_description.trim() : 'No description provided';

    let html = `
        <div class="case-details-container">
            <div class="row">
                <!-- Left Column -->
                <div class="col-md-6">
                    <!-- Student Information -->
                    <div class="case-detail-section">
                        <h6 style="color: #800000 !important;"><i class="fas fa-user me-2"></i>Student Information</h6>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Name:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.first_name} ${data.last_name}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Student Number:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.student_number}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Course:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.course} ${data.year_level}-${data.section}</span>
                        </div>
                    </div>

                    <!-- Case Information -->
                    <div class="case-detail-section">
                        <h6 style="color: #800000 !important;"><i class="fas fa-folder me-2"></i>Case Information</h6>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Case Number:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.case_number}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Case Type:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.case_type}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Severity:</strong>
                            <span>${severityBadge}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Status:</strong>
                            <span>${statusBadge}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Sessions Count:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.sessions_count}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Created:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${formatDate(data.created_at)}</span>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-md-6">
                    <!-- Case Details -->
                    <div class="case-detail-section">
                        <h6 style="color: #800000 !important;"><i class="fas fa-clipboard me-2"></i>Case Details</h6>
                        <p style="color: #000000 !important;"><strong style="color: #2c3e50 !important;">Title:</strong> ${data.case_title}</p>
                        
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                            <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Description:</strong>
                            <div style="
                                color: #000000 !important; 
                                background-color: #ffffff !important;
                                padding: 12px; 
                                border-radius: 6px;
                                border: 1px solid #dee2e6;
                                line-height: 1.7;
                                font-size: 14px;
                                font-weight: 400;
                                min-height: 80px;
                                white-space: pre-wrap;
                                word-wrap: break-word;
                            ">${descriptionText}</div>
                        </div>
                    </div>

                    <!-- Intervention Plan -->
                    ${data.intervention_plan ? `
                        <div class="case-detail-section">
                            <h6 style="color: #800000 !important;"><i class="fas fa-clipboard-list me-2"></i>Intervention Plan</h6>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                                <div style="
                                    color: #000000 !important; 
                                    background-color: #e7f4ff !important;
                                    padding: 12px; 
                                    border-radius: 6px;
                                    border: 1px solid #17a2b8;
                                    line-height: 1.7;
                                    font-size: 14px;
                                    font-weight: 400;
                                    white-space: pre-wrap;
                                ">${data.intervention_plan}</div>
                            </div>
                        </div>
                    ` : ''}

                    <!-- Goals -->
                    ${data.goals ? `
                        <div class="case-detail-section">
                            <h6 style="color: #800000 !important;"><i class="fas fa-bullseye me-2"></i>Goals</h6>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                                <div style="
                                    color: #000000 !important; 
                                    background-color: #fff9e6 !important;
                                    padding: 12px; 
                                    border-radius: 6px;
                                    border: 1px solid #ffc107;
                                    line-height: 1.7;
                                    font-size: 14px;
                                    font-weight: 400;
                                    white-space: pre-wrap;
                                ">${data.goals}</div>
                            </div>
                        </div>
                    ` : ''}
                </div>
            </div>

            <!-- Session History -->
            <div class="case-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-history me-2"></i>Session History</h6>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span style="color: #000000 !important; font-weight: 500;">Total Sessions: ${data.sessions ? data.sessions.length : 0}</span>
                    <button class="btn btn-sm btn-maroon" onclick="openSessionModal(${data.case_id})">
                        <i class="fas fa-plus me-1"></i>Add Session
                    </button>
                </div>
                <div class="session-history">
                    ${renderSessionHistory(data.sessions || [])}
                </div>
            </div>

      <!-- Action Buttons -->
<div class="text-center mt-4">
    ${data.status !== 'Closed' && data.status !== 'Resolved' ? `
        <button class="btn btn-success me-2" onclick="resolveCaseStatus(${data.case_id})">
            <i class="fas fa-check-circle me-1"></i>Resolved
        </button>
        <button class="btn btn-secondary me-2" onclick="closeCaseWithReason(${data.case_id})">
            <i class="fas fa-times-circle me-1"></i>Close Case
        </button>
    ` : ''}
    ${data.status === 'Active' ? `
        <button class="btn btn-warning me-2" onclick="updateCaseStatus(${data.case_id}, 'On-hold', '')">
            <i class="fas fa-pause me-1"></i>Put On Hold
        </button>
    ` : ''}
    ${data.status === 'Resolved' || data.status === 'Closed' ? `
        <div class="alert alert-${data.status === 'Resolved' ? 'success' : 'secondary'} mt-3">
            <i class="fas fa-${data.status === 'Resolved' ? 'check-circle' : 'times-circle'} me-2"></i>
            This case has been ${data.status.toLowerCase()}.
        </div>
    ` : ''}
</div>
        </div>
    `;

    $('#caseDetailsContent').html(html);
}

    // ============================================
    // RENDER SESSION HISTORY
    // ============================================
    function renderSessionHistory(sessions) {
        if (sessions.length === 0) {
            return '<p class="text-muted text-center">No sessions recorded yet</p>';
        }

        let html = '';
        sessions.forEach((session, index) => {
            html += `
                <div class="session-card">
                    <div class="session-header">
                        <span class="session-number">Session #${sessions.length - index}</span>
                        <span class="session-date">${formatDate(session.session_date)}</span>
                    </div>
                    <div class="session-notes">
                        ${session.session_notes || 'No notes provided'}
                    </div>
                    ${session.student_mood ? `
                        <small class="text-muted">Mood: ${session.student_mood}</small>
                    ` : ''}
                </div>
            `;
        });

        return html;
    }

    // ============================================
    // OPEN SESSION MODAL
    // ============================================
    function openSessionModal(caseId) {
        $('#sessionCaseId').val(caseId);
        $('#sessionForm')[0].reset();
        $('#sessionDate').val(new Date().toISOString().split('T')[0]);
        $('#addSessionModal').modal('show');
    }

    window.openSessionModal = openSessionModal;

  // ============================================
// SUBMIT SESSION (ENHANCED VERSION)
// ============================================
function submitSession() {
    const formData = {
        case_id: $('#sessionCaseId').val(),
        session_date: $('#sessionDate').val(),
        session_time: $('#sessionTime').val() || null,
        duration_minutes: $('#sessionDuration').val() || null,
        session_type: $('#sessionType').val(),
        attendance_status: $('#attendanceStatus').val() || 'Present',
        session_notes: $('#sessionNotes').val(),
        student_mood: $('#studentMood').val() || null,
        progress_rating: $('#progressRating').val() || null,
        homework_assigned: $('#homeworkAssigned').val() || null,
        next_session_plan: $('#nextSessionPlan').val() || null
    };

    // Validate required fields
    if (!formData.case_id || !formData.session_date || !formData.session_type || !formData.session_notes) {
        Swal.fire({
            icon: 'warning',
            title: 'Incomplete Form',
            text: 'Please fill all required fields.',
            confirmButtonColor: '#800000'
        });
        return;
    }

    $.ajax({
        url: 'ajax/active_cases/add_session.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        beforeSend: function() {
            // Disable submit button during processing
            $('#sessionForm button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        },
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: response.message,
                    confirmButtonColor: '#800000'
                });
                $('#addSessionModal').modal('hide');
                loadCases();
                // Reload case details if modal is open
                if ($('#viewCaseModal').hasClass('show')) {
                    viewCaseDetails(formData.case_id);
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: response.message,
                    confirmButtonColor: '#800000'
                });
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to add session',
                confirmButtonColor: '#800000'
            });
        },
        complete: function() {
            // Re-enable submit button
            $('#sessionForm button[type="submit"]').prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save Session');
        }
    });
}

// ============================================
// PROGRESS RATING SLIDER UPDATE
// ============================================
$('#progressRating').on('input', function() {
    $('#progressRatingValue').text($(this).val());
});

    // ============================================
// UPDATE CASE STATUS (Enhanced with closure_reason)
// ============================================
window.updateCaseStatus = function(caseId, status, closureReason = '') {
    Swal.fire({
        title: 'Update Case Status',
        text: `Are you sure you want to change status to "${status}"?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        confirmButtonText: 'Yes, Update',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'ajax/active_cases/update_case.php',
                method: 'POST',
                data: {
                    case_id: caseId,
                    status: status,
                    closure_reason: closureReason // ✅ NEW: Send closure reason
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Case status updated successfully',
                            confirmButtonColor: '#800000'
                        });
                        $('#viewCaseModal').modal('hide');
                        loadCases();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message,
                            confirmButtonColor: '#800000'
                        });
                    }
                }
            });
        }
    });
};

// ============================================
// ✅ RESOLVE CASE STATUS (UPDATED)
// ============================================
window.resolveCaseStatus = function(caseId) {
    Swal.fire({
        title: 'Mark Case as Resolved',
        html: `
            <p>Are you sure this case has been successfully resolved?</p>
            <p class="text-muted small">The student and admin will be notified.</p>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-check-circle me-1"></i> Yes, Mark as Resolved',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'ajax/active_cases/update_case.php',
                method: 'POST',
                data: {
                    case_id: caseId,
                    status: 'Resolved', // ✅ Changed from 'Closed' to 'Resolved'
                    closure_reason: 'Case resolved successfully'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Case Resolved!',
                            html: `
                                <p>Case has been marked as resolved.</p>
                                <p class="text-muted small">Notifications sent to student and admin.</p>
                            `,
                            confirmButtonColor: '#800000'
                        });
                        $('#viewCaseModal').modal('hide');
                        loadCases();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message,
                            confirmButtonColor: '#800000'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to update case status',
                        confirmButtonColor: '#800000'
                    });
                }
            });
        }
    });
};

// ============================================
// ✅ CLOSE CASE WITH REASON (BOOTSTRAP MODAL)
// ============================================
window.closeCaseWithReason = function(caseId) {
    // Store case ID and clear previous reason
    $('#closeCaseId').val(caseId);
    $('#closureReasonTextarea').val('');
    
    // Show Bootstrap modal
    $('#closeCaseReasonModal').modal('show');
};

// Handle confirm button click
$(document).on('click', '#confirmCloseCase', function() {
    const caseId = $('#closeCaseId').val();
    const closureReason = $('#closureReasonTextarea').val().trim();
    
    // Validate
    if (!closureReason) {
        Swal.fire({
            icon: 'warning',
            title: 'Reason Required',
            text: 'Please provide a reason for closing the case.',
            confirmButtonColor: '#800000'
        });
        $('#closureReasonTextarea').focus();
        return;
    }
    
    // Hide the modal
    $('#closeCaseReasonModal').modal('hide');
    
    // Show loading
    Swal.fire({
        title: 'Closing Case...',
        html: 'Please wait...',
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Send AJAX request
    $.ajax({
        url: 'ajax/active_cases/update_case.php',
        method: 'POST',
        data: {
            case_id: caseId,
            status: 'Closed',
            closure_reason: closureReason
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Case Closed!',
                    html: `
                        <p>The case has been closed successfully.</p>
                        <p class="text-muted small">Notifications sent to student and admin.</p>
                    `,
                    confirmButtonColor: '#800000'
                });
                $('#viewCaseModal').modal('hide');
                loadCases();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: response.message,
                    confirmButtonColor: '#800000'
                });
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to close case. Please try again.',
                confirmButtonColor: '#800000'
            });
        }
    });
});

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
 function getSeverityBadge(severity) {
    const badges = {
        'Critical': '<span class="badge badge-critical" style="background: #dc3545 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Critical</span>',
        'High': '<span class="badge badge-high" style="background: #ff6b6b !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">High</span>',
        'Medium': '<span class="badge badge-medium" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Medium</span>',
        'Low': '<span class="badge badge-low" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Low</span>'
    };
    return badges[severity] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${severity}</span>`;
}
// ============================================
// GET STATUS BADGE - WITH RESOLVED STATUS
// ============================================
function getStatusBadge(status) {
    const badges = {
        'Active': '<span class="badge badge-active" style="background: #28a745 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Active</span>',
        'On-hold': '<span class="badge badge-on-hold" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">On-hold</span>',
        'Follow-up Required': '<span class="badge badge-follow-up" style="background: #17a2b8 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Follow-up Required</span>',
        'Resolved': '<span class="badge badge-resolved" style="background: #28a745 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">✓ Resolved</span>',
        'Closed': '<span class="badge badge-closed" style="background: #343a40 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Closed</span>',
        'Referred': '<span class="badge badge-referred" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Referred</span>'
    };
    return badges[status] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${status}</span>`;
}

    function calculateProgress(sessions) {
        // Simple progress calculation (max at 10 sessions = 100%)
        const maxSessions = 10;
        return Math.min((sessions / maxSessions) * 100, 100);
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    function showError(message) {
        const html = `
            <div class="alert alert-danger m-4">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
        $('#casesTableContainer').html(html);
    }

});