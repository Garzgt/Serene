/**
 * SERENE Counselor - Student Concerns Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    // Load concerns on page load
    loadConcerns();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadConcerns();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterUrgency, #filterStatus').on('change', function() {
        loadConcerns();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadConcerns();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // View concern details
    $(document).on('click', '.btn-view-concern', function() {
        const concernId = $(this).data('id');
        viewConcernDetails(concernId);
    });

    // ============================================
    // LOAD CONCERNS FUNCTION
    // ============================================
    function loadConcerns() {
        const filters = {
            search: $('#searchInput').val().trim(),
            type: $('#filterType').val(),
            urgency: $('#filterUrgency').val(),
            status: $('#filterStatus').val()
        };

        $.ajax({
            url: 'ajax/student_concerns/get_concerns.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderConcernsTable(response.data);
                    updateStatistics(response.stats);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load student concerns');
            }
        });
    }

    // ============================================
    // RENDER CONCERNS TABLE
    // ============================================
    function renderConcernsTable(data) {
        if (data.length === 0) {
            const emptyHtml = `
                <div class="empty-state-sc">
                    <i class="fas fa-inbox"></i>
                    <h5>No Concerns Found</h5>
                    <p>No student concerns match your filters.</p>
                </div>
            `;
            $('#concernsTableContainer').html(emptyHtml);
            return;
        }

        let html = `
            <table class="concerns-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Concern Type</th>
                        <th>Title</th>
                        <th>Urgency</th>
                        <th>Status</th>
                        <th>Response Preference</th>
                        <th>Submitted Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const urgencyBadge = getUrgencyBadge(item.urgency);
            const statusBadge = getStatusBadge(item.status);
            const title = item.concern_title || 'No title';

            html += `
                <tr>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-sc">${initials}</div>
                            <div class="student-details-sc">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td><strong>${item.concern_type}</strong></td>
                    <td>${truncateText(title, 30)}</td>
                    <td>${urgencyBadge}</td>
                    <td>${statusBadge}</td>
                    <td><small>${item.preferred_response}</small></td>
                    <td>${formatDate(item.submitted_at)}</td>
                    <td>
                        <button class="btn btn-action btn-view btn-view-concern" data-id="${item.concern_id}">
                            <i class="fas fa-eye me-1"></i>View
                        </button>
                    </td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#concernsTableContainer').html(html);
    }

    // ============================================
    // UPDATE STATISTICS
    // ============================================
    function updateStatistics(stats) {
        $('#statTotal').text(stats.total || 0);
        $('#statCritical').text(stats.critical || 0);
        $('#statPending').text(stats.pending || 0);
        $('#statInProgress').text(stats.in_progress || 0);
        $('#statResolved').text(stats.resolved || 0);
    }

    // ============================================
    // VIEW CONCERN DETAILS
    // ============================================
    function viewConcernDetails(concernId) {
        $('#viewConcernModal').modal('show');
        $('#concernDetailsContent').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-maroon" role="status"></div>
                <p class="text-muted mt-2">Loading details...</p>
            </div>
        `);

        $.ajax({
            url: 'ajax/student_concerns/get_concern_details.php',
            method: 'POST',
            data: { concern_id: concernId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderConcernDetails(response.data);
                } else {
                    $('#concernDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#concernDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Failed to load concern details
                    </div>
                `);
            }
        });
    }

    // ============================================
    // RENDER CONCERN DETAILS
    // ============================================
    function renderConcernDetails(data) {
        const urgencyBadge = getUrgencyBadge(data.urgency);
        const statusBadge = getStatusBadge(data.status);

        let html = `
            <div class="concern-details-container">
                <!-- Student Information -->
                <div class="concern-detail-section">
                    <h6><i class="fas fa-user me-2"></i>Student Information</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-row">
                                <strong>Name:</strong>
                                <span>${data.first_name} ${data.last_name}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Student Number:</strong>
                                <span>${data.student_number}</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-row">
                                <strong>Course:</strong>
                                <span>${data.course} ${data.year_level}-${data.section}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Email:</strong>
                                <span>${data.email}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Concern Information -->
                <div class="concern-detail-section">
                    <h6><i class="fas fa-comment-dots me-2"></i>Concern Details</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-row">
                                <strong>Type:</strong>
                                <span>${data.concern_type}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Title:</strong>
                                <span>${data.concern_title || 'No title'}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Urgency:</strong>
                                <span>${urgencyBadge}</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-row">
                                <strong>Status:</strong>
                                <span>${statusBadge}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Preferred Response:</strong>
                                <span>${data.preferred_response}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Submitted:</strong>
                                <span>${formatDateTime(data.submitted_at)}</span>
                            </div>
                        </div>
                    </div>

                    <div class="concern-description-box">
                        <strong>Description:</strong>
                        <p class="mt-2 mb-0">${data.description}</p>
                    </div>
                </div>

                ${data.counselor_notes ? `
                    <!-- Counselor Notes -->
                    <div class="concern-detail-section">
                        <h6><i class="fas fa-sticky-note me-2"></i>Counselor Notes</h6>
                        <div class="counselor-notes-box">
                            ${data.counselor_notes}
                        </div>
                    </div>
                ` : ''}

                <!-- Add Note / Update Status -->
                <div class="add-note-form">
                    <label><i class="fas fa-edit me-1"></i>Add Counselor Note</label>
                    <textarea id="counselorNote" class="form-control" placeholder="Enter your notes here..."></textarea>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label><i class="fas fa-tasks me-1"></i>Update Status</label>
                            <select class="form-select" id="updateStatus">
                                <option value="">Keep Current Status</option>
                                <option value="In Progress" ${data.status === 'Pending' ? '' : 'disabled'}>In Progress</option>
                                <option value="Resolved" ${data.status === 'Resolved' ? 'disabled' : ''}>Resolved</option>
                                <option value="Closed" ${data.status === 'Closed' ? 'disabled' : ''}>Closed</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button class="btn btn-maroon w-100" onclick="updateConcern(${data.concern_id})">
                                <i class="fas fa-save me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#concernDetailsContent').html(html);
    }

    // ============================================
    // UPDATE CONCERN
    // ============================================
    window.updateConcern = function(concernId) {
        const note = $('#counselorNote').val().trim();
        const status = $('#updateStatus').val();

        if (!note && !status) {
            Swal.fire({
                icon: 'warning',
                title: 'No Changes',
                text: 'Please add a note or select a new status.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        $.ajax({
            url: 'ajax/student_concerns/update_status.php',
            method: 'POST',
            data: {
                concern_id: concernId,
                note: note,
                status: status
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Concern updated successfully',
                        confirmButtonColor: '#800000'
                    });
                    $('#viewConcernModal').modal('hide');
                    loadConcerns();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update concern',
                    confirmButtonColor: '#800000'
                });
            }
        });
    };

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getUrgencyBadge(urgency) {
        const badges = {
            'Critical': '<span class="badge badge-critical">Critical</span>',
            'High': '<span class="badge badge-high">High</span>',
            'Medium': '<span class="badge badge-medium">Medium</span>',
            'Low': '<span class="badge badge-low">Low</span>'
        };
        return badges[urgency] || urgency;
    }

    function getStatusBadge(status) {
        const badges = {
            'Pending': '<span class="badge badge-pending">Pending</span>',
            'In Progress': '<span class="badge badge-in-progress">In Progress</span>',
            'Resolved': '<span class="badge badge-resolved">Resolved</span>',
            'Closed': '<span class="badge badge-closed">Closed</span>',
            'Cancelled': '<span class="badge badge-cancelled">Cancelled</span>'
        };
        return badges[status] || status;
    }

    function truncateText(text, maxLength) {
        if (text.length > maxLength) {
            return text.substring(0, maxLength) + '...';
        }
        return text;
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    function formatDateTime(dateString) {
        const date = new Date(dateString);
        const options = {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('en-US', options);
    }

    function showError(message) {
        const html = `
            <div class="alert alert-danger m-4">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
        $('#concernsTableContainer').html(html);
    }

});