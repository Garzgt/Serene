<?php
/**
 * Admin Profile Page
 * SERENE System - PamSU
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
    $stmt = $conn->prepare("
        SELECT 
            user_id,
            email,
            first_name,
            last_name,
            middle_name,
            contact_number,
            profile_picture,
            profile_picture_blob,
            status,
            email_verified,
            last_login,
            created_at
        FROM tbl_users 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch();

    if (!$admin) {
        echo '<div class="alert alert-danger">Profile not found</div>';
        exit;
    }

} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error loading profile</div>';
    exit;
}

// Format dates
$last_login = $admin['last_login'] ? date('F j, Y g:i A', strtotime($admin['last_login'])) : 'Never';
$created_at = date('F j, Y', strtotime($admin['created_at']));

// Profile picture source
$profile_pic = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="150" height="150" viewBox="0 0 150 150"><rect fill="#800000" width="150" height="150"/><text x="50%" y="50%" font-size="60" fill="white" text-anchor="middle" dy=".3em">' . strtoupper(substr($admin['first_name'], 0, 1)) . '</text></svg>');

if ($admin['profile_picture_blob']) {
    $profile_pic = 'data:image/jpeg;base64,' . base64_encode($admin['profile_picture_blob']);
} elseif ($admin['profile_picture']) {
    $profile_pic = '../' . $admin['profile_picture'];
}
?>

<div class="admin-profile-page">
    <!-- Page Header -->
    <div class="profile-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="page-title">
                        <i class="fas fa-user-shield me-2"></i>My Profile
                    </h4>
                    <p class="text-muted mb-0">Manage your account information and settings</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Content -->
    <div class="profile-content">
        <div class="container-fluid">
            <div class="row">
                
                <!-- Left Column - Profile Card -->
                <div class="col-lg-4 mb-4">
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h5><i class="fas fa-user me-2"></i>Profile Picture</h5>
                        </div>
                        <div class="profile-card-body text-center">
                            <div class="profile-picture-wrapper">
                                <img src="<?= $profile_pic ?>" alt="Profile" id="profilePreview" class="profile-img">
                                <div class="profile-picture-overlay">
                                    <label for="profilePictureInput" class="btn-change-picture">
                                        <i class="fas fa-camera"></i>
                                        <span>Change Photo</span>
                                    </label>
                                </div>
                            </div>
                            <input type="file" id="profilePictureInput" accept="image/*" style="display: none;">
                            
                            <div class="profile-info mt-3">
                                <h5 class="mb-1"><?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) ?></h5>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-shield-alt me-1"></i>Administrator
                                </p>
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle me-1"></i><?= ucfirst($admin['status']) ?>
                                </span>
                                <?php if ($admin['email_verified']): ?>
                                    <span class="badge badge-info">
                                        <i class="fas fa-check-circle me-1"></i>Verified
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="profile-stats mt-4">
                                <div class="stat-item">
                                    <i class="fas fa-clock text-primary"></i>
                                    <div class="stat-info">
                                        <span class="stat-label">Last Login</span>
                                        <span class="stat-value"><?= $last_login ?></span>
                                    </div>
                                </div>
                                <div class="stat-item">
                                    <i class="fas fa-calendar text-success"></i>
                                    <div class="stat-info">
                                        <span class="stat-label">Member Since</span>
                                        <span class="stat-value"><?= $created_at ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Forms -->
                <div class="col-lg-8">
                    
                    <!-- Personal Information Form -->
                    <div class="profile-card mb-4">
                        <div class="profile-card-header">
                            <h5><i class="fas fa-info-circle me-2"></i>Personal Information</h5>
                        </div>
                        <div class="profile-card-body">
                            <form id="updateProfileForm">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="firstName" name="first_name" 
                                               value="<?= htmlspecialchars($admin['first_name']) ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" id="middleName" name="middle_name" 
                                               value="<?= htmlspecialchars($admin['middle_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="lastName" name="last_name" 
                                               value="<?= htmlspecialchars($admin['last_name']) ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?= htmlspecialchars($admin['email']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Number</label>
                                        <input type="text" class="form-control" id="contactNumber" name="contact_number" 
                                               value="<?= htmlspecialchars($admin['contact_number'] ?? '') ?>"
                                               placeholder="09XXXXXXXXX">
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password Form -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
                        </div>
                        <div class="profile-card-body">
                            <form id="changePasswordForm">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Current Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="currentPassword" 
                                                   name="current_password" required>
                                            <button class="btn btn-outline-secondary toggle-password" type="button" 
                                                    data-target="currentPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="newPassword" 
                                                   name="new_password" required minlength="8">
                                            <button class="btn btn-outline-secondary toggle-password" type="button" 
                                                    data-target="newPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Minimum 8 characters</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirmPassword" 
                                                   name="confirm_password" required minlength="8">
                                            <button class="btn btn-outline-secondary toggle-password" type="button" 
                                                    data-target="confirmPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="password-strength" id="passwordStrength" style="display: none;">
                                    <div class="strength-bar">
                                        <div class="strength-bar-fill" id="strengthBar"></div>
                                    </div>
                                    <small class="strength-text" id="strengthText"></small>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Profile-specific CSS & JS -->
<link rel="stylesheet" href="style/profile.css">
<script src="script/profile.js"></script>