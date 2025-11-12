<?php
/**
 * User Monitoring Page - Admin
 * SERENE System - PamSU Sto. Tomas
 */

require_once '../../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

// Get statistics
try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users");
    $total_users = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE status = 'active'");
    $active_users = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE status = 'inactive'");
    $inactive_users = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE status = 'suspended'");
    $suspended_users = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_students");
    $total_students = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_counselors");
    $total_counselors = $stmt->fetch()['total'];

    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE role = 'admin'");
    $total_admins = $stmt->fetch()['total'];

    // Get recently active users (logged in within 24 hours)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $recently_active = $stmt->fetch()['total'];

} catch (PDOException $e) {
    $total_users = 0;
    $active_users = 0;
    $inactive_users = 0;
    $suspended_users = 0;
    $total_students = 0;
    $total_counselors = 0;
    $total_admins = 0;
    $recently_active = 0;
}
?>

<!-- User Monitoring Content -->
<div class="um-container">

    <!-- Page Header -->
    <div class="um-header">
        <div>
            <h2><i class="fas fa-users me-2"></i>User Monitoring</h2>
            <p class="text-muted">Manage and monitor all system users</p>
        </div>
        <button class="btn-add-user" id="btnAddUser">
            <i class="fas fa-user-plus me-2"></i>Add New User
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="um-stats">
        <div class="stat-card-um stat-primary-um">
            <div class="stat-icon-um">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($total_users) ?></h3>
                <p>Total Users</p>
            </div>
        </div>

        <div class="stat-card-um stat-success-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($active_users) ?></h3>
                <p>Active</p>
            </div>
        </div>

        <div class="stat-card-um stat-warning-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-slash"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($inactive_users) ?></h3>
                <p>Inactive</p>
            </div>
        </div>

        <div class="stat-card-um stat-danger-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-lock"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($suspended_users) ?></h3>
                <p>Suspended</p>
            </div>
        </div>

        <div class="stat-card-um stat-info-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($total_students) ?></h3>
                <p>Students</p>
            </div>
        </div>

        <div class="stat-card-um stat-secondary-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-md"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($total_counselors) ?></h3>
                <p>Counselors</p>
            </div>
        </div>

        <div class="stat-card-um stat-maroon-um">
            <div class="stat-icon-um">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($total_admins) ?></h3>
                <p>Admins</p>
            </div>
        </div>

        <div class="stat-card-um stat-teal-um">
            <div class="stat-icon-um">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info-um">
                <h3><?= number_format($recently_active) ?></h3>
                <p>Active (24h)</p>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="um-filters">
        <div class="filter-group-um">
            <div class="search-box-um">
                <i class="fas fa-search"></i>
                <input type="text" id="searchUM" placeholder="Search name, email, or ID number...">
            </div>

            <select class="filter-select-um" id="filterRoleUM">
                <option value="">All Roles</option>
                <option value="student">Students</option>
                <option value="counselor">Counselors</option>
                <option value="admin">Admins</option>
            </select>

            <select class="filter-select-um" id="filterStatusUM">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="suspended">Suspended</option>
            </select>

            <button class="btn-reset-filter-um" id="btnResetFilterUM">
                <i class="fas fa-redo"></i> Reset
            </button>

            <button class="btn-export-um" id="btnExportUM">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Users Table -->
    <div class="um-table-container">
        <div class="table-responsive">
            <table class="um-table" id="umTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>ID Number</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="umTableBody">
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading users...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-container-um" id="paginationContainerUM">
            <!-- Pagination loaded via JS -->
        </div>
    </div>

</div>

<!-- Add/Edit User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">
                    <i class="fas fa-user-plus me-2"></i>Add New User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" id="userId" name="user_id">

                    <!-- Account Information -->
                    <div class="form-section-um">
                        <h6 class="section-title-um"><i class="fas fa-lock me-2"></i>Account Information</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="userEmail" name="email" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="password-input-group">
                                    <input type="password" class="form-control" id="userPassword" name="password">
                                    <button type="button" class="btn-show-password" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Leave blank to keep current password (edit mode)</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role <span class="text-danger">*</span></label>
                                <select class="form-select" id="userRole" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="student">Student</option>
                                    <option value="counselor">Counselor</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="userStatus" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Information -->
                    <div class="form-section-um">
                        <h6 class="section-title-um"><i class="fas fa-user me-2"></i>Personal Information</h6>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="firstName" name="first_name" required>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Middle Name</label>
                                <input type="text" class="form-control" id="middleName" name="middle_name">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lastName" name="last_name" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Number</label>
                                <input type="text" class="form-control" id="contactNumber" name="contact_number" placeholder="09123456789">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Verified</label>
                                <select class="form-select" id="emailVerified" name="email_verified">
                                    <option value="0">No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Role-Specific Information -->
                    <div class="form-section-um" id="roleSpecificSection" style="display: none;">
                        <h6 class="section-title-um"><i class="fas fa-id-card me-2"></i>Role-Specific Information</h6>

                        <!-- Student Fields -->
                        <div id="studentFields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Student Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="studentNumber" name="student_number" placeholder="2024-00123">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Course <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="studentCourse" name="course" placeholder="e.g., BSCS">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Year Level <span class="text-danger">*</span></label>
                                    <select class="form-select" id="yearLevel" name="year_level">
                                        <option value="">Select</option>
                                        <option value="1">1st Year</option>
                                        <option value="2">2nd Year</option>
                                        <option value="3">3rd Year</option>
                                        <option value="4">4th Year</option>
                                        <option value="5">5th Year</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Section <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="studentSection" name="section" placeholder="e.g., A">
                                </div>
                            </div>
                        </div>

                        <!-- Counselor Fields -->
                        <div id="counselorFields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Employee Number</label>
                                    <input type="text" class="form-control" id="employeeNumber" name="employee_number" placeholder="EMP-001">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Position</label>
                                    <input type="text" class="form-control" id="counselorPosition" name="position" placeholder="Guidance Counselor">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Specialization</label>
                                    <input type="text" class="form-control" id="specialization" name="specialization" placeholder="Mental Health">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">License Number</label>
                                    <input type="text" class="form-control" id="licenseNumber" name="license_number" placeholder="PRC-12345">
                                </div>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-maroon" id="btnSaveUser">
                    <i class="fas fa-save me-2"></i>Save User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View User Details Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user me-2"></i>User Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewUserContent">
                <!-- Content loaded via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-maroon" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-warning" id="btnResetPasswordView">
                    <i class="fas fa-key me-2"></i>Reset Password
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load User Monitoring CSS & JS -->
<link rel="stylesheet" href="style/user_monitoring.css">
<script src="script/user_monitoring.js"></script>