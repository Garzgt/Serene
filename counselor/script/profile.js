/**
 * SERENE Counselor - Profile Script
 * Manage profile information and picture
 */

$(document).ready(function() {

    // Load profile data
    loadProfile();

    // Edit profile button
    $('#editProfileBtn').on('click', function() {
        openEditModal();
    });

    // Profile picture upload
    $('#profilePictureInput').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            uploadProfilePicture(file);
        }
    });

    // Edit profile form submission
    $('#editProfileForm').on('submit', function(e) {
        e.preventDefault();
        updateProfile();
    });

    // ============================================
    // LOAD PROFILE
    // ============================================
    function loadProfile() {
        $.ajax({
            url: 'ajax/profile/get_profile.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    populateProfile(response.data);
                    loadStatistics(response.stats);
                    loadActivity(response.activity);
                } else {
                    console.error('Failed to load profile');
                }
            },
            error: function() {
                console.error('Failed to load profile');
            }
        });
    }

    // ============================================
    // POPULATE PROFILE
    // ============================================
    function populateProfile(data) {
        // Header info
        const fullName = `${data.first_name} ${data.last_name}`;
        $('#profileName').text(fullName);
        $('#employeeNumber').text(`Employee #: ${data.employee_number || 'N/A'}`);

        // About section
        const middleName = data.middle_name ? ` ${data.middle_name} ` : ' ';
        $('#fullName').text(`${data.first_name}${middleName}${data.last_name}`);
        $('#email').text(data.email || 'N/A');
        $('#contactNumber').text(data.contact_number || 'Not set');
        $('#position').text(data.position || 'Guidance Counselor');
        $('#specialization').text(data.specialization || 'General Counseling');
        $('#officeLocation').text(data.office_location || 'Not set');

        // Account information
        if (data.created_at) {
            $('#memberSince').text(formatDate(data.created_at));
        }
        if (data.last_login) {
            $('#lastLogin').text(formatDateTime(data.last_login));
        }

        // Profile picture will be loaded via img src
    }

    // ============================================
    // LOAD STATISTICS
    // ============================================
    function loadStatistics(stats) {
        $('#statTotalStudents').text(stats.total_students || 0);
        $('#statActiveCases').text(stats.active_cases || 0);
        $('#statAppointments').text(stats.appointments_month || 0);
        $('#statSessions').text(stats.total_sessions || 0);
    }

    // ============================================
    // LOAD ACTIVITY
    // ============================================
    function loadActivity(activities) {
        const container = $('#activityTimeline');
        
        if (!activities || activities.length === 0) {
            container.html(`
                <div class="activity-empty">
                    <i class="fas fa-inbox fa-2x mb-2" style="color: #dee2e6;"></i>
                    <p>No recent activity</p>
                </div>
            `);
            return;
        }

        let html = '';
        activities.forEach(activity => {
            const icon = getActivityIcon(activity.type);
            html += `
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="${icon}"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title">${activity.title}</div>
                        <div class="activity-time">${getTimeAgo(activity.created_at)}</div>
                    </div>
                </div>
            `;
        });

        container.html(html);
    }

    // ============================================
    // OPEN EDIT MODAL
    // ============================================
    function openEditModal() {
        // Pre-fill form with current data
        $('#editFirstName').val($('#fullName').text().split(' ')[0]);
        $('#editLastName').val($('#fullName').text().split(' ').pop());
        $('#editContactNumber').val($('#contactNumber').text() !== 'Not set' ? $('#contactNumber').text() : '');
        $('#editSpecialization').val($('#specialization').text() !== 'General Counseling' ? $('#specialization').text() : '');
        $('#editPosition').val($('#position').text());
        $('#editOfficeLocation').val($('#officeLocation').text() !== 'Not set' ? $('#officeLocation').text() : '');

        // Load full data from server
        $.ajax({
            url: 'ajax/profile/get_profile.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    $('#editFirstName').val(data.first_name);
                    $('#editLastName').val(data.last_name);
                    $('#editMiddleName').val(data.middle_name || '');
                    $('#editContactNumber').val(data.contact_number || '');
                    $('#editSpecialization').val(data.specialization || '');
                    $('#editPosition').val(data.position || '');
                    $('#editOfficeLocation').val(data.office_location || '');
                }
            }
        });

        $('#editProfileModal').modal('show');
    }

    // ============================================
    // UPDATE PROFILE
    // ============================================
    function updateProfile() {
        const formData = {
            first_name: $('#editFirstName').val().trim(),
            last_name: $('#editLastName').val().trim(),
            middle_name: $('#editMiddleName').val().trim(),
            contact_number: $('#editContactNumber').val().trim(),
            specialization: $('#editSpecialization').val().trim(),
            position: $('#editPosition').val().trim(),
            office_location: $('#editOfficeLocation').val().trim()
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
            url: 'ajax/profile/update_profile.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Profile updated successfully',
                        confirmButtonColor: '#800000'
                    });
                    $('#editProfileModal').modal('hide');
                    loadProfile();
                    
                    // Update navbar name
                    $('.profile-name').text(formData.first_name);
                    $('.counselor-card h6').text(`${formData.first_name} ${formData.last_name}`);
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
                    text: 'Failed to update profile',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // UPLOAD PROFILE PICTURE
    // ============================================
    function uploadProfilePicture(file) {
        // Validate file type
        if (!file.type.match('image.*')) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid File',
                text: 'Please select an image file.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File Too Large',
                text: 'Image must be less than 5MB.',
                confirmButtonColor: '#800000'
            });
            return;
        }

        const formData = new FormData();
        formData.append('profile_picture', file);

        // Show loading
        Swal.fire({
            title: 'Uploading...',
            text: 'Please wait while we upload your profile picture.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: 'ajax/profile/upload_picture.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Profile picture updated successfully',
                        confirmButtonColor: '#800000'
                    });
                    
                    // Reload profile picture with cache buster
                    const timestamp = new Date().getTime();
                    $('#profilePicture').attr('src', `ajax/profile/get_profile_picture.php?t=${timestamp}`);
                    $('.profile-avatar i, .profile-menu-avatar i, .counselor-avatar i').replaceWith(
                        `<img src="ajax/profile/get_profile_picture.php?t=${timestamp}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">`
                    );
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Upload Failed',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to upload profile picture',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getActivityIcon(type) {
        const icons = {
            'assessment': 'fas fa-brain',
            'concern': 'fas fa-comment-dots',
            'appointment': 'fas fa-calendar-check',
            'incident': 'fas fa-file-alt',
            'case': 'fas fa-folder-open',
            'session': 'fas fa-comments'
        };
        return icons[type] || 'fas fa-circle';
    }

    function getTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);

        if (seconds < 60) return 'Just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + ' hr ago';
        if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
        
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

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