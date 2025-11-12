<?php
/**
 * Submit Concern Page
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

// Get student_id
try {
    $stmt = $conn->prepare("SELECT student_id, CONCAT(first_name, ' ', last_name) as full_name FROM tbl_students s 
                            JOIN tbl_users u ON s.user_id = u.user_id 
                            WHERE s.user_id = ?");
    $stmt->execute([$user_id]);
    $student_data = $stmt->fetch();
    
    if (!$student_data) {
        echo '<div class="alert alert-danger m-4">Student record not found</div>';
        exit;
    }
    
    $student_id = $student_data['student_id'];
    $student_name = $student_data['full_name'];

    // Get recent concerns count for info
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ? AND submitted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute([$student_id]);
    $recent_count = $stmt->fetch()['total'];

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error</div>';
    exit;
}
?>

<!-- Submit Concern CSS -->
<link rel="stylesheet" href="style/submit_concern.css">

<!-- Submit Concern Content -->
<div class="sc-container">
    
    <!-- Header Card -->
    <div class="sc-header-card">
        <div class="sc-header-content">
            <h4><i class="fas fa-comment-medical"></i>Submit a Concern</h4>
            <p>Share your concerns with the Guidance Office. We're here to help and support you.</p>
        </div>
        <div class="sc-header-info">
            <div class="sc-info-item">
                <i class="fas fa-shield-alt"></i>
                <span>All submissions are confidential</span>
            </div>
            <div class="sc-info-item">
                <i class="fas fa-clock"></i>
                <span>Response within 24-48 hours</span>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <?php if ($recent_count > 0): ?>
    <div class="sc-stats-alert">
        <i class="fas fa-info-circle"></i>
        You have submitted <?= $recent_count ?> concern(s) in the past 30 days. 
        <a href="#" class="sc-link" onclick="$('.menu-item[data-page=\'my-submissions\']').trigger('click'); return false;">View your submissions</a>
    </div>
    <?php endif; ?>

    <!-- Main Form Card -->
    <div class="sc-form-card">
        <form id="submitConcernForm">
            
            <!-- Concern Type Section -->
            <div class="sc-form-section">
                <h5 class="sc-section-title">
                    <span class="sc-section-number">1</span>
                    Type of Concern
                </h5>
                <p class="sc-section-desc">Select the category that best describes your concern</p>
                
                <div class="sc-concern-types">
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Academic" required>
                        <div class="sc-type-card">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Academic</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Personal">
                        <div class="sc-type-card">
                            <i class="fas fa-user"></i>
                            <span>Personal</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Social">
                        <div class="sc-type-card">
                            <i class="fas fa-users"></i>
                            <span>Social</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Family">
                        <div class="sc-type-card">
                            <i class="fas fa-home"></i>
                            <span>Family</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Financial">
                        <div class="sc-type-card">
                            <i class="fas fa-peso-sign"></i>
                            <span>Financial</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Mental Health">
                        <div class="sc-type-card">
                            <i class="fas fa-brain"></i>
                            <span>Mental Health</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Career">
                        <div class="sc-type-card">
                            <i class="fas fa-briefcase"></i>
                            <span>Career</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Relationship">
                        <div class="sc-type-card">
                            <i class="fas fa-heart"></i>
                            <span>Relationship</span>
                        </div>
                    </label>
                    <label class="sc-type-option">
                        <input type="radio" name="concern_type" value="Others">
                        <div class="sc-type-card">
                            <i class="fas fa-ellipsis-h"></i>
                            <span>Others</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Concern Details Section -->
            <div class="sc-form-section">
                <h5 class="sc-section-title">
                    <span class="sc-section-number">2</span>
                    Concern Details
                </h5>
                <p class="sc-section-desc">Provide more information about your concern</p>
                
                <div class="sc-form-group">
                    <label for="concern_title">Title (Optional)</label>
                    <input type="text" class="sc-form-control" id="concern_title" name="concern_title" 
                           placeholder="Give your concern a brief title">
                </div>

                <div class="sc-form-group">
                    <label for="description">Description <span class="sc-required">*</span></label>
                    <textarea class="sc-form-control" id="description" name="description" rows="5" 
                              placeholder="Please describe your concern in detail. The more information you provide, the better we can help you." 
                              required></textarea>
                    <small class="sc-form-text">Minimum 20 characters</small>
                </div>
            </div>

            <!-- Urgency Level Section -->
            <div class="sc-form-section">
                <h5 class="sc-section-title">
                    <span class="sc-section-number">3</span>
                    Urgency Level
                </h5>
                <p class="sc-section-desc">How urgent is your concern?</p>
                
                <div class="sc-urgency-options">
                    <label class="sc-urgency-option">
                        <input type="radio" name="urgency" value="Low" required>
                        <div class="sc-urgency-card sc-urgency-low">
                            <i class="fas fa-clock"></i>
                            <strong>Low</strong>
                            <small>Can wait a few days</small>
                        </div>
                    </label>
                    <label class="sc-urgency-option">
                        <input type="radio" name="urgency" value="Medium" checked>
                        <div class="sc-urgency-card sc-urgency-medium">
                            <i class="fas fa-exclamation-circle"></i>
                            <strong>Medium</strong>
                            <small>Need help soon</small>
                        </div>
                    </label>
                    <label class="sc-urgency-option">
                        <input type="radio" name="urgency" value="High">
                        <div class="sc-urgency-card sc-urgency-high">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>High</strong>
                            <small>Need help quickly</small>
                        </div>
                    </label>
                    <label class="sc-urgency-option">
                        <input type="radio" name="urgency" value="Critical">
                        <div class="sc-urgency-card sc-urgency-critical">
                            <i class="fas fa-ambulance"></i>
                            <strong>Critical</strong>
                            <small>Need immediate help</small>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Preferred Response Section -->
            <div class="sc-form-section">
                <h5 class="sc-section-title">
                    <span class="sc-section-number">4</span>
                    Preferred Response Method
                </h5>
                <p class="sc-section-desc">How would you like us to respond?</p>
                
                <div class="sc-response-options">
                    <label class="sc-response-option">
                        <input type="radio" name="preferred_response" value="Face-to-face" checked required>
                        <div class="sc-response-card">
                            <i class="fas fa-user-friends"></i>
                            <span>Face-to-face</span>
                        </div>
                    </label>
                    <label class="sc-response-option">
                        <input type="radio" name="preferred_response" value="Chat">
                        <div class="sc-response-card">
                            <i class="fas fa-comments"></i>
                            <span>Chat</span>
                        </div>
                    </label>
                    <label class="sc-response-option">
                        <input type="radio" name="preferred_response" value="Call">
                        <div class="sc-response-card">
                            <i class="fas fa-phone"></i>
                            <span>Call</span>
                        </div>
                    </label>
                    <label class="sc-response-option">
                        <input type="radio" name="preferred_response" value="Email">
                        <div class="sc-response-card">
                            <i class="fas fa-envelope"></i>
                            <span>Email</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Submit Section -->
            <div class="sc-form-actions">
                <button type="button" class="sc-btn sc-btn-secondary" id="clearFormBtn">
                    <i class="fas fa-eraser me-2"></i>Clear Form
                </button>
                <button type="submit" class="sc-btn sc-btn-primary" id="submitBtn">
                    <i class="fas fa-paper-plane me-2"></i>Submit Concern
                </button>
            </div>
        </form>
    </div>

    <!-- Guidelines Card -->
    <div class="sc-guidelines-card">
        <h5><i class="fas fa-info-circle"></i> Guidelines</h5>
        <ul>
            <li>Be honest and detailed in your description</li>
            <li>Select the appropriate urgency level</li>
            <li>All information shared is strictly confidential</li>
            <li>A counselor will review your concern and respond accordingly</li>
            <li>For immediate emergencies, please contact emergency services</li>
        </ul>
    </div>

</div>

<!-- Submit Concern JavaScript -->
<script src="script/submit_concern.js"></script>