/**
 * SERENE Counselor - Student Concerns Script
 * Auto-refresh on search/filter changes
 * WITH DEBUGGING FOR ON HOLD STATUS
 */

$(document).ready(function () {

    // Load concerns on page load
    loadConcerns();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function () {
            loadConcerns();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterUrgency, #filterStatus').on('change', function () {
        loadConcerns();
    });

    // Refresh button
    $('#refreshBtn').on('click', function () {
        $(this).find('i').addClass('fa-spin');
        loadConcerns();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // View concern details
    $(document).on('click', '.btn-view-concern', function () {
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

        console.log('Loading concerns with filters:', filters); // DEBUG

        $.ajax({
            url: 'ajax/student_concerns/get_concerns.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function (response) {
                console.log('Concerns loaded:', response); // DEBUG
                if (response.success) {
                    renderConcernsTable(response.data);
                    updateStatistics(response.stats);
                } else {
                    showError(response.message);
                }
            },
            error: function (xhr, status, error) {
                console.error('Ajax Error:', status, error); // DEBUG
                showError('Failed to load student concerns');
            }
        });
    }

    // ============================================
    // RENDER CONCERNS TABLE
    // ============================================
    function renderConcernsTable(data) {
        console.log('Rendering table with data:', data); // DEBUG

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
            console.log('Item status:', item.status); // DEBUG each item's status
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
        console.log('Updating statistics:', stats); // DEBUG
        $('#statTotal').text(stats.total || 0);
        $('#statCritical').text(stats.critical || 0);
        $('#statPending').text(stats.pending || 0);
        $('#statInProgress').text(stats.in_progress || 0);
        $('#statOnHold').text(stats.on_hold || 0);
        $('#statResolved').text(stats.resolved || 0);
    }

    // ============================================
    // VIEW CONCERN DETAILS
    // ============================================
    function viewConcernDetails(concernId) {
        console.log('Viewing concern ID:', concernId); // DEBUG
        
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
            success: function (response) {
                console.log('Concern details loaded:', response); // DEBUG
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
            error: function (xhr, status, error) {
                console.error('Load details error:', status, error); // DEBUG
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
    // RENDER CONCERN DETAILS - WITH ON HOLD STATUS
    // ============================================
    function renderConcernDetails(data) {
        console.log('Rendering concern with status:', data.status); // DEBUG
        
        const urgencyBadge = getUrgencyBadge(data.urgency);
        const statusBadge = getStatusBadge(data.status);
        const descriptionText = data.description ? data.description.trim() : 'No description provided';

        let html = `
        <div class="concern-details-container">
            <!-- Student Information -->
            <div class="concern-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-user me-2"></i>Student Information</h6>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Name:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.first_name} ${data.last_name}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Student Number:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.student_number}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Email:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.email}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Course:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.course} ${data.year_level}-${data.section}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Phone Number:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">
                                ${data.contact_number ? `<a href="tel:${data.contact_number}" style="color: #800000; text-decoration: none;"><i class="fas fa-phone me-1"></i>${data.contact_number}</a>` : '<span class="text-muted">Not provided</span>'}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Concern Information -->
            <div class="concern-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-comment-dots me-2"></i>Concern Details</h6>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Type:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.concern_type}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Title:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.concern_title || 'No title'}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Urgency:</strong>
                            <span>${urgencyBadge}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Status:</strong>
                            <span>${statusBadge}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Preferred Response:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.preferred_response}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Submitted:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${formatDateTime(data.submitted_at)}</span>
                        </div>
                    </div>
                </div>

                <div class="concern-description-box" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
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

            ${data.counselor_notes ? `
            <!-- Counselor Notes (Internal) -->
            <div class="concern-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-sticky-note me-2"></i>Counselor Notes (Internal)</h6>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                    <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Notes:</strong>
                    <div style="
                        color: #000000 !important; 
                        background-color: #fff9e6 !important;
                        padding: 12px; 
                        border-radius: 6px;
                        border: 1px solid #ffc107;
                        line-height: 1.7;
                        font-size: 14px;
                        font-weight: 400;
                        min-height: 80px;
                        white-space: pre-wrap;
                        word-wrap: break-word;
                    ">${data.counselor_notes}</div>
                </div>
            </div>
            ` : ''}

            ${data.student_notes ? `
            <!-- Student Notes (Admin Guidance) -->
            <div class="concern-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-info-circle me-2"></i>Admin Guidance to Student</h6>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                    <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Guidance:</strong>
                    <div style="
                        color: #000000 !important; 
                        background-color: #e7f4ff !important;
                        padding: 12px; 
                        border-radius: 6px;
                        border: 1px solid #17a2b8;
                        line-height: 1.7;
                        font-size: 14px;
                        font-weight: 400;
                        min-height: 80px;
                        white-space: pre-wrap;
                        word-wrap: break-word;
                    ">${data.student_notes}</div>
                </div>
            </div>
            ` : ''}

            <!-- Add Note / Update Status -->
            <div class="add-note-form" style="margin-top: 25px; padding-top: 20px; border-top: 2px solid #e0e0e0;">
                <label style="color: #2c3e50 !important; font-weight: 600; font-size: 14px; display: block; margin-bottom: 8px;">
                    <i class="fas fa-edit me-1"></i>Add Counselor Note (Internal)
                </label>
                <textarea 
                    id="counselorNote" 
                    class="form-control" 
                    placeholder="Enter your notes here..." 
                    style="
                        color: #000000 !important; 
                        background-color: #ffffff !important;
                        min-height: 100px;
                        font-size: 14px;
                        border: 1px solid #dee2e6;
                        border-radius: 8px;
                        padding: 12px;
                    "
                ></textarea>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <label style="color: #2c3e50 !important; font-weight: 600; font-size: 14px; display: block; margin-bottom: 8px;">
                            <i class="fas fa-tasks me-1"></i>Update Status (Current: ${data.status})
                        </label>
                        <select class="form-select" id="updateStatus" style="color: #000000 !important; font-size: 14px;">
                            <option value="">Keep Current Status</option>
                            <option value="In Progress">In Progress</option>
                            <option value="On Hold">On Hold</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Closed">Closed</option>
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
        
        // DEBUG: Check if select is properly created
        setTimeout(() => {
            console.log('Status dropdown created:', $('#updateStatus'));
            console.log('Options:', $('#updateStatus option').length);
        }, 100);
    }

    // ============================================
    // UPDATE CONCERN - WITH DEBUGGING
    // ============================================
    window.updateConcern = function (concernId) {
        const note = $('#counselorNote').val().trim();
        const status = $('#updateStatus').val();
        
        // DEBUG LINES
        console.log('=== UPDATE CONCERN DEBUG ===');
        console.log('Concern ID:', concernId);
        console.log('Selected Status:', status);
        console.log('Status Element:', $('#updateStatus'));
        console.log('Status Element Value:', $('#updateStatus').val());
        console.log('All Options:', $('#updateStatus option').map(function() {
            return $(this).val() + ': ' + $(this).text();
        }).get());
        console.log('Note:', note);
        console.log('===========================');

        if (!note && !status) {
            Swal.fire({
                icon: 'warning',
                title: 'No Changes',
                text: 'Please add a note or select a new status.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        // DEBUG LINE
        console.log('Sending to server:', {
            concern_id: concernId,
            note: note,
            status: status
        });

        $.ajax({
            url: 'ajax/student_concerns/update_status.php',
            method: 'POST',
            data: {
                concern_id: concernId,
                note: note,
                status: status
            },
            dataType: 'json',
            success: function (response) {
                console.log('Update Response:', response);
                console.log('Debug Status from server:', response.debug_status);
                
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
            error: function (xhr, status, error) {
                console.error('Update error:', status, error);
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
            'Critical': '<span class="badge badge-critical" style="background: #dc3545 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Critical</span>',
            'High': '<span class="badge badge-high" style="background: #ff6b6b !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">High</span>',
            'Medium': '<span class="badge badge-medium" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Medium</span>',
            'Low': '<span class="badge badge-low" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Low</span>'
        };
        return badges[urgency] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${urgency}</span>`;
    }

    function getStatusBadge(status) {
        console.log('Creating badge for status:', status); // DEBUG
        const badges = {
            'Pending': '<span class="badge badge-pending" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Pending</span>',
            'In Progress': '<span class="badge badge-in-progress" style="background: #17a2b8 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">In Progress</span>',
            'On Hold': '<span class="badge badge-on-hold" style="background: #fd7e14 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">⏸ On Hold</span>',
            'Resolved': '<span class="badge badge-resolved" style="background: #28a745 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Resolved</span>',
            'Closed': '<span class="badge badge-closed" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Closed</span>',
            'Cancelled': '<span class="badge badge-cancelled" style="background: #dc3545 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Cancelled</span>'
        };
        return badges[status] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${status}</span>`;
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