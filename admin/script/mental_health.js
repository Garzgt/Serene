/**
 * Mental Health Concerns JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('🧠 Mental Health Concerns Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        type: '',
        severity: '',
        status: '',
        sent_to_counselor: ''
    };

    // ============================================
    // LOAD ASSESSMENTS ON PAGE LOAD
    // ============================================
    loadAssessments();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchMH').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchMH').val();
            currentPage = 1;
            loadAssessments();
        }, 500);
    });

    $('#filterType, #filterSeverity, #filterStatus, #filterSentToCounselor').on('change', function() {
        currentFilters.type = $('#filterType').val();
        currentFilters.severity = $('#filterSeverity').val();
        currentFilters.status = $('#filterStatus').val();
        currentFilters.sent_to_counselor = $('#filterSentToCounselor').val();
        currentPage = 1;
        loadAssessments();
    });

    // Reset Filters
    $('#btnResetFilterMH').on('click', function() {
        $('#searchMH').val('');
        $('#filterType').val('');
        $('#filterSeverity').val('');
        $('#filterStatus').val('');
        $('#filterSentToCounselor').val('');
        currentFilters = { search: '', type: '', severity: '', status: '', sent_to_counselor: '' };
        currentPage = 1;
        loadAssessments();
    });

    // View Critical Cases
    $('#btnViewCritical').on('click', function() {
        $('#filterSeverity').val('');
        $('#filterSeverity').append('<option value="critical" selected>Critical (Severe + Moderately Severe)</option>');
        currentFilters.severity = 'critical';
        currentPage = 1;
        loadAssessments();
    });

    // ============================================
    // LOAD ASSESSMENTS FUNCTION
    // ============================================
    function loadAssessments() {
        $.ajax({
            url: 'ajax/mental_health/get_assessments.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                type: currentFilters.type,
                severity: currentFilters.severity,
                status: currentFilters.status,
                sent_to_counselor: currentFilters.sent_to_counselor
            },
            dataType: 'json',
            beforeSend: function() {
                $('#mhTableBody').html(`
                    <tr>
                        <td colspan="10" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status"></div>
                            <p class="mt-2 text-muted">Loading...</p>
                        </td>
                    </tr>
                `);
            },
            success: function(response) {
                if (response.success) {
                    displayAssessments(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load assessments. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY ASSESSMENTS IN TABLE
    // ============================================
    function displayAssessments(assessments, pagination) {
        let html = '';

        if (assessments.length === 0) {
            html = `
                <tr>
                    <td colspan="10">
                        <div class="empty-state-mh">
                            <i class="fas fa-inbox"></i>
                            <p>No assessments found</p>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            assessments.forEach(assessment => {
                const severityClass = assessment.severity_level.toLowerCase().replace(/ /g, '-');
                const statusClass = assessment.status.toLowerCase();
                const sentYesNo = assessment.sent_to_counselor == 1 ? 'yes' : 'no';
                const counselorName = assessment.counselor_name || '<em class="text-muted">Not assigned</em>';

                html += `
                    <tr class="severity-${severityClass}">
                        <td><strong>#${assessment.assessment_id}</strong></td>
                        <td>
                            <div class="student-info-mh">
                                <span class="student-name-mh">${assessment.student_name}</span>
                                <span class="student-number-mh">${assessment.student_number}</span>
                            </div>
                        </td>
                        <td><strong>${assessment.assessment_type}</strong></td>
                        <td><span class="score-display-mh">${assessment.total_score}</span></td>
                        <td>
                            <span class="severity-badge-mh severity-${severityClass}">
                                ${assessment.severity_level}
                            </span>
                        </td>
                        <td>
                            <span class="yesno-badge-mh ${sentYesNo}">
                                ${assessment.sent_to_counselor == 1 ? 'Yes' : 'No'}
                            </span>
                        </td>
                        <td>${counselorName}</td>
                        <td>
                            <span class="status-badge-mh status-${statusClass}">
                                ${assessment.status.charAt(0).toUpperCase() + assessment.status.slice(1)}
                            </span>
                        </td>
                        <td>${assessment.submitted_at_formatted}</td>
                        <td>
                            <div class="action-buttons-mh">
                                <button class="btn-action-mh btn-view-mh" onclick="viewAssessment(${assessment.assessment_id})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn-action-mh btn-assign-mh" onclick="assignCounselor(${assessment.assessment_id})">
                                    <i class="fas fa-user-md"></i> Assign
                                </button>
                                <button class="btn-action-mh btn-status-mh" onclick="updateStatus(${assessment.assessment_id})">
                                    <i class="fas fa-flag"></i> Status
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        $('#mhTableBody').html(html);
        displayPagination(pagination);
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info-mh">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} entries
            </div>
            <div class="pagination-buttons-mh">
                <button class="pagination-btn-mh" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePage(${pagination.current_page - 1})">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
        `;

        for (let i = 1; i <= pagination.total_pages; i++) {
            if (
                i === 1 || 
                i === pagination.total_pages || 
                (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)
            ) {
                html += `
                    <button class="pagination-btn-mh ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePage(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn-mh" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn-mh" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePage(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainerMH').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePage = function(page) {
        currentPage = page;
        loadAssessments();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // VIEW ASSESSMENT DETAILS
    // ============================================
window.viewAssessment = function(assessmentId) {
    $.ajax({
        url: 'ajax/mental_health/get_assessment.php',
        method: 'GET',
        data: { assessment_id: assessmentId },
        dataType: 'json',
        beforeSend: function() {
            $('#viewAssessmentContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
            $('#viewAssessmentModal').modal('show');
            // ADD THIS LINE:
            $('#viewAssessmentModal').data('assessment-id', assessmentId);
        },
        success: function(response) {
            if (response.success) {
                displayAssessmentDetails(response.data);
            } else {
                $('#viewAssessmentContent').html('<div class="alert alert-danger">Failed to load assessment details</div>');
            }
        },
        error: function() {
            $('#viewAssessmentContent').html('<div class="alert alert-danger">Error loading assessment details</div>');
        }
    });
};

    // ============================================
    // DISPLAY ASSESSMENT DETAILS
    // ============================================
    function displayAssessmentDetails(assessment) {
        const severityClass = assessment.severity_level.toLowerCase().replace(/ /g, '-');
        const statusClass = assessment.status.toLowerCase();
        const questions = assessment.assessment_type === 'PHQ-9' ? PHQ9_QUESTIONS : GAD7_QUESTIONS;
        const maxScore = assessment.assessment_type === 'PHQ-9' ? 27 : 21;

        let html = `
            <div class="assessment-detail-section-mh">
                <h6><i class="fas fa-user me-2"></i>Student Information</h6>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Name:</span>
                    <span class="detail-value-mh">${assessment.student_name}</span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Student Number:</span>
                    <span class="detail-value-mh">${assessment.student_number}</span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Course:</span>
                    <span class="detail-value-mh">${assessment.course}</span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Date Submitted:</span>
                    <span class="detail-value-mh">${assessment.submitted_at_formatted}</span>
                </div>
            </div>

            <div class="assessment-detail-section-mh">
                <h6><i class="fas fa-clipboard-list me-2"></i>Assessment Details</h6>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Type:</span>
                    <span class="detail-value-mh"><strong>${assessment.assessment_type}</strong> ${assessment.assessment_type === 'PHQ-9' ? '(Depression Screening)' : '(Anxiety Screening)'}</span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Severity Level:</span>
                    <span class="detail-value-mh">
                        <span class="severity-badge-mh severity-${severityClass}">${assessment.severity_level}</span>
                    </span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Status:</span>
                    <span class="detail-value-mh">
                        <span class="status-badge-mh status-${statusClass}">${assessment.status.charAt(0).toUpperCase() + assessment.status.slice(1)}</span>
                    </span>
                </div>
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Sent to Counselor:</span>
                    <span class="detail-value-mh">${assessment.sent_to_counselor == 1 ? 'Yes' : 'No'}</span>
                </div>
                ${assessment.counselor_name ? `
                <div class="detail-row-mh">
                    <span class="detail-label-mh">Assigned Counselor:</span>
                    <span class="detail-value-mh">${assessment.counselor_name}</span>
                </div>` : ''}
            </div>

            <div class="assessment-detail-section-mh">
                <h6><i class="fas fa-chart-line me-2"></i>Score Summary</h6>
                <div class="score-summary-mh">
                    <h3>${assessment.total_score} / ${maxScore}</h3>
                    <p>${assessment.severity_level}</p>
                </div>
            </div>

            <div class="assessment-detail-section-mh">
                <h6><i class="fas fa-question-circle me-2"></i>Questionnaire Responses</h6>
        `;

        // Display questions and responses
        for (let i = 1; i <= Object.keys(questions).length; i++) {
            const score = assessment[`q${i}`];
            const responseLabels = ['Not at all', 'Several days', 'More than half the days', 'Nearly every day'];
            
            html += `
                <div class="question-item-mh">
                    <div class="question-text-mh">${i}. ${questions[i]}</div>
                    <div class="question-response-mh">
                        <div class="response-options-mh">
            `;

            for (let j = 0; j <= 3; j++) {
                const isSelected = score == j ? 'selected' : '';
                const icon = score == j ? '🔘' : '⭕';
                html += `
                    <div class="response-option-mh ${isSelected}">
                        ${icon} ${responseLabels[j]} (${j})
                    </div>
                `;
            }

            html += `
                        </div>
                        <span class="response-score-mh">${score} pt${score !== 1 ? 's' : ''}</span>
                    </div>
                </div>
            `;
        }

        html += `</div>`;

        // Counselor remarks if exists
        if (assessment.counselor_remarks) {
            html += `
                <div class="assessment-detail-section-mh">
                    <h6><i class="fas fa-comment me-2"></i>Counselor Remarks</h6>
                    <p>${assessment.counselor_remarks}</p>
                    ${assessment.reviewed_at_formatted ? `<small class="text-muted">Reviewed: ${assessment.reviewed_at_formatted}</small>` : ''}
                </div>
            `;
        }

        $('#viewAssessmentContent').html(html);
    }

    // ============================================
    // ASSIGN COUNSELOR
    // ============================================
    window.assignCounselor = function(assessmentId) {
        $.ajax({
            url: 'ajax/mental_health/get_assessment.php',
            method: 'GET',
            data: { assessment_id: assessmentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const assessment = response.data;
                    $('#assignAssessmentId').val(assessment.assessment_id);
                    $('#assignStudentName').val(assessment.student_name + ' (' + assessment.student_number + ')');
                    $('#assignAssessmentDetails').val(assessment.assessment_type + ' - Score: ' + assessment.total_score + ' (' + assessment.severity_level + ')');
                    loadCounselorsDropdown();
                    $('#assignCounselorModal').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load assessment data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    function loadCounselorsDropdown() {
        $.ajax({
            url: 'ajax/mental_health/get_counselors.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Choose counselor...</option>';
                    response.data.forEach(counselor => {
                        options += `<option value="${counselor.counselor_id}">${counselor.name} (${counselor.position})</option>`;
                    });
                    $('#assignCounselorSelect').html(options);
                }
            }
        });
    }

    $('#btnSaveAssignment').on('click', function() {
        if (!$('#assignCounselorForm')[0].checkValidity()) {
            $('#assignCounselorForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#assignCounselorForm')[0]);

        $.ajax({
            url: 'ajax/mental_health/assign_counselor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveAssignment').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Assigning...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#assignCounselorModal').modal('hide');
                    loadAssessments();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to assign counselor. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveAssignment').prop('disabled', false).html('<i class="fas fa-user-plus me-2"></i>Assign Counselor');
            }
        });
    });

    // ============================================
    // UPDATE STATUS
    // ============================================
    window.updateStatus = function(assessmentId) {
        $.ajax({
            url: 'ajax/mental_health/get_assessment.php',
            method: 'GET',
            data: { assessment_id: assessmentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const assessment = response.data;
                    $('#statusAssessmentId').val(assessment.assessment_id);
                    $('#currentStatus').val(assessment.status.charAt(0).toUpperCase() + assessment.status.slice(1));
                    $('#updateStatusModal').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load assessment data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    $('#btnSaveStatus').on('click', function() {
        if (!$('#updateStatusForm')[0].checkValidity()) {
            $('#updateStatusForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#updateStatusForm')[0]);

        $.ajax({
            url: 'ajax/mental_health/update_status.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveStatus').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Updating...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#updateStatusModal').modal('hide');
                    loadAssessments();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to update status. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveStatus').prop('disabled', false).html('<i class="fas fa-check me-2"></i>Update Status');
            }
        });
    });

// ============================================
// PRINT ASSESSMENT (FULL PAGE)
// ============================================
$('#btnPrintAssessment').on('click', function() {
    const assessmentId = $('#viewAssessmentModal').data('assessment-id');
    
    if (!assessmentId) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Assessment ID not found',
            confirmButtonColor: '#800000'
        });
        return;
    }

    // Open print page in new window
    const printWindow = window.open(
        `ajax/mental_health/print_assessment.php?assessment_id=${assessmentId}`,
        '_blank',
        'width=900,height=800'
    );
    
    if (!printWindow) {
        Swal.fire({
            icon: 'warning',
            title: 'Popup Blocked',
            text: 'Please allow popups for this site to print assessments',
            confirmButtonColor: '#800000'
        });
    }
});
    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#mhTableBody').html(`
            <tr>
                <td colspan="10">
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </div>
                </td>
            </tr>
        `);
    }

    console.log('✅ Mental Health script initialized');
});