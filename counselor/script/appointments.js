/**
 * SERENE Counselor - Appointments Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    // Load appointments on page load
    loadAppointments();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadAppointments();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterDate, #filterType, #filterStatus, #filterMode').on('change', function() {
        loadAppointments();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadAppointments();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // Tab change
    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        loadAppointments();
    });

    // View appointment details
    $(document).on('click', '.btn-view-appointment', function() {
        const appointmentId = $(this).data('id');
        viewAppointmentDetails(appointmentId);
    });

    // Approve appointment
    $(document).on('click', '.btn-approve-appointment', function() {
        const appointmentId = $(this).data('id');
        updateAppointmentStatus(appointmentId, 'Approved', 'approve');
    });

    // Reject appointment
    $(document).on('click', '.btn-reject-appointment', function() {
        const appointmentId = $(this).data('id');
        updateAppointmentStatus(appointmentId, 'Rejected', 'reject');
    });

    // Complete appointment
    $(document).on('click', '.btn-complete-appointment', function() {
        const appointmentId = $(this).data('id');
        updateAppointmentStatus(appointmentId, 'Completed', 'complete');
    });

    // ============================================
    // LOAD APPOINTMENTS FUNCTION
    // ============================================
    function loadAppointments() {
        const filters = {
            search: $('#searchInput').val().trim(),
            date_range: $('#filterDate').val(),
            type: $('#filterType').val(),
            status: $('#filterStatus').val(),
            mode: $('#filterMode').val()
        };

        $.ajax({
            url: 'ajax/appointments/get_appointments.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    updateStatistics(response.stats);
                    updateTabCounts(response.counts);
                    renderPendingTable(response.pending);
                    renderUpcomingTable(response.upcoming);
                    renderAllTable(response.all);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load appointments');
            }
        });
    }

    // ============================================
    // UPDATE STATISTICS
    // ============================================
    function updateStatistics(stats) {
        $('#statTotal').text(stats.total || 0);
        $('#statToday').text(stats.today || 0);
        $('#statPending').text(stats.pending || 0);
        $('#statApproved').text(stats.approved || 0);
        $('#statCompleted').text(stats.completed || 0);
    }

    // ============================================
    // UPDATE TAB COUNTS
    // ============================================
    function updateTabCounts(counts) {
        $('#pendingCount').text(counts.pending || 0);
        $('#upcomingCount').text(counts.upcoming || 0);
    }

    // ============================================
    // RENDER PENDING TABLE
    // ============================================
    function renderPendingTable(data) {
        if (data.length === 0) {
            $('#pendingTableContainer').html(getEmptyState('No pending appointment requests'));
            return;
        }

        let html = `
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            
            html += `
                <tr>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-app">${initials}</div>
                            <div class="student-details-app">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="datetime-display">
                            <span class="date">${formatDate(item.appointment_date)}</span>
                            <span class="time">${formatTime(item.appointment_time)}</span>
                        </div>
                    </td>
                    <td>${item.appointment_type}</td>
                    <td><small>${item.meeting_mode}</small></td>
                    <td>${truncateText(item.reason, 30)}</td>
                    <td><span class="badge badge-pending">Pending</span></td>
                    <td>
                        <button class="btn btn-action btn-approve btn-approve-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn btn-action btn-reject btn-reject-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-times"></i>
                        </button>
                        <button class="btn btn-action btn-view btn-view-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        $('#pendingTableContainer').html(html);
    }

    // ============================================
    // RENDER UPCOMING TABLE
    // ============================================
    function renderUpcomingTable(data) {
        if (data.length === 0) {
            $('#upcomingTableContainer').html(getEmptyState('No upcoming appointments'));
            return;
        }

        let html = `
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            
            html += `
                <tr>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-app">${initials}</div>
                            <div class="student-details-app">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="datetime-display">
                            <span class="date">${formatDate(item.appointment_date)}</span>
                            <span class="time">${formatTime(item.appointment_time)}</span>
                        </div>
                    </td>
                    <td>${item.appointment_type}</td>
                    <td><small>${item.meeting_mode}</small></td>
                    <td>${truncateText(item.reason, 30)}</td>
                    <td><span class="badge badge-approved">Approved</span></td>
                    <td>
                        <button class="btn btn-action btn-complete btn-complete-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-check-circle"></i>
                        </button>
                        <button class="btn btn-action btn-view btn-view-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        $('#upcomingTableContainer').html(html);
    }

    // ============================================
    // RENDER ALL TABLE
    // ============================================
    function renderAllTable(data) {
        if (data.length === 0) {
            $('#allTableContainer').html(getEmptyState('No appointments found'));
            return;
        }

        let html = `
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const statusBadge = getStatusBadge(item.status);
            
            html += `
                <tr>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-app">${initials}</div>
                            <div class="student-details-app">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="datetime-display">
                            <span class="date">${formatDate(item.appointment_date)}</span>
                            <span class="time">${formatTime(item.appointment_time)}</span>
                        </div>
                    </td>
                    <td>${item.appointment_type}</td>
                    <td><small>${item.meeting_mode}</small></td>
                    <td>${statusBadge}</td>
                    <td>
                        <button class="btn btn-action btn-view btn-view-appointment" data-id="${item.appointment_id}">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        $('#allTableContainer').html(html);
    }

    // ============================================
    // VIEW APPOINTMENT DETAILS
    // ============================================
    function viewAppointmentDetails(appointmentId) {
        $('#viewAppointmentModal').modal('show');
        $('#appointmentDetailsContent').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-maroon" role="status"></div>
                <p class="text-muted mt-2">Loading details...</p>
            </div>
        `);

        $.ajax({
            url: 'ajax/appointments/get_appointment_details.php',
            method: 'POST',
            data: { appointment_id: appointmentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderAppointmentDetails(response.data);
                } else {
                    $('#appointmentDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#appointmentDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Failed to load appointment details
                    </div>
                `);
            }
        });
    }

  // ============================================
// RENDER APPOINTMENT DETAILS - FIXED VISIBILITY
// ============================================
function renderAppointmentDetails(data) {
    const statusBadge = getStatusBadge(data.status);

    let html = `
        <div class="appointment-details-container">
            <!-- Student Information -->
            <div class="appointment-detail-section">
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
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Course:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.course} ${data.year_level}-${data.section}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Contact:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.contact_number || 'N/A'}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Appointment Information -->
            <div class="appointment-detail-section">
                <h6 style="color: #800000 !important;"><i class="fas fa-calendar-check me-2"></i>Appointment Details</h6>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Date:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${formatDate(data.appointment_date)}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Time:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${formatTime(data.appointment_time)}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Type:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.appointment_type}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Mode:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${data.meeting_mode}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Status:</strong>
                            <span>${statusBadge}</span>
                        </div>
                        <div class="detail-row">
                            <strong style="color: #2c3e50 !important;">Created:</strong>
                            <span style="color: #000000 !important; font-weight: 500;">${formatDateTime(data.created_at)}</span>
                        </div>
                    </div>
                </div>

                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                    <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Reason for Appointment:</strong>
                    <div style="
                        color: #000000 !important; 
                        background-color: #ffffff !important;
                        padding: 12px; 
                        border-radius: 6px;
                        border: 1px solid #dee2e6;
                        line-height: 1.7;
                        font-size: 14px;
                        font-weight: 400;
                        min-height: 60px;
                        white-space: pre-wrap;
                        word-wrap: break-word;
                    ">${data.reason}</div>
                </div>
            </div>

            ${data.meeting_link ? `
                <!-- Meeting Link -->
                <div class="appointment-detail-section">
                    <h6 style="color: #800000 !important;"><i class="fas fa-link me-2"></i>Meeting Link</h6>
                    <div style="background: #e7f4ff; padding: 15px; border-radius: 8px; border: 1px solid #17a2b8;">
                        <a href="${data.meeting_link}" target="_blank" style="color: #0c5460 !important; font-weight: 500; word-break: break-all;">
                            <i class="fas fa-external-link-alt me-1"></i>${data.meeting_link}
                        </a>
                    </div>
                </div>
            ` : ''}

            ${data.counselor_remarks ? `
                <!-- Counselor Remarks -->
                <div class="appointment-detail-section">
                    <h6 style="color: #800000 !important;"><i class="fas fa-sticky-note me-2"></i>Counselor Remarks</h6>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                        <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Remarks:</strong>
                        <div style="
                            color: #000000 !important; 
                            background-color: #fff9e6 !important;
                            padding: 12px; 
                            border-radius: 6px;
                            border: 1px solid #ffc107;
                            line-height: 1.7;
                            font-size: 14px;
                            font-weight: 400;
                            min-height: 60px;
                            white-space: pre-wrap;
                            word-wrap: break-word;
                        ">${data.counselor_remarks}</div>
                    </div>
                </div>
            ` : ''}

            ${data.session_notes ? `
                <!-- Session Notes -->
                <div class="appointment-detail-section">
                    <h6 style="color: #800000 !important;"><i class="fas fa-notes-medical me-2"></i>Session Notes</h6>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px solid #dee2e6;">
                        <strong style="color: #2c3e50 !important; display: block; margin-bottom: 10px; font-size: 14px;">Notes:</strong>
                        <div style="
                            color: #000000 !important; 
                            background-color: #e8f5e9 !important;
                            padding: 12px; 
                            border-radius: 6px;
                            border: 1px solid #28a745;
                            line-height: 1.7;
                            font-size: 14px;
                            font-weight: 400;
                            min-height: 60px;
                            white-space: pre-wrap;
                            word-wrap: break-word;
                        ">${data.session_notes}</div>
                    </div>
                </div>
            ` : ''}

            ${data.status === 'Pending' ? `
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-success flex-fill" onclick="updateAppointmentFromModal(${data.appointment_id}, 'Approved')">
                        <i class="fas fa-check me-1"></i>Approve Appointment
                    </button>
                    <button class="btn btn-danger flex-fill" onclick="updateAppointmentFromModal(${data.appointment_id}, 'Rejected')">
                        <i class="fas fa-times me-1"></i>Reject Appointment
                    </button>
                </div>
            ` : ''}

            ${data.status === 'Approved' ? `
                <button class="btn btn-info w-100 mt-4" onclick="updateAppointmentFromModal(${data.appointment_id}, 'Completed')">
                    <i class="fas fa-check-circle me-1"></i>Mark as Completed
                </button>
            ` : ''}
        </div>
    `;

    $('#appointmentDetailsContent').html(html);
}

    // ============================================
    // UPDATE APPOINTMENT STATUS
    // ============================================
    function updateAppointmentStatus(appointmentId, status, action) {
        Swal.fire({
            title: `${action.charAt(0).toUpperCase() + action.slice(1)} Appointment?`,
            text: `Are you sure you want to ${action} this appointment?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            confirmButtonText: `Yes, ${action} it!`,
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/appointments/update_appointment_status.php',
                    method: 'POST',
                    data: {
                        appointment_id: appointmentId,
                        status: status
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: `Appointment ${status.toLowerCase()} successfully`,
                                confirmButtonColor: '#800000'
                            });
                            loadAppointments();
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
                            text: 'Failed to update appointment',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    }

    window.updateAppointmentFromModal = function(appointmentId, status) {
        $('#viewAppointmentModal').modal('hide');
        updateAppointmentStatus(appointmentId, status, status.toLowerCase());
    };

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getStatusBadge(status) {
        const badges = {
            'Pending': '<span class="badge badge-pending">Pending</span>',
            'Approved': '<span class="badge badge-approved">Approved</span>',
            'Rejected': '<span class="badge badge-rejected">Rejected</span>',
            'Completed': '<span class="badge badge-completed">Completed</span>',
            'Cancelled': '<span class="badge badge-cancelled">Cancelled</span>',
            'No Show': '<span class="badge badge-no-show">No Show</span>'
        };
        return badges[status] || status;
    }

    function getEmptyState(message) {
        return `
            <div class="empty-state-app">
                <i class="fas fa-calendar-times"></i>
                <h5>${message}</h5>
                <p>No appointments match your current filters.</p>
            </div>
        `;
    }

    function truncateText(text, maxLength) {
        if (text.length > maxLength) {
            return text.substring(0, maxLength) + '...';
        }
        return text;
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' };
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
        $('#pendingTableContainer, #upcomingTableContainer, #allTableContainer').html(html);
    }

});