<?php
/**
 * Profile Page - Student Module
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

// Get student profile information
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
            u.profile_picture_blob,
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
            s.parent_guardian_contact,
            s.enrollment_status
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
    
    // Get profile picture
    $profilePicture = 'default-avatar.png';
    if ($student['profile_picture_blob']) {
        $profilePicture = 'data:image/jpeg;base64,' . base64_encode($student['profile_picture_blob']);
    } elseif ($student['profile_picture']) {
        $profilePicture = $student['profile_picture'];
    }

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<!-- Profile CSS -->
<link rel="stylesheet" href="style/profile.css">

<!-- Profile Content -->
<div class="sp-container">
    
    <!-- Header Card -->
    <div class="sp-header-card">
        <div class="sp-header-content">
            <h4><i class="fas fa-user"></i> My Profile</h4>
            <p>View and manage your personal information</p>
        </div>
    </div>

    <!-- Profile Content Grid -->
    <div class="row g-4">
        
        <!-- Left Column - Profile Picture & Quick Info -->
        <div class="col-lg-4">
            
            <!-- Profile Picture Card -->
            <div class="sp-picture-card">
                <div class="sp-picture-wrapper">
                    <img src="<?= $profilePicture ?>" alt="Profile Picture" id="profilePicturePreview" class="sp-picture-img">
                    <div class="sp-picture-overlay">
                        <button type="button" class="sp-picture-upload-btn" id="uploadPictureBtn">
                            <i class="fas fa-camera"></i>
                            <span>Change Photo</span>
                        </button>
                    </div>
                </div>
                <input type="file" id="profilePictureInput" accept="image/*" style="display: none;">
                
                <div class="sp-picture-info">
                    <h5><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h5>
                    <p class="sp-student-number"><?= htmlspecialchars($student['student_number']) ?></p>
                    <p class="sp-course"><?= htmlspecialchars($student['course']) ?></p>
                    <span class="sp-badge sp-badge-success"><?= htmlspecialchars($student['enrollment_status']) ?></span>
                </div>
            </div>

            <!-- Quick Info Card -->
            <div class="sp-info-card">
                <div class="sp-info-header">
                    <h6><i class="fas fa-info-circle"></i> Quick Information</h6>
                </div>
                <div class="sp-info-body">
                    <div class="sp-info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <small>Email</small>
                            <p><?= htmlspecialchars($student['email']) ?></p>
                        </div>
                    </div>
                    <div class="sp-info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <small>Contact</small>
                            <p><?= htmlspecialchars($student['contact_number'] ?? 'Not set') ?></p>
                        </div>
                    </div>
                    <div class="sp-info-item">
                        <i class="fas fa-graduation-cap"></i>
                        <div>
                            <small>Year & Section</small>
                            <p>Year <?= htmlspecialchars($student['year_level']) ?> - Section <?= htmlspecialchars($student['section']) ?></p>
                        </div>
                    </div>
                    <div class="sp-info-item">
                        <i class="fas fa-calendar"></i>
                        <div>
                            <small>Member Since</small>
                            <p><?= date('F Y', strtotime($student['created_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>

        <!-- Right Column - Editable Profile Information -->
        <div class="col-lg-8">
            
            <form id="profileForm">
                
                <!-- Personal Information -->
                <div class="sp-section-card">
                    <div class="sp-section-header">
                        <h5><i class="fas fa-user-edit"></i> Personal Information</h5>
                        <span class="sp-badge-editable">Editable</span>
                    </div>
                    <div class="sp-section-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="sp-form-label">First Name</label>
                                <input type="text" class="sp-form-input" name="first_name" 
                                       value="<?= htmlspecialchars($student['first_name']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="sp-form-label">Middle Name</label>
                                <input type="text" class="sp-form-input" name="middle_name" 
                                       value="<?= htmlspecialchars($student['middle_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="sp-form-label">Last Name</label>
                                <input type="text" class="sp-form-input" name="last_name" 
                                       value="<?= htmlspecialchars($student['last_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Date of Birth</label>
                                <input type="date" class="sp-form-input" name="date_of_birth" 
                                       value="<?= htmlspecialchars($student['date_of_birth'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Gender</label>
                                <select class="sp-form-input" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?= ($student['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= ($student['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= ($student['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                                    <option value="Prefer not to say" <?= ($student['gender'] ?? '') === 'Prefer not to say' ? 'selected' : '' ?>>Prefer not to say</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Contact Number</label>
                                <input type="text" class="sp-form-input" name="contact_number" 
                                       value="<?= htmlspecialchars($student['contact_number'] ?? '') ?>" 
                                       placeholder="09XX XXX XXXX">
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Email Address</label>
                                <input type="email" class="sp-form-input" 
                                       value="<?= htmlspecialchars($student['email']) ?>" disabled>
                                <small class="sp-form-text">Email cannot be changed</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="sp-section-card">
                    <div class="sp-section-header">
                        <h5><i class="fas fa-map-marker-alt"></i> Address Information</h5>
                    </div>
                    <div class="sp-section-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="sp-form-label">Street Address</label>
                                <input type="text" class="sp-form-input" name="address" 
                                       value="<?= htmlspecialchars($student['address'] ?? '') ?>" 
                                       placeholder="House No., Street, Barangay">
                            </div>
                            <div class="col-md-4">
                                <label class="sp-form-label">City/Municipality</label>
                                <input type="text" class="sp-form-input" name="city" 
                                       value="<?= htmlspecialchars($student['city'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="sp-form-label">Province</label>
                                <input type="text" class="sp-form-input" name="province" 
                                       value="<?= htmlspecialchars($student['province'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="sp-form-label">Zip Code</label>
                                <input type="text" class="sp-form-input" name="zip_code" 
                                       value="<?= htmlspecialchars($student['zip_code'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Emergency Contact -->
                <div class="sp-section-card">
                    <div class="sp-section-header">
                        <h5><i class="fas fa-phone-alt"></i> Emergency Contact</h5>
                    </div>
                    <div class="sp-section-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="sp-form-label">Contact Person Name</label>
                                <input type="text" class="sp-form-input" name="emergency_contact_name" 
                                       value="<?= htmlspecialchars($student['emergency_contact_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Contact Number</label>
                                <input type="text" class="sp-form-input" name="emergency_contact_number" 
                                       value="<?= htmlspecialchars($student['emergency_contact_number'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Relationship</label>
                                <input type="text" class="sp-form-input" name="emergency_contact_relationship" 
                                       value="<?= htmlspecialchars($student['emergency_contact_relationship'] ?? '') ?>" 
                                       placeholder="e.g., Mother, Father, Guardian">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Parent/Guardian Information -->
                <div class="sp-section-card">
                    <div class="sp-section-header">
                        <h5><i class="fas fa-users"></i> Parent/Guardian Information</h5>
                    </div>
                    <div class="sp-section-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="sp-form-label">Parent/Guardian Name</label>
                                <input type="text" class="sp-form-input" name="parent_guardian_name" 
                                       value="<?= htmlspecialchars($student['parent_guardian_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="sp-form-label">Contact Number</label>
                                <input type="text" class="sp-form-input" name="parent_guardian_contact" 
                                       value="<?= htmlspecialchars($student['parent_guardian_contact'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="sp-action-buttons">
                    <button type="submit" class="sp-btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" class="sp-btn-secondary" id="cancelBtn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>

            </form>
            
        </div>
        
    </div>

</div>

<!-- Profile JavaScript will be loaded dynamically -->