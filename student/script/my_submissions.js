/**
 * MY SUBMISSIONS - JavaScript
 * Simple version without search
 */

$(document).ready(function() {
    
    // Load concerns on page load
    loadConcerns();

    // Status filter - auto refresh
    $('#statusFilter').on('change', function() {
        loadConcerns();
    });

    // Urgency filter - auto refresh
    $('#urgencyFilter').on('change', function() {
        loadConcerns();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        const $icon = $(this).find('i');
        $icon.addClass('fa-spin');
        
        // Clear all filters
        $('#statusFilter').val('');
        $('#urgencyFilter').val('');
        
        loadConcerns();
        
        setTimeout(() => {
            $icon.removeClass('fa-spin');
        }, 1000);
    });

    // Close modal
    $('#closeModal').on('click', function() {
        $('#viewConcernModal').removeClass('show');
    });

    // Close modal on backdrop click
    $('#viewConcernModal').on('click', function(e) {
        if ($(e.target).is('#viewConcernModal')) {
            $(this).removeClass('show');
        }
    });

    // Close modal on ESC key
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('#viewConcernModal').removeClass('show');
        }
    });

});

// Load Concerns Function
function loadConcerns() {
    const status = $('#statusFilter').val();
    const urgency = $('#urgencyFilter').val();

    // Show loading
    $('#concernsTableBody').html(`
        <tr>
            <td colspan="8" class="ms-table-loading">
                <div class="ms-loading-spinner"></div>
                <p>Loading submissions...</p>
            </td>
        </tr>
    `);

    $.ajax({
        url: 'ajax/my_submissions/get_concerns.php',
        method: 'GET',
        data: {
            status: status,
            urgency: urgency
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                displayConcerns(response.data, { status, urgency });
            } else {
                showError(response.message);
            }
        },
        error: function() {
            showError('Failed to load concerns. Please try again.');
        }
    });
}

// Display Concerns in Table
function displayConcerns(concerns, filters) {
    if (concerns.length === 0) {
        showEmptyState(filters);
        return;
    }

    let html = '';
    concerns.forEach(concern => {
        const statusClass = getStatusClass(concern.status);
        const urgencyClass = getUrgencyClass(concern.urgency);
        
        html += `
            <tr>
                <td><strong>#${concern.concern_id}</strong></td>
                <td><span class="ms-concern-type">${concern.concern_type}</span></td>
                <td class="ms-description-cell">${truncateText(concern.description, 60)}</td>
                <td><span class="ms-badge ${urgencyClass}">${concern.urgency}</span></td>
                <td><span class="ms-badge ${statusClass}">${concern.status}</span></td>
                <td>${concern.counselor_name || '<span class="text-muted">Unassigned</span>'}</td>
                <td><span class="ms-date">${concern.submitted_date}</span></td>
                <td>
                    <button class="ms-btn ms-btn-view view-concern-btn" data-id="${concern.concern_id}" title="View Details">
                        <i class="fas fa-eye me-1"></i>View
                    </button>
                </td>
            </tr>
        `;
    });

    $('#concernsTableBody').html(html);

    // Attach click event to view buttons
    $('.view-concern-btn').on('click', function() {
        const concernId = $(this).data('id');
        viewConcernDetails(concernId);
    });
}

// Show Empty State
function showEmptyState(filters) {
    const hasFilters = filters.status || filters.urgency;
    
    let message = '';
    let activeFilters = [];
    
    if (filters.status) {
        activeFilters.push(`Status: <strong>${filters.status}</strong>`);
    }
    if (filters.urgency) {
        activeFilters.push(`Urgency: <strong>${filters.urgency}</strong>`);
    }
    
    if (hasFilters) {
        message = `
            <i class="fas fa-filter" style="font-size: 48px; color: #dee2e6; margin-bottom: 15px;"></i>
            <p style="font-size: 16px; color: #2c3e50; margin-bottom: 10px;"><strong>No results found</strong></p>
            <p style="font-size: 14px; color: #6c757d; margin-bottom: 15px;">
                No submissions match the selected filters
            </p>
            <div style="background: #f8f9fa; padding: 12px 20px; border-radius: 8px; display: inline-block; margin-bottom: 15px;">
                <p style="margin: 0; font-size: 13px; color: #6c757d;">
                    <strong>Active filters:</strong><br>
                    ${activeFilters.join(' | ')}
                </p>
            </div>
            <br>
            <button class="ms-btn ms-btn-secondary" onclick="clearAllFilters()" style="margin-top: 10px;">
                <i class="fas fa-times-circle me-2"></i>Clear Filters
            </button>
        `;
    } else {
        message = `
            <i class="fas fa-inbox" style="font-size: 48px; color: #dee2e6; margin-bottom: 15px;"></i>
            <p style="font-size: 16px; color: #2c3e50; margin-bottom: 10px;"><strong>No submissions yet</strong></p>
            <p style="font-size: 14px; color: #6c757d; margin-bottom: 15px;">
                You haven't submitted any concerns yet
            </p>
            <button class="ms-btn ms-btn-primary quick-action-btn" data-page="submit-concern">
                <i class="fas fa-plus-circle me-2"></i>Submit Your First Concern
            </button>
        `;
    }
    
    $('#concernsTableBody').html(`
        <tr>
            <td colspan="8" class="ms-table-empty">
                ${message}
            </td>
        </tr>
    `);
}

