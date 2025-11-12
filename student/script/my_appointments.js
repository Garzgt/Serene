/**
 * MY APPOINTMENTS - JavaScript (WITHOUT SEARCH)
 * Handles appointment listing, filtering, and actions
 */

$(document).ready(function() {
    
    let appointments = [];
    let filteredAppointments = [];
    
    // Load appointments on page load
    loadAppointments();
    
    // Status filter change
    $('#statusFilter').on('change', function() {
        filterAppointments();
    });
    
    // Refresh button
    $('#refreshBtn').on('click', function() {
        const $btn = $(this);
        const $icon = $btn.find('i');
        
        $icon.addClass('fa-spin');
        
        loadAppointments().then(() => {
            setTimeout(() => {
                $icon.removeClass('fa-spin');
            }, 500);
        });
    });
    
    // View appointment button (delegated event)
    $(document).on('click', '.ma-btn-view', function() {
        const appointmentId = $(this).data('id');
        viewAppointmentDetails(appointmentId);
    });
    
    // Cancel appointment button (delegated event)
    $(document).on('click', '.ma-btn-cancel', function() {
        const appointmentId = $(this).data('id');
        cancelAppointment(appointmentId);
    });
    
    // Close modal
    $('#closeModalBtn, .ma-modal').on('click', function(e) {
        if (e.target === this) {
            $('#viewAppointmentModal').removeClass('show');
        }
    });
    
    // Prevent modal content click from closing modal
    $('.ma-modal-content').on('click', function(e) {
        e.stopPropagation();
    });
    
    /**
     * Load appointments from server
     */
    function loadAppointments() {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: 'ajax/my_appointments/get_appointments.php',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        appointments = response.appointments;
                        filteredAppointments = appointments;
                        renderAppointments();
                        updateRecordCount();
                    } else {
                        showError(response.message || 'Failed to load appointments');
                    }
                    resolve();
                },
                error: function() {
                    showError('Connection error. Please try again.');
                    reject();
                }
            });
        });
    }
    
    /**
     * Filter appointments based on status only
     */
    function filterAppointments() {
        const statusFilter = $('#statusFilter').val().toLowerCase();
        
        if (!statusFilter) {
            filteredAppointments = appointments;
        } else {
            filteredAppointments = appointments.filter(appt => {
                return appt.status.toLowerCase() === statusFilter;
            });
        }
        
        renderAppointments();
        updateRecordCount();
    }
    
    /**
     * Render appointments table
     */
    function renderAppointments() {
        const $tbody = $('#appointmentsTableBody');
        
        if (filteredAppointments.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="6" class="ma-no-data">
                        <i class="fas fa-calendar-times"></i>
                        <p>No appointments found</p>
                    </td>
                </tr>
            `);
            return;
        }
        
        let html = '';
        
        filteredAppointments.forEach(appt => {
            const statusClass = `status-${appt.status.toLowerCase().replace(' ', '-')}`;
            const canCancel = appt.status === 'Pending' || appt.status === 'Approved';
            
            html += `
                <tr>
                    <td>
                        <div class="ma-datetime">
                            <span class="ma-date">${formatDate(appt.appointment_date)}</span>
                            <span class="ma-time"><i class="far fa-clock"></i> ${formatTime(appt.appointment_time)}</span>
                        </div>
                    </td>
                    <td>
                        <span class="ma-type">${escapeHtml(appt.appointment_type)}</span>
                    </td>
                    <td>
                        ${appt.counselor_name ? `
                            <div class="ma-counselor">
                                <span class="ma-counselor-name">${escapeHtml(appt.counselor_name)}</span>
                                ${appt.specialization ? `<span class="ma-counselor-spec">${escapeHtml(appt.specialization)}</span>` : ''}
                            </div>
                        ` : '<span class="text-muted">Not assigned</span>'}
                    </td>
                    <td>
                        <span class="ma-mode">
                            <i class="fas ${getModeIcon(appt.meeting_mode)}"></i>
                            ${escapeHtml(appt.meeting_mode)}
                        </span>
                    </td>
                    <td>
                        <span class="ma-status ${statusClass}">${escapeHtml(appt.status)}</span>
                    </td>
                    <td>
                        <div class="ma-action-buttons">
                            <button class="ma-btn-view" data-id="${appt.appointment_id}">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="ma-btn-cancel" data-id="${appt.appointment_id}" ${!canCancel ? 'disabled' : ''}>
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
        
        $tbody.html(html);
    }
    
    /**
     * Update record count
     */
    function updateRecordCount() {
        const total = appointments.length;
        const showing = filteredAppointments.length;
        
        if (total === showing) {
            $('#recordCount').text(`${total} record${total !== 1 ? 's' : ''}`);
        } else {
            $('#recordCount').text(`Showing ${showing} of ${total} record${total !== 1 ? 's' : ''}`);
        }
    }
    
    /**
     * View appointment details
     */
    function viewAppointmentDetails(appointmentId) {
        $.ajax({
            url: 'ajax/my_appointments/get_appointment_details.php',
            method: 'POST',
            data: { appointment_id: appointmentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    displayAppointmentDetails(response.appointment);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to load appointment details',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to load appointment details',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }
    
    /**
     * Display appointment details in modal
     */
    function displayAppointmentDetails(appt) {
        const statusClass = `status-${appt.status.toLowerCase().replace(' ', '-')}`;
        
        let html = `
            <div class="ma-detail-row">
                <div class="ma-detail-label">Appointment ID</div>
                <div class="ma-detail-value large">#${appt.appointment_id}</div>
            </div>
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Status</div>
                <div class="ma-detail-value">
                    <span class="ma-status ${statusClass}">${escapeHtml(appt.status)}</span>
                </div>
            </div>
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Appointment Type</div>
                <div class="ma-detail-value">${escapeHtml(appt.appointment_type)}</div>
            </div>
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Date & Time</div>
                <div class="ma-detail-value">
                    ${formatDate(appt.appointment_date)} at ${formatTime(appt.appointment_time)}
                </div>
            </div>
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Meeting Mode</div>
                <div class="ma-detail-value">
                    <i class="fas ${getModeIcon(appt.meeting_mode)} me-2"></i>
                    ${escapeHtml(appt.meeting_mode)}
                </div>
            </div>
            
            ${appt.counselor_name ? `
                <div class="ma-detail-row">
                    <div class="ma-detail-label">Assigned Counselor</div>
                    <div class="ma-detail-value">
                        ${escapeHtml(appt.counselor_name)}
                        ${appt.specialization ? `<br><small style="color: #6c757d;">${escapeHtml(appt.specialization)}</small>` : ''}
                    </div>
                </div>
            ` : ''}
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Reason for Appointment</div>
                <div class="ma-detail-value">${escapeHtml(appt.reason)}</div>
            </div>
            
            ${appt.counselor_remarks ? `
                <div class="ma-detail-row">
                    <div class="ma-detail-label">Counselor's Remarks</div>
                    <div class="ma-detail-value">${escapeHtml(appt.counselor_remarks)}</div>
                </div>
            ` : ''}
            
            <div class="ma-detail-row">
                <div class="ma-detail-label">Submitted On</div>
                <div class="ma-detail-value">${formatDateTime(appt.created_at)}</div>
            </div>
        `;
        
        $('#appointmentDetailsContent').html(html);
        $('#viewAppointmentModal').addClass('show');
    }
    
    /**
     * Cancel appointment
     */
    function cancelAppointment(appointmentId) {
        Swal.fire({
            title: 'Cancel Appointment?',
            text: 'Are you sure you want to cancel this appointment? This action cannot be undone.',
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'Reason for cancellation (optional)',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it',
            cancelButtonText: 'No, keep it',
            inputValidator: (value) => {
                return null;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                performCancellation(appointmentId, result.value);
            }
        });
    }
    
    /**
     * Perform appointment cancellation
     */
    function performCancellation(appointmentId, reason) {
        $.ajax({
            url: 'ajax/my_appointments/cancel_appointment.php',
            method: 'POST',
            data: { 
                appointment_id: appointmentId,
                cancellation_reason: reason
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Appointment Cancelled',
                        text: response.message || 'Your appointment has been cancelled successfully.',
                        confirmButtonColor: '#800000'
                    });
                    
                    // Reload appointments
                    loadAppointments();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Cancellation Failed',
                        text: response.message || 'Failed to cancel appointment',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to cancel appointment. Please try again.',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }
    
    /**
     * Show error message
     */
    function showError(message) {
        $('#appointmentsTableBody').html(`
            <tr>
                <td colspan="6" class="ma-no-data">
                    <i class="fas fa-exclamation-triangle text-danger"></i>
                    <p>${escapeHtml(message)}</p>
                </td>
            </tr>
        `);
    }
    
    /**
     * Helper: Format date
     */
    function formatDate(dateStr) {
        const date = new Date(dateStr + 'T00:00:00');
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }
    
    /**
     * Helper: Format time
     */
    function formatTime(timeStr) {
        const [hours, minutes] = timeStr.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${minutes} ${ampm}`;
    }
    
    /**
     * Helper: Format datetime
     */
    function formatDateTime(datetimeStr) {
        const date = new Date(datetimeStr);
        const options = { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('en-US', options);
    }
    
    /**
     * Helper: Get mode icon
     */
    function getModeIcon(mode) {
        const icons = {
            'Face-to-face': 'fa-user',
            'Online': 'fa-video',
            'Phone Call': 'fa-phone'
        };
        return icons[mode] || 'fa-calendar';
    }
    
    /**
     * Helper: Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, m => map[m]);
    }
    
});