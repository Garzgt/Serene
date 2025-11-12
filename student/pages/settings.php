<?php
/**
 * Settings Page - Student Module
 * SERENE System - PamSU
 */

require_once '../../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'];

// Get student information
try {
    $stmt = $conn->prepare("
        SELECT 
            u.user_id,
            u.email,
            u.first_name,
            u.last_name,
            u.middle_name,
            u.contact_number,
            u.profile_picture,
            u.created_at,
            u.last_login,
            s.student_id,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            s.date_of_birth,
            s.gender,
            s.address,
            s.city,
            s.province,
            s.zip_code,
            s.emergency_contact_name,
            s.emergency_contact_number,
            s.emergency_contact_relationship,
            s.parent_guardian_name,
            s.parent_guardian_contact
        FROM tbl_users u
        INNER JOIN tbl_students s ON u.user_id = s.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        echo '<div class="alert alert-danger m-4">Student record not found</div>';
        exit;
    }

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<!-- Settings CSS -->
<link rel="stylesheet" href="style/settings.css">

<!-- Settings Content -->
<div class="ss-container">
    
    <!-- Header Card -->
    <div class="ss-header-card">
        <div class="ss-header-content">
            <h4><i class="fas fa-cog"></i> Settings</h4>
            <p>Manage your account and preferences</p>
        </div>
    </div>

    <!-- Settings Tabs -->
    <div class="ss-tabs-card">
        <button class="ss-tab-btn active" data-tab="account">
            <i class="fas fa-user-circle"></i> Account Info
        </button>
        <button class="ss-tab-btn" data-tab="profile">
            <i class="fas fa-id-card"></i> Profile Settings
        </button>
        <button class="ss-tab-btn" data-tab="password">
            <i class="fas fa-lock"></i> Change Password
        </button>
        <button class="ss-tab-btn" data-tab="preferences">
            <i class="fas fa-sliders-h"></i> Preferences
        </button>
    </div>

    <!-- Tab Content -->
    <div class="ss-content-wrapper">
        
        <!-- Account Info Tab -->
        <div class="ss-tab-content active" id="accountTab">
            <div class="ss-section-card">
                <div class="ss-section-header">
                    <h5><i class="fas fa-user-circle"></i> Account Information</h5>
                    <span class="ss-badge-info">Read Only</span>
                </div>
                <div class="ss-section-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Student Number</label>
                                <div class="ss-info-value"><?= htmlspecialchars($student['student_number']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Email Address</label>
                                <div class="ss-info-value"><?= htmlspecialchars($student['email']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Full Name</label>
                                <div class="ss-info-value">
                                    <?= htmlspecialchars($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Course & Year</label>
                                <div class="ss-info-value">
                                    <?= htmlspecialchars($student['course'] . ' - Year ' . $student['year_level'] . ' Section ' . $student['section']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Account Created</label>
                                <div class="ss-info-value"><?= date('F d, Y', strtotime($student['created_at'])) ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="ss-info-group">
                                <label class="ss-info-label">Last Login</label>
                                <div class="ss-info-value">
                                    <?= $student['last_login'] ? date('F d, Y h:i A', strtotime($student['last_login'])) : 'Never' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Settings Tab -->
        <div class="ss-tab-content" id="profileTab">
            <form id="profileForm">
                <div class="ss-section-card">
                    <div class="ss-section-header">
                        <h5><i class="fas fa-user-edit"></i> Personal Information</h5>
                    </div>
                    <div class="ss-section-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="ss-form-label">Contact Number</label>
                                <input type="text" class="ss-form-input" id="contactNumber" name="contact_number" 
                                       value="<?= htmlspecialchars($student['contact_number'] ?? '') ?>" 
                                       placeholder="09XX XXX XXXX">
                            </div>
                            <div class="col-md-6">
                                <label class="ss-form-label">Date of Birth</label>
                                <input type="date" class="ss-form-input" id="dateOfBirth" name="date_of_birth" 
                                       value="<?= htmlspecialchars($student['date_of_birth'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="ss-form-label">Gender</label>
                                <select class="ss-form-input" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?= ($student['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= ($student['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= ($student['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                                    <option value="Prefer not to say" <?= ($student['gender'] ?? '') === 'Prefer not to say' ? 'selected' : '' ?>>Prefer not to say</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="ss-form-label">Address</label>
                                <input type="text" class="ss-form-input" id="address" name="address" 
                                       value="<?= htmlspecialchars($student['address'] ?? '') ?>" 
                                       placeholder="Street, Barangay">
                            </div>
                            <div class="col-md-4">
                                <label class="ss-form-label">City/Municipality</label>
                                <input type="text" class="ss-form-input" id="city" name="city" 
                                       value="<?= htmlspecialchars($student['city'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="ss-form-label">Province</label>
                                <input type="text" class="ss-form-input" id="province" name="province" 
                                       value="<?= htmlspecialchars($student['province'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="ss-form-label">Zip Code</label>
                                <input type="text" class="ss-form-input" id="zipCode" name="zip_code" 
                                       value="<?= htmlspecialchars($student['zip_code'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ss-section-card">
                    <div class="ss-section-header">
                        <h5><i class="fas fa-phone-alt"></i> Emergency Contact</h5>
                    </div>
                    <div class="ss-section-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="ss-form-label">Emergency Contact Name</label>
                                <input type="text" class="ss-form-input" id="emergencyName" name="emergency_contact_name" 
                                       value="<?= htmlspecialchars($student['emergency_contact_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="ss-form-label">Emergency Contact Number</label>
                                <input type="text" class="ss-form-input" id="emergencyNumber" name="emergency_contact_number" 
                                       value="<?= htmlspecialchars($student['emergency_contact_number'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="ss-form-label">Relationship</label>
                                <input type="text" class="ss-form-input" id="emergencyRelationship" name="emergency_contact_relationship" 
                                       value="<?= htmlspecialchars($student['emergency_contact_relationship'] ?? '') ?>" 
                                       placeholder="e.g., Mother, Father, Guardian">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ss-section-card">
                    <div class="ss-section-header">
                        <h5><i class="fas fa-users"></i> Parent/Guardian Information</h5>
                    </div>
                    <div class="ss-section-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="ss-form-label">Parent/Guardian Name</label>
                                <input type="text" class="ss-form-input" id="parentName" name="parent_guardian_name" 
                                       value="<?= htmlspecialchars($student['parent_guardian_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="ss-form-label">Parent/Guardian Contact</label>
                                <input type="text" class="ss-form-input" id="parentContact" name="parent_guardian_contact" 
                                       value="<?= htmlspecialchars($student['parent_guardian_contact'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ss-action-buttons">
                    <button type="submit" class="ss-btn-primary">
                        <i class="fas fa-save"></i> Save Profile Changes
                    </button>
                    <button type="button" class="ss-btn-secondary" id="resetProfileBtn">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Change Password Tab -->
        <div class="ss-tab-content" id="passwordTab">
            <form id="passwordForm">
                <div class="ss-section-card">
                    <div class="ss-section-header">
                        <h5><i class="fas fa-key"></i> Change Your Password</h5>
                    </div>
                    <div class="ss-section-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Password Requirements:</strong>
                            <ul class="mb-0 mt-2">
                                <li>At least 8 characters long</li>
                                <li>Mix of uppercase and lowercase letters recommended</li>
                                <li>Include numbers and special characters for better security</li>
                            </ul>
                        </div>
                        
                        <div class="row g-3 mt-3">
                            <div class="col-md-12">
                                <label class="ss-form-label">Current Password</label>
                                <div class="ss-password-wrapper">
                                    <input type="password" class="ss-form-input" id="currentPassword" name="current_password" required>
                                    <button type="button" class="ss-password-toggle" data-target="currentPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="ss-form-label">New Password</label>
                                <div class="ss-password-wrapper">
                                    <input type="password" class="ss-form-input" id="newPassword" name="new_password" required>
                                    <button type="button" class="ss-password-toggle" data-target="newPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="ss-form-label">Confirm New Password</label>
                                <div class="ss-password-wrapper">
                                    <input type="password" class="ss-form-input" id="confirmPassword" name="confirm_password" required>
                                    <button type="button" class="ss-password-toggle" data-target="confirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ss-action-buttons">
                    <button type="submit" class="ss-btn-primary">
                        <i class="fas fa-lock"></i> Change Password
                    </button>
                    <button type="button" class="ss-btn-secondary" id="resetPasswordBtn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Preferences Tab -->
        <div class="ss-tab-content" id="preferencesTab">
            <div class="ss-section-card">
                <div class="ss-section-header">
                    <h5><i class="fas fa-bell"></i> Notification Preferences</h5>
                </div>
                <div class="ss-section-body">
                    <div class="ss-preference-item">
                        <div class="ss-preference-info">
                            <strong>Appointment Notifications</strong>
                            <p>Receive notifications about appointment updates</p>
                        </div>
                        <label class="ss-switch">
                            <input type="checkbox" id="notifAppointments" checked>
                            <span class="ss-slider"></span>
                        </label>
                    </div>
                    
                    <div class="ss-preference-item">
                        <div class="ss-preference-info">
                            <strong>Concern Updates</strong>
                            <p>Get notified when your concerns are reviewed</p>
                        </div>
                        <label class="ss-switch">
                            <input type="checkbox" id="notifConcerns" checked>
                            <span class="ss-slider"></span>
                        </label>
                    </div>
                    
                    <div class="ss-preference-item">
                        <div class="ss-preference-info">
                            <strong>Mental Health Reminders</strong>
                            <p>Receive reminders for mental health check-ins</p>
                        </div>
                        <label class="ss-switch">
                            <input type="checkbox" id="notifMentalHealth" checked>
                            <span class="ss-slider"></span>
                        </label>
                    </div>
                    
                    <div class="ss-preference-item">
                        <div class="ss-preference-info">
                            <strong>System Announcements</strong>
                            <p>Receive important system-wide announcements</p>
                        </div>
                        <label class="ss-switch">
                            <input type="checkbox" id="notifAnnouncements" checked>
                            <span class="ss-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="ss-action-buttons">
                <button type="button" class="ss-btn-primary" id="savePreferencesBtn">
                    <i class="fas fa-save"></i> Save Preferences
                </button>
            </div>
        </div>

    </div>

</div>