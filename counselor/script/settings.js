/**
 * SERENE Counselor - Settings Script
 * Manage account settings and preferences
 */

$(document).ready(function() {

    // Load current settings
    loadSettings();

    // Account form submission
    $('#accountForm').on('submit', function(e) {
        e.preventDefault();
        updateAccount();
    });

    // Password form submission
    $('#passwordForm').on('submit', function(e) {
        e.preventDefault();
        changePassword();
    });

    // Preferences form submission
    $('#preferencesForm').on('submit', function(e) {
        e.preventDefault();
        savePreferences();
    });

    // Toggle password visibility
    $('.toggle-password').on('click', function() {
        const targetId = $(this).data('target');
        const input = $('#' + targetId);
        const icon = $(this).find('i');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // Password strength checker
    $('#newPassword').on('input', function() {
        const password = $(this).val();
        checkPasswordStrength(password);
    });

    // Password match checker
    $('#confirmPassword').on('input', function() {
        const newPassword = $('#newPassword').val();
        const confirmPassword = $(this).val();
        checkPasswordMatch(newPassword, confirmPassword);
    });

    // ============================================
    // LOAD SETTINGS
    // ============================================
    function loadSettings() {
        $.ajax({
            url: 'ajax/settings/get_settings.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    populateSettings(response.data);
                } else {
                    console.error('Failed to load settings');
                }
            },
            error: function() {
                console.error('Failed to load settings');
            }
        });
    }

    // ============================================
    // POPULATE SETTINGS
    // ============================================
    function populateSettings(data) {
        // Account Information
        $('#firstName').val(data.first_name || '');
        $('#lastName').val(data.last_name || '');
        $('#middleName').val(data.middle_name || '');
        $('#email').val(data.email || '');
        $('#contactNumber').val(data.contact_number || '');
        $('#employeeNumber').val(data.employee_number || '');
        $('#specialization').val(data.specialization || '');
        $('#position').val(data.position || '');
        $('#officeLocation').val(data.office_location || '');

        // Session Information
        if (data.last_login) {
            $('#lastLogin').text(formatDateTime(data.last_login));
        }
        if (data.created_at) {
            $('#accountCreated').text(formatDate(data.created_at));
        }

        // Preferences (with defaults)
        $('#emailNotifications').prop('checked', data.email_notifications !== '0');
        $('#criticalAlerts').prop('checked', data.critical_alerts !== '0');
        $('#appointmentReminders').prop('checked', data.appointment_reminders !== '0');
        $('#compactView').prop('checked', data.compact_view === '1');
        $('#rememberMe').prop('checked', data.remember_me === '1');
        
        if (data.items_per_page) {
            $('#itemsPerPage').val(data.items_per_page);
        }
        if (data.auto_refresh) {
            $('#autoRefresh').val(data.auto_refresh);
        }
    }

    // ============================================
    // UPDATE ACCOUNT
    // ============================================
    function updateAccount() {
        const formData = {
            first_name: $('#firstName').val().trim(),
            last_name: $('#lastName').val().trim(),
            middle_name: $('#middleName').val().trim(),
            contact_number: $('#contactNumber').val().trim(),
            specialization: $('#specialization').val().trim(),
            position: $('#position').val().trim(),
            office_location: $('#officeLocation').val().trim()
        };

        // Validate required fields
        if (!formData.first_name || !formData.last_name) {
            Swal.fire({
                icon: 'warning',
                title: 'Required Fields',
                text: 'First name and last name are required.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        $.ajax({
            url: 'ajax/settings/update_account.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Account information updated successfully',
                        confirmButtonColor: '#800000'
                    });
                    
                    // Update session name
                    if (response.updated_name) {
                        $('.profile-name').text(formData.first_name);
                        $('.profile-menu-info strong').text(formData.first_name + ' ' + formData.last_name);
                    }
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
                    text: 'Failed to update account information',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // CHANGE PASSWORD
    // ============================================
    function changePassword() {
        const currentPassword = $('#currentPassword').val();
        const newPassword = $('#newPassword').val();
        const confirmPassword = $('#confirmPassword').val();

        // Validate password length
        if (newPassword.length < 8) {
            Swal.fire({
                icon: 'warning',
                title: 'Weak Password',
                text: 'Password must be at least 8 characters long.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        // Validate password match
        if (newPassword !== confirmPassword) {
            Swal.fire({
                icon: 'warning',
                title: 'Password Mismatch',
                text: 'New password and confirmation do not match.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        $.ajax({
            url: 'ajax/settings/change_password.php',
            method: 'POST',
            data: {
                current_password: currentPassword,
                new_password: newPassword
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Password changed successfully',
                        confirmButtonColor: '#800000'
                    });
                    $('#passwordForm')[0].reset();
                    $('.strength-bar').removeClass('weak medium strong').css('width', '0%');
                    $('#passwordMatch').text('').removeClass('match no-match');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Change Failed',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to change password',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // SAVE PREFERENCES
    // ============================================
    function savePreferences() {
        const preferences = {
            email_notifications: $('#emailNotifications').is(':checked') ? 1 : 0,
            critical_alerts: $('#criticalAlerts').is(':checked') ? 1 : 0,
            appointment_reminders: $('#appointmentReminders').is(':checked') ? 1 : 0,
            compact_view: $('#compactView').is(':checked') ? 1 : 0,
            remember_me: $('#rememberMe').is(':checked') ? 1 : 0,
            items_per_page: $('#itemsPerPage').val(),
            auto_refresh: $('#autoRefresh').val()
        };

        $.ajax({
            url: 'ajax/settings/save_preferences.php',
            method: 'POST',
            data: preferences,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Preferences saved successfully',
                        confirmButtonColor: '#800000'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Save Failed',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to save preferences',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // PASSWORD STRENGTH CHECKER
    // ============================================
    function checkPasswordStrength(password) {
        const strengthBar = $('.strength-bar');
        let strength = 0;

        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;

        strengthBar.removeClass('weak medium strong');

        if (strength <= 2) {
            strengthBar.addClass('weak');
        } else if (strength === 3) {
            strengthBar.addClass('medium');
        } else {
            strengthBar.addClass('strong');
        }
    }

    // ============================================
    // PASSWORD MATCH CHECKER
    // ============================================
    function checkPasswordMatch(newPassword, confirmPassword) {
        const matchIndicator = $('#passwordMatch');

        if (confirmPassword === '') {
            matchIndicator.text('').removeClass('match no-match');
            return;
        }

        if (newPassword === confirmPassword) {
            matchIndicator
                .html('<i class="fas fa-check-circle me-1"></i>Passwords match')
                .removeClass('no-match')
                .addClass('match');
        } else {
            matchIndicator
                .html('<i class="fas fa-times-circle me-1"></i>Passwords do not match')
                .removeClass('match')
                .addClass('no-match');
        }
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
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

});