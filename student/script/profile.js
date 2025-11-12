/**
 * STUDENT PROFILE - JavaScript (WITH DEBUG)
 * Handles profile updates and picture upload
 */

console.log('👤 Profile.js loaded successfully!');
console.log('🕐 Load time:', new Date().toLocaleTimeString());

(function() {
    
    console.log('✅ Profile IIFE started');
    
    setTimeout(function() {
        console.log('⏰ Calling initProfile()');
        initProfile();
    }, 100);
    
    function initProfile() {
        console.log('═══════════════════════════════════════');
        console.log('🚀 INIT PROFILE FUNCTION STARTED');
        console.log('═══════════════════════════════════════');
        
        // Check jQuery
        if (typeof jQuery === 'undefined') {
            console.error('❌ jQuery not loaded!');
            return;
        }
        console.log('✅ jQuery version:', $.fn.jquery);
        
        // ========================================
        // PROFILE PICTURE UPLOAD
        // ========================================
        console.log('📸 Setting up profile picture upload...');
        
        // Click upload button to trigger file input
        $(document).off('click', '#uploadPictureBtn');
        $(document).on('click', '#uploadPictureBtn', function(e) {
            e.preventDefault();
            console.log('📸 Upload picture button clicked');
            $('#profilePictureInput').click();
        });
        
        // Handle file selection
        $(document).off('change', '#profilePictureInput');
        $(document).on('change', '#profilePictureInput', function(e) {
            const file = this.files[0];
            
            if (!file) {
                console.log('⚠️ No file selected');
                return;
            }
            
            console.log('📸 File selected:', {
                name: file.name,
                size: file.size,
                type: file.type
            });
            
            // Validate file type
            if (!file.type.match('image.*')) {
                console.error('❌ Invalid file type');
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid File',
                    text: 'Please select an image file (JPG, PNG, GIF)',
                    confirmButtonColor: '#800000'
                });
                return;
            }
            
            // Validate file size (max 2MB)
            if (file.size > 2 * 1024 * 1024) {
                console.error('❌ File too large:', file.size);
                Swal.fire({
                    icon: 'error',
                    title: 'File Too Large',
                    text: 'Image size must be less than 2MB',
                    confirmButtonColor: '#800000'
                });
                return;
            }
            
            console.log('✅ File validation passed');
            
            // Preview image
            const reader = new FileReader();
            reader.onload = function(e) {
                console.log('🖼️ Image loaded for preview');
                $('#profilePicturePreview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
            
            // Upload image
            uploadProfilePicture(file);
        });
        
        console.log('✅ Picture upload handlers attached');
        
        // ========================================
        // PROFILE FORM SUBMISSION
        // ========================================
        console.log('📝 Setting up profile form...');
        
        $(document).off('submit', '#profileForm');
        $(document).on('submit', '#profileForm', function(e) {
            e.preventDefault();
            console.log('💾 Profile form submitted');
            
            const formData = new FormData(this);
            
            console.log('📦 Form data prepared:');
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
            
            console.log('📡 Sending AJAX to update_profile.php');
            
            $.ajax({
                url: 'ajax/profile/update_profile.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    console.log('✅ Update response:', response);
                    
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Profile Updated',
                            text: response.message || 'Your profile has been updated successfully',
                            confirmButtonColor: '#800000'
                        }).then(() => {
                            // Reload page to show updated info
                            location.reload();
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
        // CANCEL BUTTON
        // ========================================
        console.log('🔄 Setting up cancel button...');
        
        $(document).off('click', '#cancelBtn');
        $(document).on('click', '#cancelBtn', function(e) {
            e.preventDefault();
            console.log('🔄 Cancel button clicked');
            
            Swal.fire({
                title: 'Discard Changes?',
                text: 'All unsaved changes will be lost',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#800000',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, discard',
                cancelButtonText: 'Keep editing'
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('✅ User confirmed - reloading page');
                    location.reload();
                }
            });
        });
        
        console.log('✅ Cancel button handler attached');
        
        console.log('═══════════════════════════════════════');
        console.log('✅ ALL PROFILE HANDLERS ATTACHED');
        console.log('═══════════════════════════════════════');
    }
    
    /**
     * Upload profile picture to server
     */
    function uploadProfilePicture(file) {
        console.log('📸 Starting picture upload...');
        
        const formData = new FormData();
        formData.append('profile_picture', file);
        
        Swal.fire({
            title: 'Uploading Picture...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        console.log('📡 Sending to upload_picture.php');
        
        $.ajax({
            url: 'ajax/profile/upload_picture.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                console.log('✅ Upload response:', response);
                
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Picture Updated',
                        text: response.message || 'Profile picture updated successfully',
                        confirmButtonColor: '#800000',
                        timer: 2000
                    });
                    
                    console.log('✅ Picture uploaded successfully');
                } else {
                    console.error('❌ Upload failed:', response.message);
                    Swal.fire({
                        icon: 'error',
                        title: 'Upload Failed',
                        text: response.message || 'Failed to upload picture',
                        confirmButtonColor: '#800000'
                    });
                    
                    // Reload to show original picture
                    setTimeout(() => location.reload(), 2000);
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Upload AJAX Error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
                
                Swal.fire({
                    icon: 'error',
                    title: 'Upload Error',
                    text: 'Failed to upload picture. Please try again.',
                    confirmButtonColor: '#800000'
                });
                
                // Reload to show original picture
                setTimeout(() => location.reload(), 2000);
            }
        });
    }
    
})();

console.log('✅ Profile.js fully loaded');
console.log('🕐 Complete time:', new Date().toLocaleTimeString());