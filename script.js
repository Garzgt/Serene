/**
 * SERENE SYSTEM - LANDING PAGE SCRIPTS
 * PamSU - Sto. Tomas Campus
 */

// Wait for DOM to be ready
$(document).ready(function() {
    
    // ===================================
    // PASSWORD TOGGLE
    // ===================================
    $('#togglePassword').on('click', function() {
        const passwordInput = $('#password');
        const icon = $(this).find('i');
        
        if (passwordInput.attr('type') === 'password') {
            passwordInput.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            passwordInput.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ===================================
    // FORM VALIDATION
    // ===================================
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        // Clear previous validation
        $('.form-control').removeClass('is-invalid');
        hideAlert();
        
        // Get form values
        const email = $('#email').val().trim();
        const password = $('#password').val();
        
        let isValid = true;
        
        // Email validation
        if (email === '') {
            showFieldError('#email', 'Email is required');
            isValid = false;
        } else if (!isValidEmail(email)) {
            showFieldError('#email', 'Please enter a valid email address');
            isValid = false;
        }
        
        // Password validation
        if (password === '') {
            showFieldError('#password', 'Password is required');
            isValid = false;
        } else if (password.length < 6) {
            showFieldError('#password', 'Password must be at least 6 characters');
            isValid = false;
        }
        
        // If validation passes, submit form
        if (isValid) {
            submitLoginForm();
        }
    });

    // ===================================
    // REAL-TIME VALIDATION
    // ===================================
    $('#email').on('blur', function() {
        const email = $(this).val().trim();
        
        if (email !== '' && !isValidEmail(email)) {
            showFieldError('#email', 'Please enter a valid email address');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    $('#password').on('input', function() {
        $(this).removeClass('is-invalid');
    });

    // ===================================
    // FORM SUBMISSION
    // ===================================
    function submitLoginForm() {
        const form = $('#loginForm');
        const submitBtn = $('#loginBtn');
        const btnText = submitBtn.find('.btn-text');
        const btnLoader = submitBtn.find('.btn-loader');
        
        // Show loading state
        submitBtn.prop('disabled', true);
        btnText.hide();
        btnLoader.show();
        
        // Get form data
const formData = {
    email: $('#email').val().trim(),
    password: $('#password').val(),
    remember: $('#rememberMe').is(':checked') ? 'true' : 'false'
};
        
        // AJAX request
        $.ajax({
            url: 'auth/authenticate.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Success - redirect based on role
                    showAlert('success', response.message || 'Login successful! Redirecting...');
                    
                    setTimeout(function() {
                        window.location.href = response.redirect;
                    }, 1000);
                    
                } else {
                    // Error from server
                    showAlert('danger', response.message || 'Invalid email or password');
                    resetSubmitButton();
                }
            },
            error: function(xhr, status, error) {
                // Network or server error
                console.error('Login error:', error);
                showAlert('danger', 'An error occurred. Please try again later.');
                resetSubmitButton();
            }
        });
    }

    // Reset submit button to normal state
    function resetSubmitButton() {
        const submitBtn = $('#loginBtn');
        const btnText = submitBtn.find('.btn-text');
        const btnLoader = submitBtn.find('.btn-loader');
        
        submitBtn.prop('disabled', false);
        btnText.show();
        btnLoader.hide();
    }

    // ===================================
    // VALIDATION HELPERS
    // ===================================
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showFieldError(fieldId, message) {
        const field = $(fieldId);
        field.addClass('is-invalid');
        field.siblings('.invalid-feedback').text(message);
    }

    // ===================================
    // ALERT FUNCTIONS
    // ===================================
    function showAlert(type, message) {
        const alertContainer = $('#alertMessage');
        const alertDiv = alertContainer.find('.alert');
        const alertText = $('#alertText');
        
        // Set alert type
        alertDiv.removeClass('alert-danger alert-success alert-warning alert-info');
        alertDiv.addClass('alert-' + type);
        
        // Set icon based on type
        let icon = 'fas fa-exclamation-circle';
        if (type === 'success') icon = 'fas fa-check-circle';
        if (type === 'warning') icon = 'fas fa-exclamation-triangle';
        if (type === 'info') icon = 'fas fa-info-circle';
        
        alertDiv.find('i').attr('class', icon + ' me-2');
        
        // Set message
        alertText.text(message);
        
        // Show alert with animation
        alertContainer.slideDown(300);
        
        // Auto-hide after 5 seconds (except for success messages)
        if (type !== 'success') {
            setTimeout(function() {
                hideAlert();
            }, 5000);
        }
    }

    function hideAlert() {
        $('#alertMessage').slideUp(300);
    }

    // ===================================
    // KEYBOARD SHORTCUTS
    // ===================================
    $(document).on('keydown', function(e) {
        // Enter key in email field - focus password
        if (e.key === 'Enter' && $('#email').is(':focus')) {
            e.preventDefault();
            $('#password').focus();
        }
    });

    // ===================================
    // AUTO-FOCUS ON PAGE LOAD
    // ===================================
    $('#email').focus();

    // ===================================
    // PREVENT MULTIPLE FORM SUBMISSIONS
    // ===================================
    let isSubmitting = false;
    
    $('#loginForm').on('submit', function() {
        if (isSubmitting) {
            return false;
        }
        isSubmitting = true;
        
        // Reset after 3 seconds
        setTimeout(function() {
            isSubmitting = false;
        }, 3000);
    });

    // ===================================
    // CHECK FOR URL PARAMETERS (errors/messages)
    // ===================================
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.has('error')) {
        const errorMsg = urlParams.get('error');
        if (errorMsg === 'invalid') {
            showAlert('danger', 'Invalid email or password');
        } else if (errorMsg === 'inactive') {
            showAlert('warning', 'Your account has been deactivated. Contact admin.');
        } else if (errorMsg === 'logout') {
            showAlert('info', 'You have been logged out successfully');
        }
    }
    
    if (urlParams.has('success')) {
        const successMsg = urlParams.get('success');
        if (successMsg === 'registered') {
            showAlert('success', 'Registration successful! Please login.');
        } else if (successMsg === 'password_reset') {
            showAlert('success', 'Password reset successful! Please login.');
        }
    }

    // ===================================
    // SMOOTH SCROLL FOR MODALS
    // ===================================
    $('.modal').on('show.bs.modal', function() {
        $('body').addClass('modal-open');
    });

    $('.modal').on('hidden.bs.modal', function() {
        $('body').removeClass('modal-open');
    });




 // ===================================
    // FORGOT PASSWORD SYSTEM
    // ===================================

    let resetTimer;
    let resetTimeLeft = 600; // 10 minutes
    let resetEmail = '';

    // Open forgot password modal
    $('#forgotPasswordLink').on('click', function(e) {
        e.preventDefault();
        $('#forgotPasswordModal').modal('show');
        $('#forgot_email').val('').focus();
        $('#forgotEmailError').hide();
    });

    // Send Reset Code
$('#sendResetCodeBtn').on('click', function() {
    const email = $('#forgot_email').val().trim();
    const $btn = $(this);
    
    // Validate email
    if (!email) {
        showForgotError('Please enter your email address');
        $('#forgot_email').addClass('is-invalid');
        return;
    }
    
    if (!email.endsWith('@pampangastateu.edu.ph')) {
        showForgotError('Please use your PamSU email (@pampangastateu.edu.ph)');
        $('#forgot_email').addClass('is-invalid');
        return;
    }
    
    // Show loading
    $btn.find('.btn-text').hide();
    $btn.find('.btn-loader').show();
    $btn.prop('disabled', true);
    
    // Send request
    $.ajax({
        url: 'auth/forgot_password/send_reset_code.php',
        type: 'POST',
        data: { email: email },
        dataType: 'json',
        success: function(response) {
            console.log('Success response:', response); // DEBUG
            if (response.success) {
                resetEmail = email;
                $('#forgotPasswordModal').modal('hide');
                $('#resetEmailDisplay').text(email);
                $('#verifyResetCodeModal').modal('show');
                startResetTimer();
                $('.reset-code-input').first().focus();
                $('#forgotEmailError').hide();
            } else {
                showForgotError(response.message);
            }
            resetModalButton($btn);
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error Details:'); // DEBUG
            console.error('Status:', status);
            console.error('Error:', error);
            console.error('Response Text:', xhr.responseText);
            console.error('Status Code:', xhr.status);
            
            // Try to parse error response
            try {
                const errorResponse = JSON.parse(xhr.responseText);
                showForgotError(errorResponse.message || 'Failed to send code');
            } catch(e) {
                showForgotError('Server error: ' + xhr.responseText.substring(0, 100));
            }
            
            resetModalButton($btn);
        }
    });
});

    // Reset Code Input Handling
    $(document).on('input', '.reset-code-input', function() {
        const $this = $(this);
        const value = $this.val();
        
        if (!/^[0-9]$/.test(value)) {
            $this.val('');
            return;
        }
        
        if (value.length === 1) {
            const $next = $this.next('.reset-code-input');
            if ($next.length) {
                $next.focus();
            }
        }
    });

    $(document).on('keydown', '.reset-code-input', function(e) {
        const $this = $(this);
        
        if (e.key === 'Backspace' && $this.val() === '') {
            const $prev = $this.prev('.reset-code-input');
            if ($prev.length) {
                $prev.focus();
            }
        }
        
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#verifyResetCodeBtn').click();
        }
    });

    $(document).on('paste', '.reset-code-input:first', function(e) {
        e.preventDefault();
        const pastedData = e.originalEvent.clipboardData.getData('text');
        const digits = pastedData.replace(/\D/g, '').slice(0, 6);
        
        $('.reset-code-input').each(function(index) {
            if (digits[index]) {
                $(this).val(digits[index]);
            }
        });
    });

    // Verify Reset Code
    $('#verifyResetCodeBtn').on('click', function() {
        const $btn = $(this);
        
        if ($btn.prop('disabled')) return;
        
        const code = $('.reset-code-input').map(function() {
            return $(this).val();
        }).get().join('');
        
        if (code.length !== 6) {
            showResetCodeError('Please enter all 6 digits');
            $('.reset-code-input').addClass('error');
            setTimeout(() => $('.reset-code-input').removeClass('error'), 500);
            return;
        }
        
        $('#resetCodeError').hide();
        
        $btn.find('.verify-text').hide();
        $btn.find('.verify-loader').show();
        $btn.prop('disabled', true);
        
        $.ajax({
            url: 'auth/forgot_password/verify_reset_code.php',
            type: 'POST',
            data: { code: code },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    clearInterval(resetTimer);
                    $('#verifyResetCodeModal').modal('hide');
                    $('#resetPasswordModal').modal('show');
                    $('#new_password').focus();
                } else {
                    showResetCodeError(response.message);
                    $('.reset-code-input').val('').first().focus();
                }
                resetModalButton($btn);
            },
            error: function() {
                showResetCodeError('Verification failed. Please try again.');
                resetModalButton($btn);
            }
        });
    });

    // Back to Email Step
    $('#backToEmailStep').on('click', function() {
        clearInterval(resetTimer);
        $('#verifyResetCodeModal').modal('hide');
        $('#forgotPasswordModal').modal('show');
        $('.reset-code-input').val('');
    });

    // Resend Reset Code
    $('#resendResetCode').on('click', function() {
        const $btn = $(this);
        $btn.prop('disabled', true);
        
        $.ajax({
            url: 'auth/forgot_password/send_reset_code.php',
            type: 'POST',
            data: { email: resetEmail },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showResetCodeError('New code sent to your email!', 'success');
                    resetTimeLeft = 600;
                    startResetTimer();
                    $('.reset-code-input').val('').first().focus();
                } else {
                    showResetCodeError('Failed to resend code.');
                }
            }
        });
    });

    // New Password Toggle
    $('#toggleNewPassword').on('click', function() {
        togglePasswordVisibility('#new_password', $(this));
    });

    $('#toggleConfirmNewPassword').on('click', function() {
        togglePasswordVisibility('#confirm_new_password', $(this));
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

    // New Password Strength Checker
    $('#new_password').on('input', function() {
        const password = $(this).val();
        checkNewPasswordStrength(password);
        validateNewPasswordRequirements(password);
    });

    function checkNewPasswordStrength(password) {
        const strengthBar = $('#newStrengthBar');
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

    function validateNewPasswordRequirements(password) {
        if (password.length >= 8) {
            $('#new-req-length').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#new-req-length').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        if (/[A-Z]/.test(password)) {
            $('#new-req-uppercase').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#new-req-uppercase').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        if (/[a-z]/.test(password)) {
            $('#new-req-lowercase').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#new-req-lowercase').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }

        if (/[0-9]/.test(password)) {
            $('#new-req-number').addClass('valid').find('i').removeClass('fa-circle').addClass('fa-check-circle');
        } else {
            $('#new-req-number').removeClass('valid').find('i').removeClass('fa-check-circle').addClass('fa-circle');
        }
    }

    // Confirm New Password Match
    $('#confirm_new_password').on('input', function() {
        const password = $('#new_password').val();
        const confirmPassword = $(this).val();

        if (confirmPassword !== '' && password !== confirmPassword) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // Reset Password Button
    $('#resetPasswordBtn').on('click', function() {
        const newPassword = $('#new_password').val();
        const confirmPassword = $('#confirm_new_password').val();
        const $btn = $(this);
        
        // Validate
        if (!newPassword || newPassword.length < 8) {
            showResetPasswordError('Password must be at least 8 characters');
            return;
        }
        
        if (!/[A-Z]/.test(newPassword)) {
            showResetPasswordError('Password must contain at least one uppercase letter');
            return;
        }
        
        if (!/[a-z]/.test(newPassword)) {
            showResetPasswordError('Password must contain at least one lowercase letter');
            return;
        }
        
        if (!/[0-9]/.test(newPassword)) {
            showResetPasswordError('Password must contain at least one number');
            return;
        }
        
        if (newPassword !== confirmPassword) {
            showResetPasswordError('Passwords do not match');
            $('#confirm_new_password').addClass('is-invalid');
            return;
        }
        
        $('#resetPasswordError').hide();
        
        $btn.find('.btn-text').hide();
        $btn.find('.btn-loader').show();
        $btn.prop('disabled', true);
        
        $.ajax({
            url: 'auth/forgot_password/reset_password.php',
            type: 'POST',
            data: { new_password: newPassword },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#resetPasswordModal').modal('hide');
                    
                    // Show success message
                    showAlert('success', 'Password reset successfully! You can now login with your new password.');
                    
                    // Clear form
                    $('#email').val('');
                    $('#password').val('');
                    
                    // Redirect or just focus on login
                    setTimeout(function() {
                        $('#email').focus();
                    }, 2000);
                } else {
                    showResetPasswordError(response.message);
                    resetModalButton($btn);
                }
            },
            error: function() {
                showResetPasswordError('Failed to reset password. Please try again.');
                resetModalButton($btn);
            }
        });
    });

    // Timer for Reset Code
    function startResetTimer() {
        clearInterval(resetTimer);
        resetTimeLeft = 600;
        $('#resendResetCode').prop('disabled', true);
        
        resetTimer = setInterval(function() {
            resetTimeLeft--;
            
            const minutes = Math.floor(resetTimeLeft / 60);
            const seconds = resetTimeLeft % 60;
            $('#resetTimer').text(`${minutes}:${seconds.toString().padStart(2, '0')}`);
            
            if (resetTimeLeft === 540) {
                $('#resendResetCode').prop('disabled', false);
            }
            
            if (resetTimeLeft <= 0) {
                clearInterval(resetTimer);
                $('#resetTimer').text('0:00');
                showResetCodeError('Code has expired. Please request a new one.');
                $('#resendResetCode').prop('disabled', false);
            }
        }, 1000);
    }

    // Helper Functions for Forgot Password
    function showForgotError(message) {
        $('#forgotEmailErrorText').text(message);
        $('#forgotEmailError').show();
    }

    function showResetCodeError(message, type = 'danger') {
        const $error = $('#resetCodeError');
        $error.removeClass('alert-danger alert-success').addClass('alert-' + type);
        $('#resetCodeErrorText').text(message);
        $error.show();
    }

    function showResetPasswordError(message) {
        $('#resetPasswordErrorText').text(message);
        $('#resetPasswordError').show();
    }

    function resetModalButton($btn) {
        $btn.find('.btn-text, .verify-text').show();
        $btn.find('.btn-loader, .verify-loader').hide();
        $btn.prop('disabled', false);
    }








});

// ===================================
// LOADING ANIMATION ON PAGE LOAD
// ===================================
window.addEventListener('load', function() {
    document.body.classList.add('loaded');
});

