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
            remember: $('#rememberMe').is(':checked')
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

});

// ===================================
// LOADING ANIMATION ON PAGE LOAD
// ===================================
window.addEventListener('load', function() {
    document.body.classList.add('loaded');
});