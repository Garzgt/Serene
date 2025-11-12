/**
 * Active Cases JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('📂 Active Cases Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        type: '',
        severity: '',
        status: ''
    };
    let currentCaseId = null;

    // ============================================
    // LOAD CASES ON PAGE LOAD
    // ============================================
    loadCases();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchAC').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchAC').val();
            currentPage = 1;
            loadCases();
        }, 500);
    });

    $('#filterTypeAC, #filterSeverityAC, #filterStatusAC').on('change', function() {
        currentFilters.type = $('#filterTypeAC').val();
        currentFilters.severity = $('#filterSeverityAC').val();
        currentFilters.status = $('#filterStatusAC').val();
        currentPage = 1;
        loadCases();
    });

    // Reset Filters
    $('#btnResetFilterAC').on('click', function() {
        $('#searchAC').val('');
        $('#filterTypeAC').val('');
        $('#filterSeverityAC').val('');
        $('#filterStatusAC').val('');
        currentFilters = { search: '', type: '', severity: '', status: '' };
        currentPage = 1;
        loadCases();
    });

    // View Critical Cases
    $('#btnViewCriticalAC').on('click', function() {
        $('#filterSeverityAC').val('');
        $('#filterSeverityAC').append('<option value="critical" selected>Critical (High + Critical)</option>');
        currentFilters.severity = 'critical';
        currentPage = 1;
        loadCases();
    });

    // ============================================
    // LOAD CASES FUNCTION
    // ============================================
    function loadCases() {
        $.ajax({
            url: 'ajax/active_cases/get_cases.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                type: currentFilters.type,
                severity: currentFilters.severity,
                status: currentFilters.status
            },
            dataType: 'json',
            beforeSend: function() {
                $('#acTableBody').html(`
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
                    displayCases(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load cases. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY CASES IN TABLE
    // ============================================
    function displayCases(cases, pagination) {
        let html = '';

        if (cases.length === 0) {
            html = `
                <tr>
                    <td colspan="10">
                        <div class="empty-state-ac">
                            <i class="fas fa-folder-open"></i>
                            <p>No cases found</p>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            cases.forEach(caseItem => {
                const severityClass = caseItem.severity.toLowerCase();
                const statusClass = caseItem.status.toLowerCase().replace(/ /g, '-');
                const lastUpdateDate = caseItem.last_update_formatted || 'No updates';

                html += `
                    <tr class="severity-${severityClass}">
                        <td><span class="case-number-ac">${caseItem.case_number}</span></td>
                        <td>
                            <div class="student-info-ac">
                                <span class="student-name-ac">${caseItem.student_name}</span>
                                <span class="student-number-ac">${caseItem.student_number}</span>
                            </div>
                        </td>
                        <td>${caseItem.counselor_name}</td>
                        <td><strong>${caseItem.case_title}</strong></td>
                        <td>${caseItem.case_type}</td>
                        <td>
                            <span class="severity-badge-ac severity-${severityClass}">
                                ${caseItem.severity}
                            </span>
                        </td>
                        <td><span class="sessions-count-ac">${caseItem.sessions_count}</span></td>
                        <td>
                            <span class="status-badge-ac status-${statusClass}">
                                ${caseItem.status}
                            </span>
                        </td>
                        <td>${lastUpdateDate}</td>
                        <td>
                            <div class="action-buttons-ac">
                                <button class="btn-action-ac btn-view-ac" onclick="viewCase(${caseItem.case_id})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn-action-ac btn-edit-ac" onclick="editCase(${caseItem.case_id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn-action-ac btn-delete-ac" onclick="deleteCase(${caseItem.case_id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        $('#acTableBody').html(html);
        displayPagination(pagination);
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info-ac">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} entries
            </div>
            <div class="pagination-buttons-ac">
                <button class="pagination-btn-ac" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePageAC(${pagination.current_page - 1})">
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
                    <button class="pagination-btn-ac ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePageAC(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn-ac" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn-ac" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePageAC(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainerAC').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePageAC = function(page) {
        currentPage = page;
        loadCases();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // CREATE CASE BUTTON
    // ============================================
    $('#btnCreateCase').on('click', function() {
        resetCaseForm();
        $('#caseModalTitle').html('<i class="fas fa-folder-open me-2"></i>Create New Case');
        $('#caseId').val('');
        generateCaseNumber();
        loadStudentsAC();
        loadCounselorsAC();
        $('#caseModal').modal('show');
    });

    // Generate Case Number
    function generateCaseNumber() {
        const year = new Date().getFullYear();
        const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        $('#caseNumber').val(`CASE-${year}-${random}`);
    }

    // ============================================
    // LOAD STUDENTS FOR DROPDOWN
    // ============================================
    function loadStudentsAC() {
        $.ajax({
            url: 'ajax/active_cases/get_students.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Select Student</option>';
                    response.data.forEach(student => {
                        options += `<option value="${student.student_id}">${student.name} (${student.student_number})</option>`;
                    });
                    $('#studentIdAC').html(options);
                }
            }
        });
    }

    // ============================================
    // LOAD COUNSELORS FOR DROPDOWN
    // ============================================
    function loadCounselorsAC() {
        $.ajax({
            url: 'ajax/active_cases/get_counselors.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Select Counselor</option>';
                    response.data.forEach(counselor => {
                        options += `<option value="${counselor.counselor_id}">${counselor.name} (${counselor.position})</option>`;
                    });
                    $('#counselorIdAC').html(options);
                }
            }
        });
    }

    // ============================================
    // SAVE CASE
    // ============================================
    $('#btnSaveCase').on('click', function() {
        if (!$('#caseForm')[0].checkValidity()) {
            $('#caseForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#caseForm')[0]);
        const caseId = $('#caseId').val();
        const url = caseId ? 'ajax/active_cases/update_case.php' : 'ajax/active_cases/create_case.php';

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveCase').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#caseModal').modal('hide');
                    loadCases();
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
                    text: 'Failed to save case. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveCase').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Case');
            }
        });
    });

    // ============================================
    // VIEW CASE DETAILS
    // ============================================
    window.viewCase = function(caseId) {
        currentCaseId = caseId;
        $.ajax({
            url: 'ajax/active_cases/get_case.php',
            method: 'GET',
            data: { case_id: caseId },
            dataType: 'json',
            beforeSend: function() {
                $('#viewCaseContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
                $('#viewCaseModal').modal('show');
            },
            success: function(response) {
                if (response.success) {
                    displayCaseDetails(response.data);
                } else {
                    $('#viewCaseContent').html('<div class="alert alert-danger">Failed to load case details</div>');
                }
            },
            error: function() {
                $('#viewCaseContent').html('<div class="alert alert-danger">Error loading case details</div>');
            }
        });
    };

    // ============================================
    // DISPLAY CASE DETAILS
    // ============================================
    function displayCaseDetails(caseData) {
        const severityClass = caseData.severity.toLowerCase();
        const statusClass = caseData.status.toLowerCase().replace(/ /g, '-');

        let html = `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-info-circle me-2"></i>Case Information</h6>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Case Number:</span>
                    <span class="detail-value-ac case-number-ac">${caseData.case_number}</span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Case Title:</span>
                    <span class="detail-value-ac"><strong>${caseData.case_title}</strong></span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Type:</span>
                    <span class="detail-value-ac">${caseData.case_type}</span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Severity:</span>
                    <span class="detail-value-ac">
                        <span class="severity-badge-ac severity-${severityClass}">${caseData.severity}</span>
                    </span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Status:</span>
                    <span class="detail-value-ac">
                        <span class="status-badge-ac status-${statusClass}">${caseData.status}</span>
                    </span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Created Date:</span>
                    <span class="detail-value-ac">${caseData.created_at_formatted}</span>
                </div>
            </div>

            <div class="case-detail-section-ac">
                <h6><i class="fas fa-users me-2"></i>People Involved</h6>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Student:</span>
                    <span class="detail-value-ac">${caseData.student_name} (${caseData.student_number})</span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Course:</span>
                    <span class="detail-value-ac">${caseData.course}</span>
                </div>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Counselor:</span>
                    <span class="detail-value-ac">${caseData.counselor_name}</span>
                </div>
            </div>

            ${caseData.case_description ? `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-align-left me-2"></i>Case Description</h6>
                <div class="case-description-box-ac">
                    <p>${caseData.case_description}</p>
                </div>
            </div>` : ''}

            ${caseData.intervention_plan ? `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-clipboard-list me-2"></i>Intervention Plan</h6>
                <div class="case-description-box-ac">
                    <p>${caseData.intervention_plan}</p>
                </div>
            </div>` : ''}

            ${caseData.goals ? `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-bullseye me-2"></i>Goals</h6>
                <div class="case-description-box-ac">
                    <p>${caseData.goals}</p>
                </div>
            </div>` : ''}

            ${caseData.progress ? `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-chart-line me-2"></i>Progress</h6>
                <div class="case-description-box-ac">
                    <p>${caseData.progress}</p>
                </div>
            </div>` : ''}

            <div class="case-detail-section-ac">
                <h6><i class="fas fa-calendar-alt me-2"></i>Session Information</h6>
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Total Sessions:</span>
                    <span class="detail-value-ac sessions-count-ac">${caseData.sessions_count}</span>
                </div>
                ${caseData.next_session_date_formatted ? `
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Next Session:</span>
                    <span class="detail-value-ac">${caseData.next_session_date_formatted}</span>
                </div>` : ''}
                ${caseData.last_update_formatted ? `
                <div class="detail-row-ac">
                    <span class="detail-label-ac">Last Update:</span>
                    <span class="detail-value-ac">${caseData.last_update_formatted}</span>
                </div>` : ''}
            </div>

            ${caseData.sessions && caseData.sessions.length > 0 ? `
            <div class="case-detail-section-ac">
                <h6><i class="fas fa-history me-2"></i>Session History</h6>
                <div class="sessions-timeline">
                    ${caseData.sessions.map(session => `
                        <div class="session-item">
                            <div class="session-header">
                                <span class="session-number">Session #${session.session_number}</span>
                                <span class="session-date">${session.session_date_formatted}</span>
                            </div>
                            <div class="session-details">
                                <p><strong>Type:</strong> ${session.session_type} | <strong>Duration:</strong> ${session.duration_minutes || 'N/A'} mins</p>
                                <p>${session.session_notes}</p>
                                ${session.student_mood ? `<p><strong>Student Mood:</strong> ${session.student_mood}</p>` : ''}
                                ${session.progress_rating ? `
                                <div class="progress-rating-display">
                                    <span><strong>Progress:</strong></span>
                                    <div class="progress-rating-bar">
                                        <div class="progress-rating-fill" style="width: ${session.progress_rating * 10}%"></div>
                                    </div>
                                    <span>${session.progress_rating}/10</span>
                                </div>` : ''}
                            </div>
                            <div class="session-meta">
                                <span><i class="fas fa-user-check"></i> ${session.attendance_status}</span>
                                ${session.session_time ? `<span><i class="fas fa-clock"></i> ${session.session_time}</span>` : ''}
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>` : ''}
        `;

        $('#viewCaseContent').html(html);
    }

    // ============================================
    // EDIT CASE
    // ============================================
    window.editCase = function(caseId) {
        $.ajax({
            url: 'ajax/active_cases/get_case.php',
            method: 'GET',
            data: { case_id: caseId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    populateEditForm(response.data);
                    $('#caseModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Case');
                    loadStudentsAC();
                    loadCounselorsAC();
                    $('#caseModal').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load case data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    function populateEditForm(caseData) {
        $('#caseId').val(caseData.case_id);
        $('#studentIdAC').val(caseData.student_id);
        $('#counselorIdAC').val(caseData.counselor_id);
        $('#caseNumber').val(caseData.case_number);
        $('#caseType').val(caseData.case_type);
        $('#caseTitle').val(caseData.case_title);
        $('#caseSeverity').val(caseData.severity);
        $('#caseDescription').val(caseData.case_description);
        $('#interventionPlan').val(caseData.intervention_plan);
        $('#caseGoals').val(caseData.goals);
        $('#caseProgress').val(caseData.progress);
        $('#nextSessionDate').val(caseData.next_session_date);
        $('#caseStatus').val(caseData.status);
    }

    // ============================================
    // DELETE CASE
    // ============================================
    window.deleteCase = function(caseId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This case and all related sessions will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/active_cases/delete_case.php',
                    method: 'POST',
                    data: { case_id: caseId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadCases();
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
                            text: 'Failed to delete case',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    };

    // ============================================
    // ADD SESSION
    // ============================================
    $('#btnAddSession').on('click', function() {
        if (!currentCaseId) return;
        
        $('#sessionCaseId').val(currentCaseId);
        $('#sessionDate').val(new Date().toISOString().split('T')[0]);
        $('#addSessionModal').modal('show');
    });

    // Progress Rating Slider
    $('#progressRating').on('input', function() {
        $('#progressRatingValue').text($(this).val());
    });

    $('#btnSaveSession').on('click', function() {
        if (!$('#sessionForm')[0].checkValidity()) {
            $('#sessionForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#sessionForm')[0]);

        $.ajax({
            url: 'ajax/active_cases/add_session.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveSession').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#addSessionModal').modal('hide');
                    $('#sessionForm')[0].reset();
                    viewCase(currentCaseId); // Reload case details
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
                    text: 'Failed to save session. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveSession').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Session');
            }
        });
    });

    // ============================================
    // RESET FORM
    // ============================================
    function resetCaseForm() {
        $('#caseForm')[0].reset();
        $('#caseId').val('');
    }

    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#acTableBody').html(`
            <tr>
                <td colspan="10">
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </div>
                </td>
            </tr>
        `);
    }

    console.log('✅ Active Cases script initialized');
});