// Clear All Filters
function clearAllFilters() {
    $('#statusFilter').val('');
    $('#urgencyFilter').val('');
    loadConcerns();
}

// View Concern Details
function viewConcernDetails(concernId) {
    $('#viewConcernModal').addClass('show');
    $('#modalBody').html(`
        <div class="text-center py-4">
            <div class="ms-loading-spinner"></div>
            <p class="mt-3">Loading details...</p>
        </div>
    `);

    $.ajax({
        url: 'ajax/my_submissions/get_concern_details.php',
        method: 'GET',
        data: { concern_id: concernId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                displayConcernDetails(response.data);
            } else {
                $('#modalBody').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        ${response.message}
                    </div>
                `);
            }
        },
        error: function() {
            $('#modalBody').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to load details.
                </div>
            `);
        }
    });
}

// Display Concern Details in Modal
function displayConcernDetails(concern) {
    const statusClass = getStatusClass(concern.status);
    const urgencyClass = getUrgencyClass(concern.urgency);
    
    let html = `
        <div class="ms-detail-row">
            <div class="ms-detail-label">Reference Number</div>
            <div class="ms-detail-value"><strong>#${concern.concern_id}</strong></div>
        </div>

        <div class="ms-detail-row">
            <div class="ms-detail-label">Concern Type</div>
            <div class="ms-detail-value">${concern.concern_type}</div>
        </div>

        ${concern.concern_title ? `
        <div class="ms-detail-row">
            <div class="ms-detail-label">Title</div>
            <div class="ms-detail-value">${concern.concern_title}</div>
        </div>
        ` : ''}

        <div class="ms-detail-row">
            <div class="ms-detail-label">Description</div>
            <div class="ms-detail-value ms-detail-description">${concern.description}</div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="ms-detail-row">
                    <div class="ms-detail-label">Urgency</div>
                    <div class="ms-detail-value">
                        <span class="ms-badge ${urgencyClass}">${concern.urgency}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="ms-detail-row">
                    <div class="ms-detail-label">Status</div>
                    <div class="ms-detail-value">
                        <span class="ms-badge ${statusClass}">${concern.status}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="ms-detail-row">
            <div class="ms-detail-label">Preferred Response</div>
            <div class="ms-detail-value">${concern.preferred_response}</div>
        </div>

        <div class="ms-detail-row">
    <div class="ms-detail-label">Assigned Counselor</div>
    <div class="ms-detail-value">
        ${concern.counselor_name || '<span class="text-muted">Not yet assigned</span>'}
        ${concern.specialization ? `<br><small class="text-muted"><i class="fas fa-star me-1"></i>${concern.specialization}</small>` : ''}
        ${concern.office_location ? `<br><small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i>${concern.office_location}</small>` : ''}
    </div>
</div>

${concern.student_notes ? `
<div class="alert alert-info ms-student-notes-box" style="margin-top: 15px; margin-bottom: 15px; border-left: 4px solid #0dcaf0;">
    <h6 class="alert-heading mb-2">
        <i class="fas fa-info-circle me-2"></i>Message from Guidance Office
    </h6>
    <p class="mb-0" style="font-size: 14px; line-height: 1.6;">${concern.student_notes}</p>
</div>
` : ''}

        <div class="row">
            <div class="col-md-6">
                <div class="ms-detail-row">
                    <div class="ms-detail-label">Submitted On</div>
                    <div class="ms-detail-value">${concern.submitted_at}</div>
                </div>
            </div>
            ${concern.resolved_at ? `
            <div class="col-md-6">
                <div class="ms-detail-row">
                    <div class="ms-detail-label">Resolved On</div>
                    <div class="ms-detail-value">${concern.resolved_at}</div>
                </div>
            </div>
            ` : ''}
        </div>

        ${concern.resolution_notes ? `
        <div class="ms-detail-row">
            <div class="ms-detail-label">Resolution Notes</div>
            <div class="ms-detail-value ms-detail-description">${concern.resolution_notes}</div>
        </div>
        ` : ''}
    `;

    $('#modalBody').html(html);
}

// Helper Functions
function getStatusClass(status) {
    const classMap = {
        'Pending': 'ms-badge-pending',
        'In Progress': 'ms-badge-progress',
        'Resolved': 'ms-badge-resolved',
        'Closed': 'ms-badge-closed',
        'Cancelled': 'ms-badge-cancelled'
    };
    return classMap[status] || 'ms-badge-pending';
}

function getUrgencyClass(urgency) {
    const classMap = {
        'Low': 'ms-badge-low',
        'Medium': 'ms-badge-medium',
        'High': 'ms-badge-high',
        'Critical': 'ms-badge-critical'
    };
    return classMap[urgency] || 'ms-badge-medium';
}

function truncateText(text, length) {
    if (!text) return '';
    if (text.length <= length) return text;
    return text.substring(0, length) + '...';
}

function showError(message) {
    $('#concernsTableBody').html(`
        <tr>
            <td colspan="8" class="ms-table-empty">
                <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #dc3545; margin-bottom: 15px;"></i>
                <p style="font-size: 16px; color: #dc3545; margin-bottom: 10px;"><strong>Error</strong></p>
                <p style="font-size: 14px; color: #6c757d;">${message}</p>
            </td>
        </tr>
    `);
}