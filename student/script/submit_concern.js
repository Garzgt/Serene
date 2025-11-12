/**
 * SUBMIT CONCERN - JavaScript
 */

$(document).ready(function() {
    
    // Form validation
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
                $('#submitConcernForm')[0].reset();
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

    // Real-time character count for description
    $('#description').on('input', function() {
        const length = $(this).val().length;
        const minLength = 20;
        const $helpText = $(this).siblings('.sc-form-text');
        
        if (length < minLength) {
            $helpText.text(`Minimum 20 characters (${length}/20)`).css('color', '#dc3545');
        } else {
            $helpText.text(`${length} characters`).css('color', '#6c757d');
        }
    });

    // Form submission
    $('#submitConcernForm').on('submit', function(e) {
        e.preventDefault();
        
        if (isSubmitting) return;
        
        // Validate description length
        const description = $('#description').val();
        if (description.length < 20) {
            Swal.fire({
                icon: 'error',
                title: 'Description Too Short',
                text: 'Please provide at least 20 characters in your description.',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Collect form data
        const formData = {
            concern_type: $('input[name="concern_type"]:checked').val(),
            concern_title: $('#concern_title').val(),
            description: description,
            urgency: $('input[name="urgency"]:checked').val(),
            preferred_response: $('input[name="preferred_response"]:checked').val()
        };
        
        // Validate concern type selection
        if (!formData.concern_type) {
            Swal.fire({
                icon: 'warning',
                title: 'Select Concern Type',
                text: 'Please select a concern type before submitting.',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Show confirmation dialog
        Swal.fire({
            title: 'Submit Concern?',
            html: `
                <div style="text-align: left;">
                    <p><strong>Type:</strong> ${formData.concern_type}</p>
                    <p><strong>Urgency:</strong> ${formData.urgency}</p>
                    <p><strong>Preferred Response:</strong> ${formData.preferred_response}</p>
                </div>
                <p style="margin-top: 15px;">Are you ready to submit this concern?</p>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, submit it',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                submitConcern(formData);
            }
        });
    });
    
    // Submit concern function
    function submitConcern(formData) {
        isSubmitting = true;
        
        // Update button state
        const $submitBtn = $('#submitBtn');
        const originalText = $submitBtn.html();
        $submitBtn.html('<span class="sc-spinner"></span>Submitting...').prop('disabled', true);
        
        // AJAX request
        $.ajax({
            url: 'ajax/submit_concern/submit.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Concern Submitted Successfully!',
                        html: `
                            <p>${response.message}</p>
                            <p style="margin-top: 10px;">
                                <strong>Reference Number:</strong> 
                                <span style="color: #800000;">#${response.concern_id}</span>
                            </p>
                        `,
                        confirmButtonColor: '#800000',
                        confirmButtonText: 'View My Submissions'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Navigate to submissions page
                            $('.menu-item[data-page="my-submissions"]').trigger('click');
                        } else {
                            // Reset form
                            $('#submitConcernForm')[0].reset();
                            $('#description').siblings('.sc-form-text').text('Minimum 20 characters').css('color', '#6c757d');
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Submission Failed',
                        text: response.message || 'Failed to submit concern. Please try again.',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Submission error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to submit concern. Please check your connection and try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                isSubmitting = false;
                $submitBtn.html(originalText).prop('disabled', false);
            }
        });
    }
    
    // Handle critical urgency selection
    $('input[name="urgency"]').on('change', function() {
        if ($(this).val() === 'Critical') {
            Swal.fire({
                icon: 'warning',
                title: 'Critical Urgency Selected',
                html: `
                    <p>You've selected <strong>Critical</strong> urgency level.</p>
                    <p style="margin-top: 10px;">If you are in immediate danger or having thoughts of self-harm, 
                    please contact emergency services or call the crisis hotline immediately.</p>
                    <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                        <strong>Crisis Hotline:</strong> 0917-899-8727<br>
                        <strong>Emergency:</strong> 911
                    </div>
                `,
                confirmButtonColor: '#800000',
                confirmButtonText: 'I Understand'
            });
        }
    });
    
});