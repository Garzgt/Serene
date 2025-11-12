/**
 * STUDENT SETTINGS - JavaScript (FINAL WITH DEBUG)
 * Handles settings tabs and form submissions
 */

console.log('⚙️ Settings.js loaded successfully!');
console.log('🕐 Load time:', new Date().toLocaleTimeString());

(function() {
    
    console.log('✅ Settings IIFE started');
    console.log('📍 Current URL:', window.location.href);
    
    // Wait for DOM
    setTimeout(function() {
        console.log('⏰ Timeout executed, calling initSettings()');
        initSettings();
    }, 100);
    
    function initSettings() {
        console.log('═══════════════════════════════════════');
        console.log('🚀 INIT SETTINGS FUNCTION STARTED');
        console.log('═══════════════════════════════════════');
        
        // Check if jQuery is loaded
        if (typeof jQuery === 'undefined') {
            console.error('❌ jQuery is not loaded!');
            return;
        }
        console.log('✅ jQuery version:', $.fn.jquery);
        
        // ========================================
        // TAB SWITCHING - WITH FULL DEBUG
        // ========================================
        console.log('📑 Setting up tab switching...');
        console.log('🔍 Looking for .ss-tab-btn elements...');
        
        const $tabButtons = $('.ss-tab-btn');
        console.log('📊 Tab buttons found:', $tabButtons.length);
        
        if ($tabButtons.length === 0) {
            console.error('❌ NO TAB BUTTONS FOUND!');
            console.log('🔍 Checking DOM...');
            console.log('DOM body:', document.body.innerHTML.substring(0, 200));
        } else {
            console.log('✅ Tab buttons exist in DOM');
            $tabButtons.each(function(index) {
                console.log(`  Tab ${index + 1}:`, $(this).data('tab'), '-', $(this).text().trim());
            });
        }
        
        // Remove any existing click handlers first
        $(document).off('click', '.ss-tab-btn');
        console.log('🧹 Cleared existing tab click handlers');
        
        // Attach click handler with event delegation
        $(document).on('click', '.ss-tab-btn', function(e) {
            e.preventDefault();
            
            const tab = $(this).data('tab');
            const buttonText = $(this).text().trim();
            
            console.log('═══════════════════════════════════════');
            console.log('🔘 TAB BUTTON CLICKED');
            console.log('Tab ID:', tab);
            console.log('Button Text:', buttonText);
            console.log('Element:', this);
            console.log('Has active class:', $(this).hasClass('active'));
            console.log('═══════════════════════════════════════');
            
            // Update active tab button
            $('.ss-tab-btn').removeClass('active');
            console.log('🧹 Removed active class from all tabs');
            
            $(this).addClass('active');
            console.log('✅ Added active class to clicked tab');
            
            // Update active tab content
            const $allTabContent = $('.ss-tab-content');
            console.log('📋 Total tab content sections:', $allTabContent.length);
            
            $allTabContent.removeClass('active');
            console.log('🧹 Removed active from all tab content');
            
            const targetTab = `#${tab}Tab`;
            console.log('🎯 Target tab selector:', targetTab);
            
            const $targetContent = $(targetTab);
            console.log('📄 Target content found:', $targetContent.length > 0);
            
            if ($targetContent.length > 0) {
                $targetContent.addClass('active');
                console.log('✅ Activated tab content:', targetTab);
            } else {
                console.error('❌ Tab content not found:', targetTab);
            }
            
            console.log('✅ Tab switch completed');
            console.log('═══════════════════════════════════════');
        });
        
        console.log('✅ Tab click handler attached');
        
        // Verify tabs exist after delay
        setTimeout(function() {
            console.log('🔍 VERIFICATION CHECK (after 300ms)');
            console.log('Total .ss-tab-btn elements:', $('.ss-tab-btn').length);
            console.log('Total .ss-tab-content elements:', $('.ss-tab-content').length);
            
            if ($('.ss-tab-btn').length === 0) {
                console.error('❌ WARNING: No tab buttons found after delay!');
            } else {
                console.log('✅ Tabs verified in DOM');
            }
        }, 300);
        
        // ========================================
        // PASSWORD TOGGLE - WITH DEBUG
        // ========================================
        console.log('👁️ Setting up password toggles...');
        
        $(document).off('click', '.ss-password-toggle');
        
        $(document).on('click', '.ss-password-toggle', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const target = $(this).data('target');
            const $input = $(`#${target}`);
            const $icon = $(this).find('i');
            
            console.log('👁️ Password toggle clicked for:', target);
            console.log('Current type:', $input.attr('type'));
            
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('fa-eye').addClass('fa-eye-slash');
                console.log('✅ Password shown');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('fa-eye-slash').addClass('fa-eye');
                console.log('✅ Password hidden');
            }
        });
        
        console.log('✅ Password toggle handler attached');
        
        // ========================================
        // PROFILE FORM SUBMISSION
        // ========================================
        console.log('📝 Setting up profile form...');
        
        $(document).off('submit', '#profileForm');
        
        $(document).on('submit', '#profileForm', function(e) {
            e.preventDefault();
            console.log('💾 Profile form submitted');
            
            const formData = new FormData(this);
            
            console.log('📦 Form data prepared');
            for (let pair of formData.entries()) {
                console.log('  -', pair[0] + ':', pair[1]);
            }
            
            Swal.fire({
                title: 'Updating Profile...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            console.log('📡 Sending AJAX request to update_profile.php');
            
            $.ajax({
                url: 'ajax/settings/update_profile.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    console.log('✅ Profile update response:', response);
                    
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Profile Updated',
                            text: response.message || 'Your profile has been updated successfully',
                            confirmButtonColor: '#800000',
                            timer: 2000
                        });
                    } else {
                        console.error('❌ Update failed:', response.message);
                        Swal.fire({
                            icon: 'error',
                            title: 'Update Failed',
                            text: response.message || 'Failed to update profile',
                            confirmButtonColor: '#800000'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ AJAX Error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Connection Error',
                        text: 'Unable to update profile. Please try again.',
                        confirmButtonColor: '#800000'
                    });
                }
            });
        });
        
        console.log('✅ Profile form handler attached');
        
        // ========================================
        // PASSWORD FORM SUBMISSION
        // ========================================
        console.log('🔐 Setting up password form...');
        
        $(document).off('submit', '#passwordForm');
        
        $(document).on('submit', '#passwordForm', function(e) {
            e.preventDefault();
            console.log('🔐 Password form submitted');
            
            const currentPassword = $('#currentPassword').val();
            const newPassword = $('#newPassword').val();
            const confirmPassword = $('#confirmPassword').val();
            
            console.log('🔍 Validating passwords...');
            console.log('  - Current password length:', currentPassword.length);
            console.log('  - New password length:', newPassword.length);
            console.log('  - Passwords match:', newPassword === confirmPassword);
            
            if (newPassword.length < 8) {
                console.warn('⚠️ Password too short');
                Swal.fire({
                    icon: 'warning',
                    title: 'Weak Password',
                    text: 'Password must be at least 8 characters long',
                    confirmButtonColor: '#800000'
                });
                return;
            }
            
            if (newPassword !== confirmPassword) {
                console.warn('⚠️ Passwords do not match');
                Swal.fire({
                    icon: 'warning',
                    title: 'Password Mismatch',
                    text: 'New password and confirmation do not match',
                    confirmButtonColor: '#800000'
                });
                return;
            }
            
            console.log('✅ Validation passed');
            
            Swal.fire({
                title: 'Changing Password...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            console.log('📡 Sending password change request');
            
            $.ajax({
                url: 'ajax/settings/change_password.php',
                method: 'POST',
                data: {
                    current_password: currentPassword,
                    new_password: newPassword
                },
                dataType: 'json',
                success: function(response) {
                    console.log('✅ Password change response:', response);
                    
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Password Changed',
                            text: response.message || 'Your password has been changed successfully',
                            confirmButtonColor: '#800000'
                        });
                        
                        $('#passwordForm')[0].reset();
                        console.log('✅ Password form reset');
                    } else {
                        console.error('❌ Password change failed:', response.message);
                        Swal.fire({
                            icon: 'error',
                            title: 'Change Failed',
                            text: response.message || 'Failed to change password',
                            confirmButtonColor: '#800000'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ AJAX Error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Connection Error',
                        text: 'Unable to change password. Please try again.',
                        confirmButtonColor: '#800000'
                    });
                }
            });
        });
        
        console.log('✅ Password form handler attached');
        
        // ========================================
        // RESET BUTTONS
        // ========================================
        console.log('🔄 Setting up reset buttons...');
        
        $(document).off('click', '#resetProfileBtn');
        $(document).on('click', '#resetProfileBtn', function(e) {
            e.preventDefault();
            console.log('🔄 Reset profile button clicked');
            
            Swal.fire({
                title: 'Reset Changes?',
                text: 'All unsaved changes will be lost',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#800000',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reset',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('✅ User confirmed reset - reloading page');
                    location.reload();
                }
            });
        });
        
        $(document).off('click', '#resetPasswordBtn');
        $(document).on('click', '#resetPasswordBtn', function(e) {
            e.preventDefault();
            console.log('🔄 Reset password button clicked');
            
            $('#passwordForm')[0].reset();
            
            $('.ss-password-toggle').each(function() {
                const target = $(this).data('target');
                $(`#${target}`).attr('type', 'password');
                $(this).find('i').removeClass('fa-eye-slash').addClass('fa-eye');
            });
            
            console.log('✅ Password form reset');
        });
        
        console.log('✅ Reset button handlers attached');
        
        // ========================================
        // SAVE PREFERENCES
        // ========================================
        console.log('💾 Setting up preferences button...');
        
        $(document).off('click', '#savePreferencesBtn');
        $(document).on('click', '#savePreferencesBtn', function(e) {
            e.preventDefault();
            console.log('💾 Save preferences button clicked');
            
            const preferences = {
                notif_appointments: $('#notifAppointments').is(':checked'),
                notif_concerns: $('#notifConcerns').is(':checked'),
                notif_mental_health: $('#notifMentalHealth').is(':checked'),
                notif_announcements: $('#notifAnnouncements').is(':checked')
            };
            
            console.log('📋 Preferences:', preferences);
            
            Swal.fire({
                title: 'Saving Preferences...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            console.log('📡 Sending preferences to server');
            
            $.ajax({
                url: 'ajax/settings/save_preferences.php',
                method: 'POST',
                data: preferences,
                dataType: 'json',
                success: function(response) {
                    console.log('✅ Preferences saved:', response);
                    
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Preferences Saved',
                            text: 'Your preferences have been updated',
                            confirmButtonColor: '#800000',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        console.error('❌ Save failed:', response.message);
                        Swal.fire({
                            icon: 'error',
                            title: 'Save Failed',
                            text: response.message || 'Failed to save preferences',
                            confirmButtonColor: '#800000'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ AJAX Error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Connection Error',
                        text: 'Unable to save preferences',
                        confirmButtonColor: '#800000'
                    });
                }
            });
        });
        
        console.log('✅ Preferences button handler attached');
        
        console.log('═══════════════════════════════════════');
        console.log('✅ ALL EVENT LISTENERS ATTACHED');
        console.log('═══════════════════════════════════════');
        console.log('📊 Summary:');
        console.log('  - Tab buttons:', $('.ss-tab-btn').length);
        console.log('  - Tab contents:', $('.ss-tab-content').length);
        console.log('  - Forms:', $('form').length);
        console.log('  - Password toggles:', $('.ss-password-toggle').length);
        console.log('═══════════════════════════════════════');
    }
    
})();

console.log('✅ Settings.js fully loaded and executed');
console.log('🕐 Complete time:', new Date().toLocaleTimeString());