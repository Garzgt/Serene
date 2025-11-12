<?php
/**
 * Settings Page - Admin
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

$user_id = $_SESSION['user_id'];

// Get admin information
try {
    $stmt = $conn->prepare("SELECT * FROM tbl_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch();

} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error loading settings</div>';
    exit;
}
?>

<!-- Settings Content -->
<div class="settings-container">

    <!-- Page Header -->
    <div class="settings-header">
        <div>
            <h2><i class="fas fa-cog me-2"></i>Settings</h2>
            <p class="text-muted">Manage your account and system preferences</p>
        </div>
    </div>

    <!-- Settings Tabs -->
    <div class="settings-tabs">
        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="account-tab" data-bs-toggle="tab" data-bs-target="#account" type="button" role="tab">
                    <i class="fas fa-user me-2"></i>Account Settings
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                    <i class="fas fa-lock me-2"></i>Security
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="preferences-tab" data-bs-toggle="tab" data-bs-target="#preferences" type="button" role="tab">
                    <i class="fas fa-sliders-h me-2"></i>Preferences
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button" role="tab">
                    <i class="fas fa-cogs me-2"></i>System Info
                </button>
            </li>
        </ul>

        <div class="tab-content" id="settingsTabContent">
            
            <!-- Account Settings Tab -->
            <div class="tab-pane fade show active" id="account" role="tabpanel">
                <div class="settings-section">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-user-circle me-2"></i>Personal Information</h5>
                        <p class="text-muted">Update your personal details and contact information</p>
                    </div>

                    <form id="accountForm">
                        <input type="hidden" name="user_id" value="<?= $admin['user_id'] ?>">
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="first_name" value="<?= htmlspecialchars($admin['first_name']) ?>" required>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Middle Name</label>
                                <input type="text" class="form-control" name="middle_name" value="<?= htmlspecialchars($admin['middle_name'] ?? '') ?>">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="last_name" value="<?= htmlspecialchars($admin['last_name']) ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>
                                <small class="text-muted">This is your login email</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Number</label>
                                <input type="text" class="form-control" name="contact_number" value="<?= htmlspecialchars($admin['contact_number'] ?? '') ?>" placeholder="09123456789">
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-maroon" id="btnSaveAccount">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Security Tab -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="settings-section">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-shield-alt me-2"></i>Change Password</h5>
                        <p class="text-muted">Update your password to keep your account secure</p>
                    </div>

                    <form id="passwordForm">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Current Password <span class="text-danger">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                                    <button type="button" class="btn-toggle-password" data-target="currentPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">New Password <span class="text-danger">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="6">
                                    <button type="button" class="btn-toggle-password" data-target="newPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">At least 6 characters</small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                    <button type="button" class="btn-toggle-password" data-target="confirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="password-strength" id="passwordStrength" style="display: none;">
                            <div class="strength-label">Password Strength:</div>
                            <div class="strength-bar">
                                <div class="strength-fill"></div>
                            </div>
                            <div class="strength-text"></div>
                        </div>

                        <div class="text-end mt-3">
                            <button type="submit" class="btn btn-maroon" id="btnChangePassword">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Session Management -->
                <div class="settings-section mt-4">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-user-clock me-2"></i>Active Sessions</h5>
                        <p class="text-muted">Manage your login sessions</p>
                    </div>

                    <div class="session-info">
                        <div class="session-item">
                            <div class="session-icon">
                                <i class="fas fa-desktop"></i>
                            </div>
                            <div class="session-details">
                                <h6>Current Session</h6>
                                <p>Last Login: <?= $admin['last_login'] ? date('F j, Y g:i A', strtotime($admin['last_login'])) : 'Never' ?></p>
                            </div>
                            <div class="session-action">
                                <span class="badge bg-success">Active</span>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Security Tip:</strong> If you notice any suspicious activity, change your password immediately.
                    </div>
                </div>
            </div>

            <!-- Preferences Tab -->
            <div class="tab-pane fade" id="preferences" role="tabpanel">
                <div class="settings-section">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-bell me-2"></i>Notification Preferences</h5>
                        <p class="text-muted">Choose what notifications you want to receive</p>
                    </div>

                    <form id="preferencesForm">
                        <div class="preference-item">
                            <div class="preference-info">
                                <h6>Email Notifications</h6>
                                <p>Receive email alerts for important updates</p>
                            </div>
                            <div class="preference-toggle">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="emailNotif" checked>
                                    <label class="form-check-label" for="emailNotif"></label>
                                </div>
                            </div>
                        </div>

                        <div class="preference-item">
                            <div class="preference-info">
                                <h6>Critical Alerts</h6>
                                <p>Get notified about critical mental health cases</p>
                            </div>
                            <div class="preference-toggle">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="criticalAlerts" checked>
                                    <label class="form-check-label" for="criticalAlerts"></label>
                                </div>
                            </div>
                        </div>

                        <div class="preference-item">
                            <div class="preference-info">
                                <h6>New Submissions</h6>
                                <p>Notify when students submit new concerns or assessments</p>
                            </div>
                            <div class="preference-toggle">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="newSubmissions" checked>
                                    <label class="form-check-label" for="newSubmissions"></label>
                                </div>
                            </div>
                        </div>

                        <div class="preference-item">
                            <div class="preference-info">
                                <h6>Weekly Reports</h6>
                                <p>Receive weekly summary reports via email</p>
                            </div>
                            <div class="preference-toggle">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="weeklyReports">
                                    <label class="form-check-label" for="weeklyReports"></label>
                                </div>
                            </div>
                        </div>

                        <div class="text-end mt-3">
                            <button type="submit" class="btn btn-maroon" id="btnSavePreferences">
                                <i class="fas fa-save me-2"></i>Save Preferences
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Display Settings -->
                <div class="settings-section mt-4">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-desktop me-2"></i>Display Settings</h5>
                        <p class="text-muted">Customize your interface</p>
                    </div>

                    <div class="preference-item">
                        <div class="preference-info">
                            <h6>Items Per Page</h6>
                            <p>Number of items to display in tables</p>
                        </div>
                        <div class="preference-control">
                            <select class="form-select" id="itemsPerPage">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>

                    <div class="preference-item">
                        <div class="preference-info">
                            <h6>Date Format</h6>
                            <p>Choose your preferred date format</p>
                        </div>
                        <div class="preference-control">
                            <select class="form-select" id="dateFormat">
                                <option value="MM/DD/YYYY" selected>MM/DD/YYYY</option>
                                <option value="DD/MM/YYYY">DD/MM/YYYY</option>
                                <option value="YYYY-MM-DD">YYYY-MM-DD</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Info Tab -->
            <div class="tab-pane fade" id="system" role="tabpanel">
                <div class="settings-section">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-info-circle me-2"></i>System Information</h5>
                        <p class="text-muted">View system details and version information</p>
                    </div>

                    <div class="system-info-grid">
                        <div class="info-card">
                            <div class="info-label">System Name</div>
                            <div class="info-value">SERENE</div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Version</div>
                            <div class="info-value">1.0.0</div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Institution</div>
                            <div class="info-value">PamSU - Sto. Tomas Campus</div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Your Role</div>
                            <div class="info-value"><span class="badge bg-danger">Administrator</span></div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Account Status</div>
                            <div class="info-value"><span class="badge bg-success"><?= ucfirst($admin['status']) ?></span></div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Account Created</div>
                            <div class="info-value"><?= date('F j, Y', strtotime($admin['created_at'])) ?></div>
                        </div>
                    </div>
                </div>

                <!-- About Section -->
                <div class="settings-section mt-4">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-heart me-2"></i>About SERENE</h5>
                    </div>

                    <div class="about-content">
                        <p><strong>SERENE</strong> (Student and Employee Resource for Emotional Navigation and Empowerment) is a comprehensive web-based guidance counseling and mental health monitoring system designed specifically for Pamantasan ng Silangan University - Sto. Tomas Campus.</p>
                        
                        <p class="mt-3"><strong>Key Features:</strong></p>
                        <ul>
                            <li>Mental Health Assessment (PHQ-9 & GAD-7)</li>
                            <li>Student Concerns Management</li>
                            <li>Appointment Scheduling</li>
                            <li>Incident Reporting</li>
                            <li>Active Case Monitoring</li>
                            <li>User Management</li>
                            <li>Real-time Notifications</li>
                        </ul>

                        <p class="mt-3 text-muted">
                            <i class="fas fa-code me-2"></i>
                            Developed with HTML, CSS, JavaScript, Bootstrap, PHP & MySQL
                        </p>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="settings-section mt-4 danger-zone">
                    <div class="section-header-settings">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                        <p class="text-muted">Irreversible and destructive actions</p>
                    </div>

                    <div class="alert alert-danger">
                        <strong>Warning:</strong> These actions are permanent and cannot be undone.
                    </div>

                    <button class="btn btn-outline-danger" id="btnClearCache">
                        <i class="fas fa-broom me-2"></i>Clear System Cache
                    </button>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- Load Settings CSS & JS -->
<link rel="stylesheet" href="style/settings.css">
<script src="script/settings.js"></script>