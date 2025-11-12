/**
 * BOOK APPOINTMENT - JavaScript
 */

$(document).ready(function() {
    
    // Set minimum date (tomorrow)
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const minDate = tomorrow.toISOString().split('T')[0];
    $('#appointmentDate').attr('min', minDate);
    
    // Set maximum date (3 months from now)
    const maxDate = new Date();
    maxDate.setMonth(maxDate.getMonth() + 3);
    $('#appointmentDate').attr('max', maxDate.toISOString().split('T')[0]);
    
    let isSubmitting = false;

    // Clear Form Button
    $('#clearFormBtn').on('click', function() {
        Swal.fire({
            title: 'Clear Form?',
            text: 'All entered data will be lost.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, clear it',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#bookAppointmentForm')[0].reset();
                Swal.fire({
                    icon: 'success',
                    title: 'Form Cleared',
                    text: 'The form has been reset.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });
    });

    // Real-time character count for reason
    $('#reason').on('input', function() {
        const length = $(this).val().length;
        const minLength = 20;
        const $helpText = $(this).siblings('.ba-form-text');
        
        if (length < minLength) {
            $helpText.text(`Minimum 20 characters (${length}/20)`).css('color', '#dc3545');
        } else {
            $helpText.text(`${length} characters`).css('color', '#6c757d');
        }
    });

    // Date validation
    $('#appointmentDate').on('change', function() {
        const selectedDate = new Date($(this).val());
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        
        if (selectedDate < tomorrow) {
            Swal.fire({
                icon: 'warning',
                title: 'Invalid Date',
                text: 'Please select a date at least 24 hours from now.',
                confirmButtonColor: '#800000'
            });
            $(this).val('');
        }
    });

    // Form submission
    $('#bookAppointmentForm').on('submit', function(e) {
        e.preventDefault();
        
        if (isSubmitting) return;
        
        // Validate reason length
        const reason = $('#reason').val().trim();
        if (reason.length < 20) {
            Swal.fire({
                icon: 'error',
                title: 'Reason Too Short',
                text: 'Please provide at least 20 characters for your reason.',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Validate date
        const appointmentDate = $('#appointmentDate').val();
        if (!appointmentDate) {
            Swal.fire({
                icon: 'error',
                title: 'Date Required',
                text: 'Please select a preferred date.',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Collect form data
        const formData = {
            appointment_type: $('#appointmentType').val(),
            appointment_date: appointmentDate,
            appointment_time: $('#appointmentTime').val(),
            meeting_mode: $('#meetingMode').val(),
            counselor_id: $('#preferredCounselor').val() || null,
            reason: reason
        };
        
        // Show confirmation dialog
        Swal.fire({
            title: 'Confirm Appointment Request?',
            html: `
                <div style="text-align: left;">
                    <p><strong>Type:</strong> ${formData.appointment_type}</p>
                    <p><strong>Date:</strong> ${formatDate(formData.appointment_date)}</p>
                    <p><strong>Time:</strong> ${formatTime(formData.appointment_time)}</p>
                    <p><strong>Mode:</strong> ${formData.meeting_mode}</p>
                </div>
                <p style="margin-top: 15px;">Submit this appointment request?</p>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, submit',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                submitAppointment(formData);
            }
        });
    });
    
    // Submit appointment function
    function submitAppointment(formData) {
        isSubmitting = true;
        
        // Update button state
        const $submitBtn = $('#submitBtn');
        const originalText = $submitBtn.html();
        $submitBtn.html('<span class="ba-spinner"></span>Submitting...').prop('disabled', true);
        
        // AJAX request
        $.ajax({
            url: 'ajax/book_appointment/submit.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Appointment Request Submitted!',
                        html: `
                            <p>${response.message}</p>
                            <p style="margin-top: 10px;">
                                <strong>Reference Number:</strong> 
                                <span style="color: #800000;">#${response.appointment_id}</span>
                            </p>
                            <p style="margin-top: 10px; font-size: 14px; color: #6c757d;">
                                You will receive a notification once a counselor reviews your request.
                            </p>
                        `,
                        confirmButtonColor: '#800000',
                        confirmButtonText: 'View My Appointments'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Navigate to appointments page
                            $('.menu-item[data-page="my-appointments"]').trigger('click');
                        } else {
                            // Reset form
                            $('#bookAppointmentForm')[0].reset();
                            $('#reason').siblings('.ba-form-text').text('Minimum 20 characters').css('color', '#6c757d');
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Submission Failed',
                        text: response.message || 'Failed to submit appointment request. Please try again.',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Submission error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to submit appointment. Please check your connection and try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                isSubmitting = false;
                $submitBtn.html(originalText).prop('disabled', false);
            }
        });
    }
    
    // Format date helper
    function formatDate(dateStr) {
        const date = new Date(dateStr + 'T00:00:00');
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }
    
    // Format time helper
    function formatTime(timeStr) {
        const [hours, minutes] = timeStr.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${minutes} ${ampm}`;
    }
    
});