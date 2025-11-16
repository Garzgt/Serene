/**
 * SERENE Counselor - Incident Reports Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    let editingIncidentId = null;

    // Load incidents on page load
    loadIncidents();
    loadStudents();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadIncidents();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterCategory, #filterStatus').on('change', function() {
        loadIncidents();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadIncidents();
        loadStudents();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // Create new incident button
    $('#createIncidentBtn').on('click', function() {
        editingIncidentId = null;
        $('#incidentModalTitle').html('<i class="fas fa-file-alt me-2"></i>Create Incident Report');
        $('#incidentForm')[0].reset();
        setCurrentDateTime();
        $('#incidentModal').modal('show');
    });

    // Save as draft button
    $('#saveDraftBtn').on('click', function() {
        submitIncident('Draft');
    });

    // Submit incident form
    $('#incidentForm').on('submit', function(e) {
        e.preventDefault();
        submitIncident('Submitted');
    });

    // View incident details
    $(document).on('click', '.btn-view-incident', function() {
        const incidentId = $(this).data('id');
        viewIncidentDetails(incidentId);
    });

    // Edit incident (only drafts)
    $(document).on('click', '.btn-edit-incident', function() {
        const incidentId = $(this).data('id');
        editIncident(incidentId);
    });

    // Print incident
    $(document).on('click', '.btn-print-incident', function() {
        const incidentId = $(this).data('id');
        printIncident(incidentId);
    });

// Print from modal
$('#printIncidentBtn').on('click', function() {
    const currentIncidentId = $('#viewIncidentModal').data('incident-id');
    if (currentIncidentId) {
        printIncident(currentIncidentId);
    }
});
    // ============================================
    // LOAD INCIDENTS FUNCTION
    // ============================================
    function loadIncidents() {
        const filters = {
            search: $('#searchInput').val().trim(),
            type: $('#filterType').val(),
            category: $('#filterCategory').val(),
            status: $('#filterStatus').val()
        };

        $.ajax({
            url: 'ajax/incident_reports/get_incidents.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderIncidentsTable(response.data);
                    updateStatistics(response.stats);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load incident reports');
            }
        });
    }

    // ============================================
    // LOAD STUDENTS DROPDOWN
    // ============================================
    function loadStudents() {
        $.ajax({
            url: 'ajax/incident_reports/get_students.php',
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
    // RENDER INCIDENTS TABLE
    // ============================================
    function renderIncidentsTable(data) {
        if (data.length === 0) {
            const emptyHtml = `
                <div class="empty-state-ir">
                    <i class="fas fa-inbox"></i>
                    <h5>No Incident Reports Found</h5>
                    <p>No incident reports match your filters.</p>
                </div>
            `;
            $('#incidentsTableContainer').html(emptyHtml);
            return;
        }

        let html = `
            <table class="incidents-table">
                <thead>
                    <tr>
                        <th>Case #</th>
                        <th>Student</th>
                        <th>Incident Type</th>
                        <th>Category</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const categoryBadge = getCategoryBadge(item.incident_category);
            const statusBadge = getStatusBadge(item.status);
            const caseNumber = `INC-${String(item.incident_id).padStart(5, '0')}`;

            html += `
                <tr>
                    <td><strong>${caseNumber}</strong></td>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-ir">${initials}</div>
                            <div class="student-details-ir">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>${item.incident_type}</td>
                    <td>${categoryBadge}</td>
                    <td>
                        <small>
                            ${formatDate(item.incident_date)}<br>
                            ${item.incident_time ? formatTime(item.incident_time) : 'N/A'}
                        </small>
                    </td>
                    <td><small>${item.incident_location || 'N/A'}</small></td>
                    <td>${statusBadge}</td>
                    <td>
                        <button class="btn btn-action btn-view btn-view-incident" data-id="${item.incident_id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${item.status === 'Draft' ? `
                            <button class="btn btn-action btn-edit btn-edit-incident" data-id="${item.incident_id}">
                                <i class="fas fa-edit"></i>
                            </button>
                        ` : ''}
                        <button class="btn btn-action btn-print btn-print-incident" data-id="${item.incident_id}">
                            <i class="fas fa-print"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#incidentsTableContainer').html(html);
    }

    // ============================================
    // UPDATE STATISTICS
    // ============================================
    function updateStatistics(stats) {
        $('#statTotal').text(stats.total || 0);
        $('#statDraft').text(stats.draft || 0);
        $('#statSubmitted').text(stats.submitted || 0);
        $('#statCritical').text(stats.critical || 0);
    }

    // ============================================
    // SUBMIT INCIDENT
    // ============================================
    function submitIncident(status) {
        const formData = {
            incident_id: editingIncidentId,
            student_id: $('#studentId').val(),
            incident_type: $('#incidentType').val(),
            incident_category: $('#incidentCategory').val(),
            incident_date: $('#incidentDate').val(),
            incident_time: $('#incidentTime').val(),
            incident_location: $('#incidentLocation').val(),
            description: $('#incidentDescription').val(),
            action_taken: $('#actionTaken').val(),
            witnesses: $('#witnesses').val(),
            remarks: $('#remarks').val(),
            status: status
        };

        // Validate required fields only if submitting
        if (status === 'Submitted') {
            if (!formData.student_id || !formData.incident_type || !formData.incident_category || 
                !formData.incident_date || !formData.description || !formData.action_taken) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Incomplete Form',
                    text: 'Please fill all required fields.',
                    confirmButtonColor: '#800000'
                });
                return;
            }
        }

        $.ajax({
            url: 'ajax/incident_reports/create_incident.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: status === 'Draft' ? 'Report saved as draft' : 'Incident report submitted successfully',
                        confirmButtonColor: '#800000'
                    });
                    $('#incidentModal').modal('hide');
                    loadIncidents();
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
                    text: 'Failed to save incident report',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // VIEW INCIDENT DETAILS
    // ============================================
    function viewIncidentDetails(incidentId) {
        $('#viewIncidentModal').modal('show');

         $('#viewIncidentModal').data('incident-id', incidentId);
         
        $('#incidentDetailsContent').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-maroon" role="status"></div>
                <p class="text-muted mt-2">Loading details...</p>
            </div>
        `);

        $.ajax({
            url: 'ajax/incident_reports/get_incident_details.php',
            method: 'POST',
            data: { incident_id: incidentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderIncidentDetails(response.data);
                } else {
                    $('#incidentDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#incidentDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Failed to load incident details
                    </div>
                `);
            }
        });
    }

    // ============================================
    // RENDER INCIDENT DETAILS
    // ============================================
    function renderIncidentDetails(data) {
        const caseNumber = `INC-${String(data.incident_id).padStart(5, '0')}`;
        const categoryBadge = getCategoryBadge(data.incident_category);
        const statusBadge = getStatusBadge(data.status);

        let html = `
            <div class="incident-report-print">
                <!-- Report Header -->
                <div class="report-header text-center mb-4">
                    <h6 class="fw-bold mb-1">PAMANTASAN NG SILANGAN - STO. TOMAS CAMPUS</h6>
                    <p class="mb-1">Office of Student Affairs</p>
                    <h5 class="report-title text-maroon">INCIDENT REPORT</h5>
                    <p class="mb-0">Case #: ${caseNumber}</p>
                </div>

                <!-- Student Information -->
                <div class="report-section">
                    <h6 class="text-maroon mb-3"><i class="fas fa-user me-2"></i>Student Information</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                            <p><strong>Student Number:</strong> ${data.student_number}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Course:</strong> ${data.course} ${data.year_level}-${data.section}</p>
                            <p><strong>Contact:</strong> ${data.contact_number || 'N/A'}</p>
                        </div>
                    </div>
                </div>

                <!-- Incident Information -->
                <div class="report-section">
                    <h6 class="text-maroon mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Incident Details</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Date:</strong> ${formatDate(data.incident_date)}</p>
                            <p><strong>Time:</strong> ${data.incident_time ? formatTime(data.incident_time) : 'N/A'}</p>
                            <p><strong>Location:</strong> ${data.incident_location || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Type:</strong> ${data.incident_type}</p>
                            <p><strong>Category:</strong> ${categoryBadge}</p>
                            <p><strong>Status:</strong> ${statusBadge}</p>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="report-section">
                    <h6 class="text-maroon mb-3"><i class="fas fa-file-text me-2"></i>Narrative Report</h6>
                    <div class="alert alert-light">
                        ${data.description}
                    </div>
                </div>

                <!-- Action Taken -->
                <div class="report-section">
                    <h6 class="text-maroon mb-3"><i class="fas fa-clipboard-check me-2"></i>Action Taken</h6>
                    <div class="alert alert-warning">
                        ${data.action_taken || 'No action recorded'}
                    </div>
                </div>

                ${data.witnesses ? `
                    <div class="report-section">
                        <h6 class="text-maroon mb-3"><i class="fas fa-users me-2"></i>Witnesses</h6>
                        <p>${data.witnesses}</p>
                    </div>
                ` : ''}

                ${data.remarks ? `
                    <div class="report-section">
                        <h6 class="text-maroon mb-3"><i class="fas fa-comment me-2"></i>Remarks</h6>
                        <p>${data.remarks}</p>
                    </div>
                ` : ''}

                <!-- Prepared By -->
                <div class="report-section mt-4 pt-3 border-top">
                    <p><strong>Prepared by:</strong> ${data.prepared_by}</p>
                    <p><strong>Date Created:</strong> ${formatDateTime(data.created_at)}</p>
                </div>
            </div>
        `;

        $('#incidentDetailsContent').html(html);
    }

    // ============================================
    // EDIT INCIDENT (Draft only)
    // ============================================
    function editIncident(incidentId) {
        editingIncidentId = incidentId;
        
        $.ajax({
            url: 'ajax/incident_reports/get_incident_details.php',
            method: 'POST',
            data: { incident_id: incidentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    
                    $('#incidentModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Incident Report');
                    $('#studentId').val(data.student_id);
                    $('#incidentType').val(data.incident_type);
                    $('#incidentCategory').val(data.incident_category);
                    $('#incidentDate').val(data.incident_date);
                    $('#incidentTime').val(data.incident_time);
                    $('#incidentLocation').val(data.incident_location);
                    $('#incidentDescription').val(data.description);
                    $('#actionTaken').val(data.action_taken);
                    $('#witnesses').val(data.witnesses);
                    $('#remarks').val(data.remarks);
                    
                    $('#incidentModal').modal('show');
                }
            }
        });
    }

  // ============================================
// PRINT INCIDENT (FULL PAGE)
// ============================================
function printIncident(incidentId) {
    // Open print page in new window
    const printWindow = window.open(
        `ajax/incident_reports/print_incident.php?incident_id=${incidentId}`,
        '_blank',
        'width=900,height=800'
    );
    
    if (!printWindow) {
        Swal.fire({
            icon: 'warning',
            title: 'Popup Blocked',
            text: 'Please allow popups for this site to print incident reports',
            confirmButtonColor: '#800000'
        });
    }
}

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function setCurrentDateTime() {
        const now = new Date();
        const date = now.toISOString().split('T')[0];
        const time = now.toTimeString().slice(0, 5);
        $('#incidentDate').val(date);
        $('#incidentTime').val(time);
    }

 // ============================================
// GET CATEGORY BADGE - FIXED VISIBILITY
// ============================================
function getCategoryBadge(category) {
    const badges = {
        'Critical': '<span class="badge badge-critical" style="background: #dc3545 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Critical</span>',
        'Major': '<span class="badge badge-major" style="background: #ff6b6b !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Major</span>',
        'Moderate': '<span class="badge badge-moderate" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Moderate</span>',
        'Minor': '<span class="badge badge-minor" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Minor</span>'
    };
    return badges[category] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${category}</span>`;
}

 // ============================================
// GET STATUS BADGE - FIXED VISIBILITY
// ============================================
function getStatusBadge(status) {
    const badges = {
        'Draft': '<span class="badge badge-draft" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Draft</span>',
        'Submitted': '<span class="badge badge-submitted" style="background: #17a2b8 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Submitted</span>',
        'Under Review': '<span class="badge badge-under-review" style="background: #ffc107 !important; color: #000000 !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Under Review</span>',
        'Reviewed': '<span class="badge badge-reviewed" style="background: #28a745 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Reviewed</span>',
        'Closed': '<span class="badge badge-closed" style="background: #343a40 !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">Closed</span>'
    };
    return badges[status] || `<span class="badge" style="background: #6c757d !important; color: #ffffff !important; padding: 6px 12px; border-radius: 6px; font-weight: 600;">${status}</span>`;
}

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    function formatTime(timeString) {
        const [hours, minutes] = timeString.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${minutes} ${ampm}`;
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
        $('#incidentsTableContainer').html(html);
    }

});