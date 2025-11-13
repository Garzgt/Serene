<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;
$counselor_id = $_SESSION['counselor_id'] ?? 0;
?>

<!-- Profile Container -->
<div class="counselor-profile-container">

    <!-- Profile Header Card -->
    <div class="profile-header-card">
        <div class="profile-cover"></div>
        <div class="profile-header-content">
            <div class="profile-picture-section">
                <div class="profile-picture-wrapper">
                    <img src="ajax/profile/get_profile_picture.php" alt="Profile Picture" id="profilePicture" class="profile-picture">
                    <div class="profile-picture-overlay">
                        <label for="profilePictureInput" class="change-picture-btn">
                            <i class="fas fa-camera"></i>
                        </label>
                        <input type="file" id="profilePictureInput" accept="image/*" style="display: none;">
                    </div>
                </div>
            </div>
            <div class="profile-header-info">
                <h3 id="profileName">Loading...</h3>
                <p class="profile-role"><i class="fas fa-user-md me-2"></i>Guidance Counselor</p>
                <p class="profile-employee-number" id="employeeNumber">Loading...</p>
            </div>
            <div class="profile-header-actions">
                <button class="btn btn-edit-profile" id="editProfileBtn">
                    <i class="fas fa-edit me-2"></i>Edit Profile
                </button>
            </div>
        </div>
    </div>

    <!-- Profile Content Grid -->
    <div class="profile-content-grid">

        <!-- Left Column - Profile Information -->
        <div class="profile-left-column">
            
            <!-- About Card -->
            <div class="profile-card">
                <div class="profile-card-header">
                    <h5><i class="fas fa-user me-2"></i>About</h5>
                </div>
                <div class="profile-card-body">
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-id-badge"></i></span>
                        <div class="info-content">
                            <span class="info-label">Full Name</span>
                            <span class="info-value" id="fullName">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-envelope"></i></span>
                        <div class="info-content">
                            <span class="info-label">Email Address</span>
                            <span class="info-value" id="email">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-phone"></i></span>
                        <div class="info-content">
                            <span class="info-label">Contact Number</span>
                            <span class="info-value" id="contactNumber">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-briefcase"></i></span>
                        <div class="info-content">
                            <span class="info-label">Position</span>
                            <span class="info-value" id="position">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-star"></i></span>
                        <div class="info-content">
                            <span class="info-label">Specialization</span>
                            <span class="info-value" id="specialization">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-map-marker-alt"></i></span>
                        <div class="info-content">
                            <span class="info-label">Office Location</span>
                            <span class="info-value" id="officeLocation">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Information Card -->
            <div class="profile-card">
                <div class="profile-card-header">
                    <h5><i class="fas fa-shield-alt me-2"></i>Account Information</h5>
                </div>
                <div class="profile-card-body">
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-key"></i></span>
                        <div class="info-content">
                            <span class="info-label">User ID</span>
                            <span class="info-value"><?= htmlspecialchars($user_id) ?></span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-id-card"></i></span>
                        <div class="info-content">
                            <span class="info-label">Counselor ID</span>
                            <span class="info-value"><?= htmlspecialchars($counselor_id) ?></span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-check-circle"></i></span>
                        <div class="info-content">
                            <span class="info-label">Account Status</span>
                            <span class="info-value"><span class="badge bg-success">Active</span></span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-calendar-plus"></i></span>
                        <div class="info-content">
                            <span class="info-label">Member Since</span>
                            <span class="info-value" id="memberSince">Loading...</span>
                        </div>
                    </div>
                    <div class="profile-info-row">
                        <span class="info-icon"><i class="fas fa-clock"></i></span>
                        <div class="info-content">
                            <span class="info-label">Last Login</span>
                            <span class="info-value" id="lastLogin">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column - Statistics & Activity -->
        <div class="profile-right-column">
            
            <!-- Statistics Card -->
            <div class="profile-card">
                <div class="profile-card-header">
                    <h5><i class="fas fa-chart-bar me-2"></i>My Statistics</h5>
                </div>
                <div class="profile-card-body">
                    <div class="stat-grid">
                        <div class="stat-item">
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-details">
                                <h4 id="statTotalStudents">0</h4>
                                <p>Total Students Helped</p>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon bg-success">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <div class="stat-details">
                                <h4 id="statActiveCases">0</h4>
                                <p>Active Cases</p>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon bg-info">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-details">
                                <h4 id="statAppointments">0</h4>
                                <p>Appointments This Month</p>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon bg-warning">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="stat-details">
                                <h4 id="statSessions">0</h4>
                                <p>Total Sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity Card -->
            <div class="profile-card">
                <div class="profile-card-header">
                    <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
                </div>
                <div class="profile-card-body">
                    <div class="activity-timeline" id="activityTimeline">
                        <div class="text-center py-3">
                            <div class="spinner-border spinner-border-sm text-maroon" role="status"></div>
                            <p class="text-muted small mt-2">Loading activities...</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editProfileForm">
                <div class="modal-body">
                    <div class="row">
                        <!-- First Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" id="editFirstName" required>
                        </div>

                        <!-- Last Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="editLastName" required>
                        </div>

                        <!-- Middle Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                            <input type="text" class="form-control" id="editMiddleName">
                        </div>

                        <!-- Contact Number -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Number</label>
                            <input type="text" class="form-control" id="editContactNumber">
                        </div>

                        <!-- Specialization -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Specialization</label>
                            <input type="text" class="form-control" id="editSpecialization">
                        </div>

                        <!-- Position -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Position</label>
                            <input type="text" class="form-control" id="editPosition">
                        </div>

                        <!-- Office Location -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Office Location</label>
                            <input type="text" class="form-control" id="editOfficeLocation">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-maroon">
                        <i class="fas fa-save me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>