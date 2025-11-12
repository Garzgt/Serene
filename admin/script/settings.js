/**
 * Settings JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('⚙️ Settings Loaded');

    // ============================================
    // PASSWORD TOGGLE
    // ============================================
    $('.btn-toggle-password').on('click', function() {
        const target = $(this).data('target');
        const input = $(`#${target}`);
        const icon = $(this).find('i');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ============================================
    // PASSWORD STRENGTH CHECKER
    // ============================================
    $('#newPassword').on('keyup', function() {
        const password = $(this).val();
        
        if (password.length === 0) {
            $('#passwordStrength').hide();
            return;
        }

        $('#passwordStrength').show();

        let strength = 0;
        let text = '';
        let className = '';

        // Check length
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;

        // Check for numbers
        if (/\d/.test(password)) strength++;

        // Check for lowercase and uppercase
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;

        // Check for special characters
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        // Determine strength level
        if (strength <= 2) {
            text = 'Weak';
            className = 'weak';
        } else if (strength <= 4) {
            text = 'Medium';
            className = 'medium';
        } else {
            text = 'Strong';
            className = 'strong';
        }

        $('.strength-fill').removeClass('weak medium strong').addClass(className);
        $('.strength-text').removeClass('weak medium strong').addClass(className).text(text);
    });

    // ============================================
    // UPDATE ACCOUNT INFORMATION
    // ============================================
    $('#accountForm').on('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        $.ajax({
            url: 'ajax/settings/update_account.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveAccount').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    }).then(() => {
                        // Update session name if changed
                        if (response.updated_name) {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to update account. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveAccount').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Changes');
            }
        });
    });

    // ============================================
    // CHANGE PASSWORD
    // ============================================
    $('#passwordForm').on('submit', function(e) {
        e.preventDefault();

        const newPassword = $('#newPassword').val();
        const confirmPassword = $('#confirmPassword').val();

        // Validate password match
        if (newPassword !== confirmPassword) {
            Swal.fire({
                icon: 'error',
                title: 'Password Mismatch',
                text: 'New password and confirm password do not match!',
                confirmButtonColor: '#800000'
            });
            return;
        }

        // Validate password length
        if (newPassword.length < 6) {
            Swal.fire({
                icon: 'error',
                title: 'Weak Password',
                text: 'Password must be at least 6 characters long!',
                confirmButtonColor: '#800000'
            });
            return;
        }

        const formData = new FormData(this);

        $.ajax({
            url: 'ajax/settings/change_password.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnChangePassword').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Changing...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Changed!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    }).then(() => {
                        // Reset form
                        $('#passwordForm')[0].reset();
                        $('#passwordStrength').hide();
                        
                        // Reset password inputs to type password
                        $('#currentPassword, #newPassword, #confirmPassword').attr('type', 'password');
                        $('.btn-toggle-password i').removeClass('fa-eye-slash').addClass('fa-eye');
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to change password. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnChangePassword').prop('disabled', false).html('<i class="fas fa-key me-2"></i>Change Password');
            }
        });
    });

    // ============================================
    // SAVE PREFERENCES
    // ============================================
    $('#btnSavePreferences').on('click', function(e) {
        e.preventDefault();

        const preferences = {
            email_notifications: $('#emailNotif').is(':checked') ? 1 : 0,
            critical_alerts: $('#criticalAlerts').is(':checked') ? 1 : 0,
            new_submissions: $('#newSubmissions').is(':checked') ? 1 : 0,
            weekly_reports: $('#weeklyReports').is(':checked') ? 1 : 0,
            items_per_page: $('#itemsPerPage').val(),
            date_format: $('#dateFormat').val()
        };

        $.ajax({
            url: 'ajax/settings/save_preferences.php',
            method: 'POST',
            data: preferences,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSavePreferences').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    showToast('success', response.message);
                } else {
                    showToast('error', response.message);
                }
            },
            error: function() {
                showToast('error', 'Failed to save preferences');
            },
            complete: function() {
                $('#btnSavePreferences').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Preferences');
            }
        });
    });

    // ============================================
    // CLEAR CACHE
    // ============================================
    $('#btnClearCache').on('click', function() {
        Swal.fire({
            title: 'Clear System Cache?',
            text: 'This will clear temporary system files and session data.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, clear it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/settings/clear_cache.php',
                    method: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Cache Cleared!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to clear cache',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    });

    // ============================================
    // SHOW TOAST NOTIFICATION
    // ============================================
    function showToast(icon, message) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        Toast.fire({
            icon: icon,
            title: message
        });
    }

    // ============================================
    // LOAD SAVED PREFERENCES
    // ============================================
    loadPreferences();

    function loadPreferences() {
        $.ajax({
            url: 'ajax/settings/get_preferences.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    const prefs = response.data;
                    
                    // Set checkbox states
                    $('#emailNotif').prop('checked', prefs.email_notifications == 1);
                    $('#criticalAlerts').prop('checked', prefs.critical_alerts == 1);
                    $('#newSubmissions').prop('checked', prefs.new_submissions == 1);
                    $('#weeklyReports').prop('checked', prefs.weekly_reports == 1);
                    
                    // Set select values
                    $('#itemsPerPage').val(prefs.items_per_page || '10');
                    $('#dateFormat').val(prefs.date_format || 'MM/DD/YYYY');
                }
            }
        });
    }

    // ============================================
    // AUTO-SAVE DISPLAY SETTINGS ON CHANGE
    // ============================================
    $('#itemsPerPage, #dateFormat').on('change', function() {
        const preferences = {
            items_per_page: $('#itemsPerPage').val(),
            date_format: $('#dateFormat').val()
        };

        $.ajax({
            url: 'ajax/settings/save_preferences.php',
            method: 'POST',
            data: preferences,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('success', 'Setting saved');
                }
            }
        });
    });

    console.log('✅ Settings script initialized');
});