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

<!-- Settings Container -->
<div class="counselor-settings-container">

    <!-- Page Header -->
    <div class="settings-page-header">
        <div class="header-content">
            <h3><i class="fas fa-cog me-2"></i>Settings & Preferences</h3>
            <p class="mb-0">Manage your account settings and preferences</p>
        </div>
    </div>

    <!-- Settings Grid -->
    <div class="settings-grid">

        <!-- Account Information Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h5><i class="fas fa-user-circle me-2"></i>Account Information</h5>
                <p class="text-muted mb-0">Update your personal and contact information</p>
            </div>
            <div class="settings-card-body">
                <form id="accountForm">
                    <div class="row">
                        <!-- First Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" placeholder="Enter first name" required>
                        </div>

                        <!-- Last Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" placeholder="Enter last name" required>
                        </div>

                        <!-- Middle Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                            <input type="text" class="form-control" id="middleName" placeholder="Enter middle name">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" placeholder="Enter email" required readonly>
                            <small class="text-muted">Contact admin to change email</small>
                        </div>

                        <!-- Contact Number -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Number</label>
                            <input type="text" class="form-control" id="contactNumber" placeholder="Enter contact number">
                        </div>

                        <!-- Employee Number -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Employee Number</label>
                            <input type="text" class="form-control" id="employeeNumber" readonly>
                        </div>

                        <!-- Specialization -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Specialization</label>
                            <input type="text" class="form-control" id="specialization" placeholder="Enter specialization">
                        </div>

                        <!-- Position -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Position</label>
                            <input type="text" class="form-control" id="position" placeholder="Enter position">
                        </div>

                        <!-- Office Location -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Office Location</label>
                            <input type="text" class="form-control" id="officeLocation" placeholder="Enter office location">
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-maroon">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
                <p class="text-muted mb-0">Update your password to keep your account secure</p>
            </div>
            <div class="settings-card-body">
                <form id="passwordForm">
                    <!-- Current Password -->
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="currentPassword" placeholder="Enter current password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="currentPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="newPassword" placeholder="Enter new password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="newPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength mt-2">
                            <div class="strength-bar"></div>
                        </div>
                        <small class="text-muted">Password must be at least 8 characters long</small>
                    </div>

                    <!-- Confirm New Password -->
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm new password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" class="mt-1"></div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-maroon">
                            <i class="fas fa-key me-1"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Preferences Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h5><i class="fas fa-sliders-h me-2"></i>Preferences</h5>
                <p class="text-muted mb-0">Customize your system preferences</p>
            </div>
            <div class="settings-card-body">
                <form id="preferencesForm">
                    <!-- Notification Preferences -->
                    <div class="preference-section">
                        <h6 class="preference-title">
                            <i class="fas fa-bell me-2"></i>Notification Preferences
                        </h6>
                        
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="emailNotifications">
                            <label class="form-check-label" for="emailNotifications">
                                Email Notifications
                                <small class="d-block text-muted">Receive notifications via email</small>
                            </label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="criticalAlerts">
                            <label class="form-check-label" for="criticalAlerts">
                                Critical Alerts
                                <small class="d-block text-muted">Get notified for critical cases immediately</small>
                            </label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="appointmentReminders">
                            <label class="form-check-label" for="appointmentReminders">
                                Appointment Reminders
                                <small class="d-block text-muted">Receive reminders for upcoming appointments</small>
                            </label>
                        </div>
                    </div>

                    <!-- Display Preferences -->
                    <div class="preference-section">
                        <h6 class="preference-title">
                            <i class="fas fa-desktop me-2"></i>Display Preferences
                        </h6>

                        <div class="mb-3">
                            <label class="form-label">Items Per Page</label>
                            <select class="form-select" id="itemsPerPage">
                                <option value="10">10 items</option>
                                <option value="25">25 items</option>
                                <option value="50">50 items</option>
                                <option value="100">100 items</option>
                            </select>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="compactView">
                            <label class="form-check-label" for="compactView">
                                Compact View
                                <small class="d-block text-muted">Use compact layout for tables</small>
                            </label>
                        </div>
                    </div>

                    <!-- Session Preferences -->
                    <div class="preference-section">
                        <h6 class="preference-title">
                            <i class="fas fa-clock me-2"></i>Session Preferences
                        </h6>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">
                                Remember Me
                                <small class="d-block text-muted">Stay logged in for 30 days</small>
                            </label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Auto-refresh Interval</label>
                            <select class="form-select" id="autoRefresh">
                                <option value="30">30 seconds</option>
                                <option value="60">1 minute</option>
                                <option value="120">2 minutes</option>
                                <option value="300">5 minutes</option>
                                <option value="0">Disabled</option>
                            </select>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-maroon">
                            <i class="fas fa-save me-1"></i> Save Preferences
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Session Information Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h5><i class="fas fa-info-circle me-2"></i>Session Information</h5>
                <p class="text-muted mb-0">Your current session details</p>
            </div>
            <div class="settings-card-body">
                <div class="info-row">
                    <span class="info-label">Account Status:</span>
                    <span class="badge bg-success">Active</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Role:</span>
                    <span class="badge bg-primary">Counselor</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Login:</span>
                    <span id="lastLogin">Loading...</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Account Created:</span>
                    <span id="accountCreated">Loading...</span>
                </div>
                <div class="info-row">
                    <span class="info-label">User ID:</span>
                    <span><?= htmlspecialchars($user_id) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Counselor ID:</span>
                    <span><?= htmlspecialchars($counselor_id) ?></span>
                </div>
            </div>
        </div>

    </div>

</div>