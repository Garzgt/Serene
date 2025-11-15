/**
 * Student Concerns JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('💬 Student Concerns Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        type: '',
        urgency: '',
        status: ''
    };

    // ============================================
    // LOAD CONCERNS ON PAGE LOAD
    // ============================================
    loadConcerns();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchSC').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchSC').val();
            currentPage = 1;
            loadConcerns();
        }, 500);
    });

    $('#filterTypeSC, #filterUrgencySC, #filterStatusSC').on('change', function() {
        currentFilters.type = $('#filterTypeSC').val();
        currentFilters.urgency = $('#filterUrgencySC').val();
        currentFilters.status = $('#filterStatusSC').val();
        currentPage = 1;
        loadConcerns();
    });

    // Reset Filters
    $('#btnResetFilterSC').on('click', function() {
        $('#searchSC').val('');
        $('#filterTypeSC').val('');
        $('#filterUrgencySC').val('');
        $('#filterStatusSC').val('');
        currentFilters = { search: '', type: '', urgency: '', status: '' };
        currentPage = 1;
        loadConcerns();
    });

    // View Critical Concerns
    $('#btnViewCriticalSC').on('click', function() {
        $('#filterUrgencySC').val('');
        $('#filterUrgencySC').append('<option value="critical" selected>Critical (High + Critical)</option>');
        currentFilters.urgency = 'critical';
        currentPage = 1;
        loadConcerns();
    });

    // ============================================
    // LOAD CONCERNS FUNCTION
    // ============================================
    function loadConcerns() {
        $.ajax({
            url: 'ajax/student_concerns/get_concerns.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                type: currentFilters.type,
                urgency: currentFilters.urgency,
                status: currentFilters.status
            },
            dataType: 'json',
            beforeSend: function() {
                $('#scTableBody').html(`
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status"></div>
                            <p class="mt-2 text-muted">Loading...</p>
                        </td>
                    </tr>
                `);
            },
            success: function(response) {
                if (response.success) {
                    displayConcerns(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load concerns. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY CONCERNS IN TABLE
    // ============================================
    function displayConcerns(concerns, pagination) {
        let html = '';

        if (concerns.length === 0) {
            html = `
                <tr>
                    <td colspan="9">
                        <div class="empty-state-sc">
                            <i class="fas fa-inbox"></i>
                            <p>No concerns found</p>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            concerns.forEach(concern => {
                const urgencyClass = concern.urgency.toLowerCase();
                const statusClass = concern.status.toLowerCase().replace(/ /g, '-');
                const counselorName = concern.counselor_name || '<em class="text-muted">Not assigned</em>';

                html += `
                    <tr class="urgency-${urgencyClass}">
                        <td><strong>#${concern.concern_id}</strong></td>
                        <td>
                            <div class="student-info-sc">
                                <span class="student-name-sc">${concern.student_name}</span>
                                <span class="student-number-sc">${concern.student_number}</span>
                            </div>
                        </td>
                        <td><strong>${concern.concern_type}</strong></td>
                        <td>
                            <span class="urgency-badge-sc urgency-${urgencyClass}">
                                ${concern.urgency}
                            </span>
                        </td>
                        <td>${concern.preferred_response}</td>
                        <td>${counselorName}</td>
                        <td>
                            <span class="status-badge-sc status-${statusClass}">
                                ${concern.status}
                            </span>
                        </td>
                        <td>${concern.submitted_at_formatted}</td>
                        <td>
                            <div class="action-buttons-sc">
                                <button class="btn-action-sc btn-view-sc" onclick="viewConcern(${concern.concern_id})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn-action-sc btn-assign-sc" onclick="assignCounselorSC(${concern.concern_id})">
                                    <i class="fas fa-user-md"></i> Assign
                                </button>
                                <button class="btn-action-sc btn-status-sc" onclick="updateStatusSC(${concern.concern_id})">
                                    <i class="fas fa-flag"></i> Status
                                </button>
                                <button class="btn-action-sc btn-delete-sc" onclick="deleteConcern(${concern.concern_id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        $('#scTableBody').html(html);
        displayPagination(pagination);
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info-sc">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} entries
            </div>
            <div class="pagination-buttons-sc">
                <button class="pagination-btn-sc" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePageSC(${pagination.current_page - 1})">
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
                    <button class="pagination-btn-sc ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePageSC(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn-sc" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn-sc" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePageSC(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainerSC').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePageSC = function(page) {
        currentPage = page;
        loadConcerns();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // VIEW CONCERN DETAILS
    // ============================================
    window.viewConcern = function(concernId) {
        $.ajax({
            url: 'ajax/student_concerns/get_concern.php',
            method: 'GET',
            data: { concern_id: concernId },
            dataType: 'json',
            beforeSend: function() {
                $('#viewConcernContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
                $('#viewConcernModal').modal('show');
            },
            success: function(response) {
                if (response.success) {
                    displayConcernDetails(response.data);
                } else {
                    $('#viewConcernContent').html('<div class="alert alert-danger">Failed to load concern details</div>');
                }
            },
            error: function() {
                $('#viewConcernContent').html('<div class="alert alert-danger">Error loading concern details</div>');
            }
        });
    };

    // ============================================
    // DISPLAY CONCERN DETAILS
    // ============================================
    function displayConcernDetails(concern) {
        const urgencyClass = concern.urgency.toLowerCase();
        const statusClass = concern.status.toLowerCase().replace(/ /g, '-');

        let html = `
            <div class="concern-detail-section-sc">
                <h6><i class="fas fa-user me-2"></i>Student Information</h6>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Name:</span>
                    <span class="detail-value-sc">${concern.student_name}</span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Student Number:</span>
                    <span class="detail-value-sc">${concern.student_number}</span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Course:</span>
                    <span class="detail-value-sc">${concern.course}</span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Contact:</span>
                    <span class="detail-value-sc">${concern.contact_number || 'N/A'}</span>
                </div>
            </div>

            <div class="concern-detail-section-sc">
                <h6><i class="fas fa-comment-dots me-2"></i>Concern Details</h6>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Concern Type:</span>
                    <span class="detail-value-sc"><strong>${concern.concern_type}</strong></span>
                </div>
                ${concern.concern_title ? `
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Title:</span>
                    <span class="detail-value-sc">${concern.concern_title}</span>
                </div>` : ''}
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Urgency:</span>
                    <span class="detail-value-sc">
                        <span class="urgency-badge-sc urgency-${urgencyClass}">${concern.urgency}</span>
                    </span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Preferred Response:</span>
                    <span class="detail-value-sc">${concern.preferred_response}</span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Status:</span>
                    <span class="detail-value-sc">
                        <span class="status-badge-sc status-${statusClass}">${concern.status}</span>
                    </span>
                </div>
                <div class="detail-row-sc">
                    <span class="detail-label-sc">Date Submitted:</span>
                    <span class="detail-value-sc">${concern.submitted_at_formatted}</span>
                </div>
            </div>

            <div class="concern-detail-section-sc">
                <h6><i class="fas fa-align-left me-2"></i>Description</h6>
                <div class="concern-description-box">
                    <p>${concern.description}</p>
                </div>
            </div>

          ${concern.counselor_name ? `
<div class="concern-detail-section-sc">
    <h6><i class="fas fa-user-md me-2"></i>Assigned Counselor</h6>
    <div class="detail-row-sc">
        <span class="detail-label-sc">Counselor:</span>
        <span class="detail-value-sc">${concern.counselor_name}</span>
    </div>
    ${concern.counselor_notes ? `
    <div class="detail-row-sc">
        <span class="detail-label-sc">
            <i class="fas fa-lock text-warning"></i> Counselor Notes (Private):
        </span>
        <span class="detail-value-sc">
            <div class="alert alert-warning mb-0">
                <small>${concern.counselor_notes}</small>
            </div>
        </span>
    </div>` : ''}
    ${concern.student_notes ? `
    <div class="detail-row-sc">
        <span class="detail-label-sc">
            <i class="fas fa-user text-info"></i> Student Notes (Visible):
        </span>
        <span class="detail-value-sc">
            <div class="alert alert-info mb-0">
                <small>${concern.student_notes}</small>
            </div>
        </span>
    </div>` : ''}
</div>` : ''}   

            ${concern.resolution_notes ? `
            <div class="concern-detail-section-sc">
                <h6><i class="fas fa-check-circle me-2"></i>Resolution</h6>
                <div class="concern-description-box">
                    <p>${concern.resolution_notes}</p>
                </div>
                ${concern.resolved_at_formatted ? `<small class="text-muted">Resolved: ${concern.resolved_at_formatted}</small>` : ''}
            </div>` : ''}
        `;

        $('#viewConcernContent').html(html);
    }

    // ============================================
    // ASSIGN COUNSELOR
    // ============================================
    window.assignCounselorSC = function(concernId) {
        $.ajax({
            url: 'ajax/student_concerns/get_concern.php',
            method: 'GET',
            data: { concern_id: concernId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const concern = response.data;
                    $('#assignConcernId').val(concern.concern_id);
                    $('#assignStudentNameSC').val(concern.student_name + ' (' + concern.student_number + ')');
                    $('#assignConcernType').val(concern.concern_type + ' - ' + concern.urgency + ' Urgency');
                    loadCounselorsDropdownSC();
                    $('#assignCounselorModalSC').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load concern data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    function loadCounselorsDropdownSC() {
        $.ajax({
            url: 'ajax/student_concerns/get_counselors.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Choose counselor...</option>';
                    response.data.forEach(counselor => {
                        options += `<option value="${counselor.counselor_id}">${counselor.name} (${counselor.position})</option>`;
                    });
                    $('#assignCounselorSelectSC').html(options);
                }
            }
        });
    }

    $('#btnSaveAssignmentSC').on('click', function() {
        if (!$('#assignCounselorFormSC')[0].checkValidity()) {
            $('#assignCounselorFormSC')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#assignCounselorFormSC')[0]);

        $.ajax({
            url: 'ajax/student_concerns/assign_counselor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveAssignmentSC').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Assigning...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#assignCounselorModalSC').modal('hide');
                    loadConcerns();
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
                $('#btnSaveAssignmentSC').prop('disabled', false).html('<i class="fas fa-user-plus me-2"></i>Assign Counselor');
            }
        });
    });

    // ============================================
    // UPDATE STATUS
    // ============================================
    window.updateStatusSC = function(concernId) {
        $.ajax({
            url: 'ajax/student_concerns/get_concern.php',
            method: 'GET',
            data: { concern_id: concernId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const concern = response.data;
                    $('#statusConcernId').val(concern.concern_id);
                    $('#currentStatusSC').val(concern.status);
                    $('#updateStatusModalSC').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load concern data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    $('#btnSaveStatusSC').on('click', function() {
        if (!$('#updateStatusFormSC')[0].checkValidity()) {
            $('#updateStatusFormSC')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#updateStatusFormSC')[0]);

        $.ajax({
            url: 'ajax/student_concerns/update_status.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveStatusSC').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Updating...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#updateStatusModalSC').modal('hide');
                    loadConcerns();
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
                $('#btnSaveStatusSC').prop('disabled', false).html('<i class="fas fa-check me-2"></i>Update Status');
            }
        });
    });

    // ============================================
    // DELETE CONCERN
    // ============================================
    window.deleteConcern = function(concernId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This concern will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/student_concerns/delete_concern.php',
                    method: 'POST',
                    data: { concern_id: concernId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadConcerns();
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
                            text: 'Failed to delete concern',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    };

    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#scTableBody').html(`
            <tr>
                <td colspan="9">
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </div>
                </td>
            </tr>
        `);
    }

    console.log('✅ Student Concerns script initialized');
});