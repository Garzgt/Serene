/**
 * SERENE System - Registration Page Scripts
 */

$(document).ready(function() {

    // ===================================
    // EMAIL DOMAIN COMBINATION
    // ===================================
    $('#email_username').on('input', function() {
        const username = $(this).val().trim();
        const fullEmail = username + '@pampangastateu.edu.ph';
        $('#email').val(fullEmail);
    });

    // ===================================
    // PASSWORD TOGGLE
    // ===================================
    $('#togglePassword').on('click', function() {
        togglePasswordVisibility('#password', $(this));
    });

    $('#toggleConfirmPassword').on('click', function() {
        togglePasswordVisibility('#confirm_password', $(this));
    });

    function togglePasswordVisibility(inputId, button) {
        const input = $(inputId);
        const icon = button.find('i');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    }

    // ===================================
    // PASSWORD STRENGTH CHECKER
    // ===================================
    $('#password').on('input', function() {
        const password = $(this).val();
        checkPasswordStrength(password);
        validatePasswordRequirements(password);
    });

    function checkPasswordStrength(password) {
        const strengthBar = $('#strengthBar');
        let strength = 0;

        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        strengthBar.removeClass('strength-weak strength-medium strength-strong');
        
        if (strength <= 2) {
            strengthBar.addClass('strength-weak');
        } else if (strength <= 4) {
            strengthBar.addClass('strength-medium');
        } else {
            strengthBar.addClass('strength-strong');
        }
    }

    function validatePasswordRequirements(password) {
        // Length check
        if (password.length >= 8) {
            $('#req-length').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#req-length').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        // Uppercase check
        if (/[A-Z]/.test(password)) {
            $('#req-uppercase').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#req-uppercase').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        // Lowercase check
        if (/[a-z]/.test(password)) {
            $('#req-lowercase').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#req-lowercase').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        // Number check
        if (/[0-9]/.test(password)) {
            $('#req-number').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#req-number').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }
    }

    // ===================================
    // CONFIRM PASSWORD VALIDATION
    // ===================================
    $('#confirm_password').on('input', function() {
        const password = $('#password').val();
        const confirmPassword = $(this).val();

        if (confirmPassword !== '' && password !== confirmPassword) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // ===================================
    // EMAIL VALIDATION (PamSU DOMAIN)
    // ===================================
    let emailCheckTimeout;
    $('#email_username').on('input', function() {
        clearTimeout(emailCheckTimeout);
        const username = $(this).val().trim();
        
        if (username !== '') {
            // Check if valid username format
            if (!/^[a-zA-Z0-9._-]+$/.test(username)) {
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Username can only contain letters, numbers, dots, dashes, and underscores');
                return;
            } else {
                $(this).removeClass('is-invalid');
            }
            
            // Check if email exists
            emailCheckTimeout = setTimeout(function() {
                checkEmailAvailability(username + '@pampangastateu.edu.ph');
            }, 500);
        }
    });

    function checkEmailAvailability(email) {
        $.ajax({
            url: '../../ajax/check_email.php',
            type: 'POST',
            data: { email: email },
            dataType: 'json',
            success: function(response) {
                if (response.exists) {
                    $('#email_username').addClass('is-invalid');
                    $('#email_username').siblings('.invalid-feedback').text('This PamSU email is already registered');
                } else {
                    $('#email_username').removeClass('is-invalid');
                }
            }
        });
    }

    // ===================================
    // STUDENT NUMBER VALIDATION
    // ===================================
    let studentNumberCheckTimeout;
    $('#student_number').on('input', function() {
        clearTimeout(studentNumberCheckTimeout);
        const studentNumber = $(this).val().trim();
        
        if (studentNumber !== '') {
            studentNumberCheckTimeout = setTimeout(function() {
                checkStudentNumberAvailability(studentNumber);
            }, 500);
        }
    });

    function checkStudentNumberAvailability(studentNumber) {
        $.ajax({
            url: '../../ajax/check_student_number.php',
            type: 'POST',
            data: { student_number: studentNumber },
            dataType: 'json',
            success: function(response) {
                if (response.exists) {
                    $('#student_number').addClass('is-invalid');
                    $('#student_number').siblings('.invalid-feedback').text('This student number is already registered');
                } else {
                    $('#student_number').removeClass('is-invalid');
                }
            }
        });
    }

    // ===================================
    // CONTACT NUMBER FORMATTING
    // ===================================
    $('#contact_number, #emergency_contact_number').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        
        if (value.length > 11) {
            value = value.substring(0, 11);
        }
        
        $(this).val(value);
        
        // Validate Philippine mobile number
        if (value.length === 11 && !value.startsWith('09')) {
            $(this).addClass('is-invalid');
            $(this).siblings('.invalid-feedback').text('Philippine mobile numbers start with 09');
        } else if (value.length > 0 && value.length < 11) {
            $(this).addClass('is-invalid');
            $(this).siblings('.invalid-feedback').text('Mobile number must be 11 digits');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // ===================================
    // ZIP CODE VALIDATION
    // ===================================
    $('#zip_code').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        $(this).val(value);
    });

    // ===================================
    // NAME FIELDS - LETTERS ONLY
    // ===================================
    $('#first_name, #last_name, #middle_name').on('input', function() {
        let value = $(this).val();
        // Allow only letters, spaces, hyphens, and apostrophes
        value = value.replace(/[^a-zA-Z\s'-]/g, '');
        $(this).val(value);
    });

    // ===================================
    // FORM SUBMISSION
    // ===================================
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();
        
        // Clear previous errors
        $('.form-control').removeClass('is-invalid');
        hideAlert();
        
        // Validate form
        if (!validateForm()) {
            return false;
        }
        
        // Submit form
        submitRegistrationForm();
    });

    function validateForm() {
        let isValid = true;

        // Student Number
        const studentNumber = $('#student_number').val().trim();
        if (studentNumber === '') {
            showFieldError('#student_number', 'Student number is required');
            isValid = false;
        }

        // Email Username
        const emailUsername = $('#email_username').val().trim();
        if (emailUsername === '') {
            showFieldError('#email_username', 'PamSU email username is required');
            isValid = false;
        } else if (!/^[a-zA-Z0-9._-]+$/.test(emailUsername)) {
            showFieldError('#email_username', 'Invalid email format');
            isValid = false;
        }

        // First Name
        const firstName = $('#first_name').val().trim();
        if (firstName === '') {
            showFieldError('#first_name', 'First name is required');
            isValid = false;
        }

        // Last Name
        const lastName = $('#last_name').val().trim();
        if (lastName === '') {
            showFieldError('#last_name', 'Last name is required');
            isValid = false;
        }

        // Contact Number
        const contactNumber = $('#contact_number').val().trim();
        if (contactNumber === '') {
            showFieldError('#contact_number', 'Contact number is required');
            isValid = false;
        } else if (contactNumber.length !== 11 || !contactNumber.startsWith('09')) {
            showFieldError('#contact_number', 'Please enter a valid Philippine mobile number (09XXXXXXXXX)');
            isValid = false;
        }

        // Course
        const course = $('#course').val();
        if (course === '') {
            showFieldError('#course', 'Please select your course');
            isValid = false;
        }

        // Year Level
        const yearLevel = $('#year_level').val();
        if (yearLevel === '') {
            showFieldError('#year_level', 'Please select your year level');
            isValid = false;
        }

        // Section
        const section = $('#section').val().trim();
        if (section === '') {
            showFieldError('#section', 'Section is required');
            isValid = false;
        }

        // Password
        const password = $('#password').val();
        if (password === '') {
            showFieldError('#password', 'Password is required');
            isValid = false;
        } else if (password.length < 8) {
            showFieldError('#password', 'Password must be at least 8 characters');
            isValid = false;
        } else if (!/[A-Z]/.test(password)) {
            showFieldError('#password', 'Password must contain at least one uppercase letter');
            isValid = false;
        } else if (!/[a-z]/.test(password)) {
            showFieldError('#password', 'Password must contain at least one lowercase letter');
            isValid = false;
        } else if (!/[0-9]/.test(password)) {
            showFieldError('#password', 'Password must contain at least one number');
            isValid = false;
        }

        // Confirm Password
        const confirmPassword = $('#confirm_password').val();
        if (confirmPassword === '') {
            showFieldError('#confirm_password', 'Please confirm your password');
            isValid = false;
        } else if (password !== confirmPassword) {
            showFieldError('#confirm_password', 'Passwords do not match');
            isValid = false;
        }

        // Terms checkbox
        if (!$('#terms').is(':checked')) {
            $('#termsError').show();
            showAlert('warning', 'You must agree to the terms and conditions');
            isValid = false;
        }

        if (!isValid) {
            showAlert('danger', 'Please correct the errors in the form');
            // Scroll to first error
            $('html, body').animate({
                scrollTop: $('.is-invalid').first().offset().top - 100
            }, 500);
        }

        return isValid;
    }

    // ===================================
    // EMAIL VERIFICATION SYSTEM
    // ===================================
    let verificationTimer;
    let timeLeft = 600; // 10 minutes in seconds

    function submitRegistrationForm() {
        const form = $('#registerForm');
        const submitBtn = $('#registerBtn');
        const btnText = submitBtn.find('.btn-text');
        const btnLoader = submitBtn.find('.btn-loader');
        
        // Show loading state
        submitBtn.prop('disabled', true);
        btnText.hide();
        btnLoader.show();
        
        // Get form data
        const formData = form.serialize();
        
        // Send verification email
        $.ajax({
            url: '../send_verification.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Show verification modal
                    $('#emailDisplay').text(response.email);
                    $('#verificationModal').modal('show');
                    startTimer();
                    
                    // Focus on first input
                    $('.verification-input').first().focus();
                    
                } else {
                    showAlert('danger', response.message);
                }
                resetSubmitButton();
            },
            error: function(xhr, status, error) {
                console.error('Email error:', error);
                showAlert('danger', 'Failed to send verification email. Please try again.');
                resetSubmitButton();
            }
        });
    }

    function resetSubmitButton() {
        const submitBtn = $('#registerBtn');
        const btnText = submitBtn.find('.btn-text');
        const btnLoader = submitBtn.find('.btn-loader');
        
        submitBtn.prop('disabled', false);
        btnText.show();
        btnLoader.hide();
    }

    // ===================================
    // HELPER FUNCTIONS
    // ===================================
    function showFieldError(fieldId, message) {
        const field = $(fieldId);
        field.addClass('is-invalid');
        field.siblings('.invalid-feedback').text(message);
    }

    function showAlert(type, message) {
        const alertContainer = $('#alertMessage');
        const alertDiv = alertContainer.find('.alert');
        const alertText = $('#alertText');
        
        alertDiv.removeClass('alert-danger alert-success alert-warning alert-info');
        alertDiv.addClass('alert-' + type);
        
        let icon = 'fas fa-exclamation-circle';
        if (type === 'success') icon = 'fas fa-check-circle';
        if (type === 'warning') icon = 'fas fa-exclamation-triangle';
        
        alertDiv.find('i').attr('class', icon + ' me-2');
        alertText.text(message);
        
        alertContainer.slideDown(300);
        
        if (type !== 'success') {
            setTimeout(hideAlert, 8000);
        }
    }

    function hideAlert() {
        $('#alertMessage').slideUp(300);
    }

    // ===================================
    // VERIFICATION INPUT HANDLING
    // ===================================
    
    // Verification input handling
    $(document).on('input', '.verification-input', function() {
        const $this = $(this);
        const value = $this.val();
        
        // Remove non-numeric
        if (!/^[0-9]$/.test(value)) {
            $this.val('');
            return;
        }
        
        // Auto-focus next input
        if (value.length === 1) {
            const $next = $this.next('.verification-input');
            if ($next.length) {
                $next.focus();
            }
        }
    });

    // Handle backspace and Enter key
    $(document).on('keydown', '.verification-input', function(e) {
        const $this = $(this);
        
        if (e.key === 'Backspace' && $this.val() === '') {
            const $prev = $this.prev('.verification-input');
            if ($prev.length) {
                $prev.focus();
            }
        }
        
        // Submit on Enter key
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#verifyBtn').click();
        }
    });

    // Handle paste
    $(document).on('paste', '.verification-input:first', function(e) {
        e.preventDefault();
        const pastedData = e.originalEvent.clipboardData.getData('text');
        const digits = pastedData.replace(/\D/g, '').slice(0, 6);
        
        $('.verification-input').each(function(index) {
            if (digits[index]) {
                $(this).val(digits[index]);
            }
        });
        
        // Focus last filled or first empty
        $('.verification-input').each(function() {
            if ($(this).val() === '') {
                $(this).focus();
                return false;
            }
        });
    });

    // Verify button click
    $('#verifyBtn').on('click', function() {
        const $btn = $(this);
        
        // Prevent multiple clicks
        if ($btn.prop('disabled')) {
            return;
        }
        
        const code = $('.verification-input').map(function() {
            return $(this).val();
        }).get().join('');
        
        if (code.length !== 6) {
            showVerificationError('Please enter all 6 digits');
            $('.verification-input').addClass('error');
            setTimeout(() => $('.verification-input').removeClass('error'), 500);
            return;
        }
        
        // Hide error
        $('#verificationError').hide();
        
        // Show loading and disable button
        $btn.find('.verify-text').hide();
        $btn.find('.verify-loader').show();
        $btn.prop('disabled', true);
        
        // Verify code
        $.ajax({
            url: '../verify_code.php',
            type: 'POST',
            data: { code: code },
            dataType: 'json',
            success: function(response) {
                console.log('Verification response:', response); // Debug log
                
                if (response.success) {
                    // Success!
                    clearInterval(verificationTimer);
                    
                    // Show success message
                    showVerificationError(response.message || 'Registration successful!', 'success');
                    
                    // Disable all inputs
                    $('.verification-input').prop('disabled', true);
                    $('#cancelVerification').prop('disabled', true);
                    
                    // Redirect immediately
                    setTimeout(function() {
                        window.location.href = response.redirect || '../../index.php';
                    }, 1500);
                    
                } else {
                    // Error - re-enable button
                    showVerificationError(response.message || 'Verification failed');
                    $('.verification-input').val('').first().focus();
                    
                    $btn.find('.verify-text').show();
                    $btn.find('.verify-loader').hide();
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error details:');
                console.error('Status:', status);
                console.error('Error:', error);
                console.error('Response:', xhr.responseText);
                
                // Try to parse response
                try {
                    const response = JSON.parse(xhr.responseText);
                    console.log('Parsed error response:', response);
                    
                    if (response.success) {
                        // Actually successful but caught as error
                        clearInterval(verificationTimer);
                        showVerificationError(response.message || 'Registration successful!', 'success');
                        
                        $('.verification-input').prop('disabled', true);
                        $('#cancelVerification').prop('disabled', true);
                        
                        setTimeout(function() {
                            window.location.href = response.redirect || '../../index.php';
                        }, 1500);
                        return;
                    }
                    
                    showVerificationError(response.message || 'Verification failed. Please try again.');
                } catch(e) {
                    showVerificationError('Verification failed. Please try again.');
                }
                
                $btn.find('.verify-text').show();
                $btn.find('.verify-loader').hide();
                $btn.prop('disabled', false);
            }
        });
    });

    // Resend code
    $('#resendCode').on('click', function() {
        const $btn = $(this);
        $btn.prop('disabled', true);
        
        // Get form data
        const formData = $('#registerForm').serialize();
        
        $.ajax({
            url: '../send_verification.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showVerificationError('New code sent to your email!', 'success');
                    timeLeft = 600; // Reset timer
                    startTimer();
                    $('.verification-input').val('').first().focus();
                } else {
                    showVerificationError('Failed to resend code. Please try again.');
                }
            }
        });
    });

    // Cancel verification
    $('#cancelVerification').on('click', function() {
        if (confirm('Are you sure you want to cancel? You will need to start registration again.')) {
            clearInterval(verificationTimer);
            $('#verificationModal').modal('hide');
            resetSubmitButton();
        }
    });

    // Timer function
    function startTimer() {
        clearInterval(verificationTimer);
        timeLeft = 600; // Reset to 10 minutes
        $('#resendCode').prop('disabled', true);
        
        verificationTimer = setInterval(function() {
            timeLeft--;
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            $('#timer').text(`${minutes}:${seconds.toString().padStart(2, '0')}`);
            
            // Enable resend after 1 minute
            if (timeLeft === 540) {
                $('#resendCode').prop('disabled', false);
            }
            
            if (timeLeft <= 0) {
                clearInterval(verificationTimer);
                $('#timer').text('0:00');
                showVerificationError('Code has expired. Please request a new one.');
                $('#resendCode').prop('disabled', false);
            }
        }, 1000);
    }

    function showVerificationError(message, type = 'danger') {
        const $error = $('#verificationError');
        $error.removeClass('alert-danger alert-success').addClass('alert-' + type);
        $('#verificationErrorText').text(message);
        $error.show();
    }

});