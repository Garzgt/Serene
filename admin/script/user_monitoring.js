/**
 * User Monitoring JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('👥 User Monitoring Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        role: '',
        status: ''
    };
    let currentEditUserId = null;

    // ============================================
    // LOAD USERS ON PAGE LOAD
    // ============================================
    loadUsers();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchUM').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchUM').val();
            currentPage = 1;
            loadUsers();
        }, 500);
    });

    $('#filterRoleUM, #filterStatusUM').on('change', function() {
        currentFilters.role = $('#filterRoleUM').val();
        currentFilters.status = $('#filterStatusUM').val();
        currentPage = 1;
        loadUsers();
    });

    // Reset Filters
    $('#btnResetFilterUM').on('click', function() {
        $('#searchUM').val('');
        $('#filterRoleUM').val('');
        $('#filterStatusUM').val('');
        currentFilters = { search: '', role: '', status: '' };
        currentPage = 1;
        loadUsers();
    });

    // ============================================
    // LOAD USERS FUNCTION
    // ============================================
    function loadUsers() {
        $.ajax({
            url: 'ajax/user_monitoring/get_users.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                role: currentFilters.role,
                status: currentFilters.status
            },
            dataType: 'json',
            beforeSend: function() {
                $('#umTableBody').html(`
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status"></div>
                            <p class="mt-2 text-muted">Loading...</p>
                        </td>
                    </tr>
                `);
            },
            success: function(response) {
                if (response.success) {
                    displayUsers(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load users. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY USERS IN TABLE
    // ============================================
    function displayUsers(users, pagination) {
        let html = '';

        if (users.length === 0) {
            html = `
                <tr>
                    <td colspan="9">
                        <div class="empty-state-um">
                            <i class="fas fa-users"></i>
                            <p>No users found</p>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            users.forEach(user => {
                const roleClass = user.role.toLowerCase();
                const statusClass = user.status.toLowerCase();
                const initials = (user.first_name.charAt(0) + user.last_name.charAt(0)).toUpperCase();
                const isRecent = user.is_recent_login ? 'recent' : '';
                const idNumber = user.student_number || user.employee_number || 'N/A';

                html += `
                    <tr>
                        <td>#${user.user_id}</td>
                        <td>
                            <div class="user-info-um">
                                <div class="user-avatar-um">${initials}</div>
                                <span class="user-name-um">${user.first_name} ${user.last_name}</span>
                            </div>
                        </td>
                        <td>${user.email}</td>
                        <td>
                            <span class="role-badge-um role-${roleClass}">
                                ${user.role.charAt(0).toUpperCase() + user.role.slice(1)}
                            </span>
                        </td>
                        <td>${idNumber}</td>
                        <td>${user.contact_number || 'N/A'}</td>
                        <td>
                            <span class="status-badge-um status-${statusClass}">
                                ${user.status.charAt(0).toUpperCase() + user.status.slice(1)}
                            </span>
                        </td>
                        <td>
                            <span class="last-login-um ${isRecent}">
                                ${user.last_login_formatted || 'Never'}
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons-um">
                                <button class="btn-action-um btn-view-um" onclick="viewUser(${user.user_id})">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-action-um btn-edit-um" onclick="editUser(${user.user_id})">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-action-um btn-toggle-um ${user.status === 'active' ? 'active' : ''}" 
                                        onclick="toggleUserStatus(${user.user_id}, '${user.status}')">
                                    <i class="fas fa-power-off"></i>
                                </button>
                                <button class="btn-action-um btn-reset-um" onclick="resetPassword(${user.user_id})">
                                    <i class="fas fa-key"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        $('#umTableBody').html(html);
        displayPagination(pagination);
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info-um">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} entries
            </div>
            <div class="pagination-buttons-um">
                <button class="pagination-btn-um" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePageUM(${pagination.current_page - 1})">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
        `;

        for (let i = 1; i <= pagination.total_pages; i++) {
            if (
                i === 1 || 
                i === pagination.total_pages || 
                (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)
            ) {
                html += `
                    <button class="pagination-btn-um ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePageUM(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn-um" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn-um" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePageUM(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainerUM').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePageUM = function(page) {
        currentPage = page;
        loadUsers();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // ADD NEW USER
    // ============================================
    $('#btnAddUser').on('click', function() {
        resetUserForm();
        currentEditUserId = null;
        $('#userModalTitle').html('<i class="fas fa-user-plus me-2"></i>Add New User');
        $('#userPassword').attr('required', true);
        $('#userPassword').parent().find('small').hide();
        $('#userModal').modal('show');
    });

    // ============================================
    // ROLE CHANGE HANDLER
    // ============================================
    $('#userRole').on('change', function() {
        const role = $(this).val();
        
        // Hide all role-specific fields first
        $('#roleSpecificSection').hide();
        $('#studentFields').hide();
        $('#counselorFields').hide();
        
        // Clear required attributes
        $('#studentNumber, #studentCourse, #yearLevel, #studentSection').prop('required', false);
        
        if (role === 'student') {
            $('#roleSpecificSection').show();
            $('#studentFields').show();
            $('#studentNumber, #studentCourse, #yearLevel, #studentSection').prop('required', true);
        } else if (role === 'counselor') {
            $('#roleSpecificSection').show();
            $('#counselorFields').show();
        }
    });

    // ============================================
    // PASSWORD TOGGLE
    // ============================================
    $('#togglePassword').on('click', function() {
        const passwordInput = $('#userPassword');
        const icon = $(this).find('i');
        
        if (passwordInput.attr('type') === 'password') {
            passwordInput.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            passwordInput.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ============================================
    // SAVE USER
    // ============================================
    $('#btnSaveUser').on('click', function() {
        if (!$('#userForm')[0].checkValidity()) {
            $('#userForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#userForm')[0]);
        const url = currentEditUserId ? 'ajax/user_monitoring/update_user.php' : 'ajax/user_monitoring/create_user.php';

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveUser').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#userModal').modal('hide');
                    loadUsers();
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
                    text: 'Failed to save user. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveUser').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save User');
            }
        });
    });

    // ============================================
    // VIEW USER
    // ============================================
    window.viewUser = function(userId) {
        $.ajax({
            url: 'ajax/user_monitoring/get_user.php',
            method: 'GET',
            data: { user_id: userId },
            dataType: 'json',
            beforeSend: function() {
                $('#viewUserContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
                $('#viewUserModal').modal('show');
            },
            success: function(response) {
                if (response.success) {
                    displayUserDetails(response.data);
                } else {
                    $('#viewUserContent').html('<div class="alert alert-danger">Failed to load user details</div>');
                }
            },
            error: function() {
                $('#viewUserContent').html('<div class="alert alert-danger">Error loading user details</div>');
            }
        });
    };

    // ============================================
    // DISPLAY USER DETAILS
    // ============================================
    function displayUserDetails(user) {
        const roleClass = user.role.toLowerCase();
        const statusClass = user.status.toLowerCase();
        const initials = (user.first_name.charAt(0) + user.last_name.charAt(0)).toUpperCase();
        
        let html = `
            <div class="user-avatar-large-um">${initials}</div>
            
            <div class="user-detail-section-um">
                <h6><i class="fas fa-user me-2"></i>Personal Information</h6>
                <div class="detail-row-um">
                    <span class="detail-label-um">Full Name:</span>
                    <span class="detail-value-um">${user.first_name} ${user.middle_name || ''} ${user.last_name}</span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Email:</span>
                    <span class="detail-value-um">${user.email} ${user.email_verified ? '<i class="fas fa-check-circle text-success"></i>' : ''}</span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Contact Number:</span>
                    <span class="detail-value-um">${user.contact_number || 'N/A'}</span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Role:</span>
                    <span class="detail-value-um">
                        <span class="role-badge-um role-${roleClass}">${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</span>
                    </span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Status:</span>
                    <span class="detail-value-um">
                        <span class="status-badge-um status-${statusClass}">${user.status.charAt(0).toUpperCase() + user.status.slice(1)}</span>
                    </span>
                </div>
            </div>
        `;

        // Role-specific information
        if (user.role === 'student' && user.student_info) {
            html += `
                <div class="user-detail-section-um">
                    <h6><i class="fas fa-user-graduate me-2"></i>Student Information</h6>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Student Number:</span>
                        <span class="detail-value-um">${user.student_info.student_number}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Course:</span>
                        <span class="detail-value-um">${user.student_info.course}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Year & Section:</span>
                        <span class="detail-value-um">${user.student_info.year_level}-${user.student_info.section}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Enrollment Status:</span>
                        <span class="detail-value-um">${user.student_info.enrollment_status}</span>
                    </div>
                </div>
            `;
        } else if (user.role === 'counselor' && user.counselor_info) {
            html += `
                <div class="user-detail-section-um">
                    <h6><i class="fas fa-user-md me-2"></i>Counselor Information</h6>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Employee Number:</span>
                        <span class="detail-value-um">${user.counselor_info.employee_number || 'N/A'}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Position:</span>
                        <span class="detail-value-um">${user.counselor_info.position || 'N/A'}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">Specialization:</span>
                        <span class="detail-value-um">${user.counselor_info.specialization || 'N/A'}</span>
                    </div>
                    <div class="detail-row-um">
                        <span class="detail-label-um">License Number:</span>
                        <span class="detail-value-um">${user.counselor_info.license_number || 'N/A'}</span>
                    </div>
                </div>
            `;
        }

        html += `
            <div class="user-detail-section-um">
                <h6><i class="fas fa-clock me-2"></i>Activity Information</h6>
                <div class="detail-row-um">
                    <span class="detail-label-um">Last Login:</span>
                    <span class="detail-value-um">${user.last_login_formatted || 'Never'}</span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Account Created:</span>
                    <span class="detail-value-um">${user.created_at_formatted}</span>
                </div>
                <div class="detail-row-um">
                    <span class="detail-label-um">Last Updated:</span>
                    <span class="detail-value-um">${user.updated_at_formatted}</span>
                </div>
            </div>
        `;

        $('#viewUserContent').html(html);
    }

    // ============================================
    // EDIT USER
    // ============================================
    window.editUser = function(userId) {
        currentEditUserId = userId;
        
        $.ajax({
            url: 'ajax/user_monitoring/get_user.php',
            method: 'GET',
            data: { user_id: userId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    populateEditForm(response.data);
                    $('#userModalTitle').html('<i class="fas fa-edit me-2"></i>Edit User');
                    $('#userPassword').removeAttr('required');
                    $('#userPassword').parent().find('small').show();
                    $('#userModal').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load user data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    function populateEditForm(user) {
        $('#userId').val(user.user_id);
        $('#userEmail').val(user.email);
        $('#userRole').val(user.role);
        $('#userStatus').val(user.status);
        $('#firstName').val(user.first_name);
        $('#middleName').val(user.middle_name);
        $('#lastName').val(user.last_name);
        $('#contactNumber').val(user.contact_number);
        $('#emailVerified').val(user.email_verified ? '1' : '0');
        
        // Trigger role change to show appropriate fields
        $('#userRole').trigger('change');
        
        // Populate role-specific fields
        if (user.role === 'student' && user.student_info) {
            $('#studentNumber').val(user.student_info.student_number);
            $('#studentCourse').val(user.student_info.course);
            $('#yearLevel').val(user.student_info.year_level);
            $('#studentSection').val(user.student_info.section);
        } else if (user.role === 'counselor' && user.counselor_info) {
            $('#employeeNumber').val(user.counselor_info.employee_number);
            $('#counselorPosition').val(user.counselor_info.position);
            $('#specialization').val(user.counselor_info.specialization);
            $('#licenseNumber').val(user.counselor_info.license_number);
        }
    }

    // ============================================
    // TOGGLE USER STATUS
    // ============================================
    window.toggleUserStatus = function(userId, currentStatus) {
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
        const action = currentStatus === 'active' ? 'deactivate' : 'activate';
        
        Swal.fire({
            title: 'Are you sure?',
            text: `Do you want to ${action} this user?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: `Yes, ${action} it!`
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/user_monitoring/toggle_status.php',
                    method: 'POST',
                    data: { 
                        user_id: userId,
                        status: newStatus
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadUsers();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    }
                });
            }
        });
    };

    // ============================================
    // RESET PASSWORD
    // ============================================
    window.resetPassword = function(userId) {
        Swal.fire({
            title: 'Reset Password',
            text: 'Enter new password for this user:',
            input: 'password',
            inputPlaceholder: 'Enter new password',
            inputAttributes: {
                minlength: 6,
                autocapitalize: 'off'
            },
            showCancelButton: true,
            confirmButtonText: 'Reset Password',
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            showLoaderOnConfirm: true,
            preConfirm: (password) => {
                if (!password || password.length < 6) {
                    Swal.showValidationMessage('Password must be at least 6 characters');
                    return false;
                }
                return password;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/user_monitoring/reset_password.php',
                    method: 'POST',
                    data: { 
                        user_id: userId,
                        password: result.value
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Password Reset!',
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
                    }
                });
            }
        });
    };

    // Reset password from view modal
    $('#btnResetPasswordView').on('click', function() {
        const userId = currentEditUserId;
        if (userId) {
            $('#viewUserModal').modal('hide');
            resetPassword(userId);
        }
    });

    // ============================================
    // EXPORT USERS
    // ============================================
    $('#btnExportUM').on('click', function() {
        window.location.href = 'ajax/user_monitoring/export_users.php?' + $.param(currentFilters);
    });

    // ============================================
    // RESET FORM
    // ============================================
    function resetUserForm() {
        $('#userForm')[0].reset();
        $('#userId').val('');
        $('#roleSpecificSection').hide();
        $('#studentFields').hide();
        $('#counselorFields').hide();
        $('#userPassword').attr('type', 'password');
        $('#togglePassword').find('i').removeClass('fa-eye-slash').addClass('fa-eye');
    }

    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#umTableBody').html(`
            <tr>
                <td colspan="9">
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </div>
                </td>
            </tr>
        `);
    }

    console.log('✅ User Monitoring script initialized');
});