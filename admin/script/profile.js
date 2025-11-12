/**
 * Admin Profile Page JavaScript
 * SERENE System
 */

$(document).ready(function() {
    console.log('✅ Admin Profile Page Loaded');

    // ============================================
    // PROFILE PICTURE UPLOAD & PREVIEW
    // ============================================
    $('#profilePictureInput').on('change', function(e) {
        const file = e.target.files[0];
        
        if (!file) return;
        
        // Validate file type
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid File Type',
                text: 'Please upload a valid image (JPG, PNG, GIF)',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File Too Large',
                text: 'Image size must be less than 5MB',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Preview image
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#profilePreview').attr('src', e.target.result);
        };
        reader.readAsDataURL(file);
        
        // Upload image
        uploadProfilePicture(file);
    });

    function uploadProfilePicture(file) {
        const formData = new FormData();
        formData.append('profile_picture', file);
        
        Swal.fire({
            title: 'Uploading...',
            text: 'Please wait while we upload your photo',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: 'ajax/profile/update_picture.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000',
                        timer: 2000
                    });
                    
                    // Update sidebar avatar if exists
                    if (response.image_data) {
                        $('.admin-avatar, .profile-avatar').css('background-image', 'url(' + response.image_data + ')');
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Upload Failed',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    // Reload original image
                    location.reload();
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to upload image. Please try again.',
                    confirmButtonColor: '#800000'
                });
                location.reload();
            }
        });
    }

    // ============================================
    // UPDATE PROFILE FORM
    // ============================================
    $('#updateProfileForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        
        Swal.fire({
            title: 'Saving...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: 'ajax/profile/update_profile.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000',
                        timer: 2000
                    }).then(() => {
                        // Reload page to reflect changes
                        location.reload();
                    });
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
                    text: 'Failed to update profile. Please try again.',
                    confirmButtonColor: '#800000'
                });
            }
        });
    });

    // ============================================
    // CHANGE PASSWORD FORM
    // ============================================
    $('#changePasswordForm').on('submit', function(e) {
        e.preventDefault();
        
        const newPassword = $('#newPassword').val();
        const confirmPassword = $('#confirmPassword').val();
        
        // Validate passwords match
        if (newPassword !== confirmPassword) {
            Swal.fire({
                icon: 'error',
                title: 'Password Mismatch',
                text: 'New password and confirm password do not match!',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        // Validate password strength
        if (newPassword.length < 8) {
            Swal.fire({
                icon: 'error',
                title: 'Weak Password',
                text: 'Password must be at least 8 characters long!',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        const formData = $(this).serialize();
        
        Swal.fire({
            title: 'Updating Password...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: 'ajax/profile/change_password.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Updated!',
                        text: response.message,
                        confirmButtonColor: '#800000',
                        timer: 2000
                    }).then(() => {
                        // Clear form
                        $('#changePasswordForm')[0].reset();
                        $('#passwordStrength').hide();
                    });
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
                    text: 'Failed to update password. Please try again.',
                    confirmButtonColor: '#800000'
                });
            }
        });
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
        let barClass = '';
        
        // Length check
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        
        // Character variety
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        // Determine strength level
        if (strength <= 2) {
            text = 'Weak Password';
            barClass = 'strength-weak';
        } else if (strength <= 4) {
            text = 'Medium Password';
            barClass = 'strength-medium';
        } else {
            text = 'Strong Password';
            barClass = 'strength-strong';
        }
        
        $('#strengthBar').removeClass('strength-weak strength-medium strength-strong').addClass(barClass);
        $('#strengthText').text(text).css('color', 
            barClass === 'strength-weak' ? '#dc3545' : 
            barClass === 'strength-medium' ? '#ffc107' : '#28a745'
        );
    });

    // ============================================
    // TOGGLE PASSWORD VISIBILITY
    // ============================================
    $('.toggle-password').on('click', function() {
        const targetId = $(this).data('target');
        const $input = $('#' + targetId);
        const $icon = $(this).find('i');
        
        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            $input.attr('type', 'password');
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ============================================
    // CONTACT NUMBER VALIDATION
    // ============================================
    $('#contactNumber').on('input', function() {
        let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
        if (value.length > 11) {
            value = value.substr(0, 11);
        }
        $(this).val(value);
    });
});