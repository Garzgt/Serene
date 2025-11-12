<?php
/**
 * Book Appointment Page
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
    $stmt = $conn->prepare("SELECT student_id, CONCAT(first_name, ' ', last_name) as full_name 
                            FROM tbl_students s 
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

    // Get appointment statistics
    $stmt = $conn->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved
        FROM tbl_appointments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $stats = $stmt->fetch();

    // Get available counselors
    $stmt = $conn->query("
        SELECT c.counselor_id, CONCAT(u.first_name, ' ', u.last_name) as counselor_name, 
               c.specialization, c.availability_status
        FROM tbl_counselors c
        JOIN tbl_users u ON c.user_id = u.user_id
        WHERE u.status = 'active'
        ORDER BY u.first_name ASC
    ");
    $counselors = $stmt->fetchAll();

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error</div>';
    exit;
}
?>

<!-- Book Appointment CSS -->
<link rel="stylesheet" href="style/book_appointment.css">

<!-- Book Appointment Content -->
<div class="ba-container">
    
    <!-- Header Card -->
    <div class="ba-header-card">
        <div class="ba-header-content">
            <h4><i class="fas fa-calendar-plus"></i>Book an Appointment</h4>
            <p>Schedule a counseling session with our guidance counselors</p>
        </div>
        <div class="ba-header-stats">
            <div class="ba-stat-item">
                <i class="fas fa-calendar-check"></i>
                <div>
                    <span class="ba-stat-label">Total Appointments</span>
                    <span class="ba-stat-value"><?= $stats['total'] ?></span>
                </div>
            </div>
            <div class="ba-stat-item">
                <i class="fas fa-clock"></i>
                <div>
                    <span class="ba-stat-label">Pending</span>
                    <span class="ba-stat-value"><?= $stats['pending'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="ba-info-alert">
        <i class="fas fa-info-circle"></i>
        <div>
            <strong>Important Notice:</strong>
            <p>Appointments are subject to counselor approval. You will receive a notification once your request is reviewed. Please book at least 24 hours in advance.</p>
        </div>
    </div>

    <!-- Booking Form Card -->
    <div class="ba-form-card">
        <form id="bookAppointmentForm">
            
            <div class="row">
                <!-- Left Column -->
                <div class="col-md-6">
                    
                    <div class="ba-form-group">
                        <label for="appointmentType">
                            Appointment Type <span class="ba-required">*</span>
                        </label>
                        <select class="ba-form-control" id="appointmentType" name="appointment_type" required>
                            <option value="">-- Select Type --</option>
                            <option value="Initial Consultation">Initial Consultation</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Crisis Intervention">Crisis Intervention</option>
                            <option value="Academic Advising">Academic Advising</option>
                            <option value="Career Counseling">Career Counseling</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>

                    <div class="ba-form-group">
                        <label for="appointmentDate">
                            Preferred Date <span class="ba-required">*</span>
                        </label>
                        <input type="date" class="ba-form-control" id="appointmentDate" name="appointment_date" required>
                        <small class="ba-form-text">Select a date at least 24 hours from now</small>
                    </div>

                    <div class="ba-form-group">
                        <label for="appointmentTime">
                            Preferred Time <span class="ba-required">*</span>
                        </label>
                        <select class="ba-form-control" id="appointmentTime" name="appointment_time" required>
                            <option value="">-- Select Time --</option>
                            <option value="08:00:00">8:00 AM</option>
                            <option value="09:00:00">9:00 AM</option>
                            <option value="10:00:00">10:00 AM</option>
                            <option value="11:00:00">11:00 AM</option>
                            <option value="13:00:00">1:00 PM</option>
                            <option value="14:00:00">2:00 PM</option>
                            <option value="15:00:00">3:00 PM</option>
                            <option value="16:00:00">4:00 PM</option>
                        </select>
                    </div>

                </div>

                <!-- Right Column -->
                <div class="col-md-6">
                    
                    <div class="ba-form-group">
                        <label for="meetingMode">
                            Meeting Mode <span class="ba-required">*</span>
                        </label>
                        <select class="ba-form-control" id="meetingMode" name="meeting_mode" required>
                            <option value="">-- Select Mode --</option>
                            <option value="Face-to-face" selected>Face-to-face</option>
                            <option value="Online">Online (Video Call)</option>
                            <option value="Phone Call">Phone Call</option>
                        </select>
                    </div>

                    <div class="ba-form-group">
                        <label for="preferredCounselor">
                            Preferred Counselor (Optional)
                        </label>
                        <select class="ba-form-control" id="preferredCounselor" name="counselor_id">
                            <option value="">-- Any Available Counselor --</option>
                            <?php foreach ($counselors as $counselor): ?>
                                <option value="<?= $counselor['counselor_id'] ?>" 
                                        <?= $counselor['availability_status'] === 'unavailable' ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($counselor['counselor_name']) ?>
                                    <?= $counselor['specialization'] ? ' - ' . htmlspecialchars($counselor['specialization']) : '' ?>
                                    <?= $counselor['availability_status'] === 'unavailable' ? ' (Unavailable)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="ba-form-text">If not selected, an available counselor will be assigned</small>
                    </div>

                    <div class="ba-form-group">
                        <label for="reason">
                            Reason for Appointment <span class="ba-required">*</span>
                        </label>
                        <textarea class="ba-form-control" id="reason" name="reason" rows="4" 
                                  placeholder="Please provide a brief description of why you need this appointment..." 
                                  required></textarea>
                        <small class="ba-form-text">Minimum 20 characters</small>
                    </div>

                </div>
            </div>

            <!-- Form Actions -->
            <div class="ba-form-actions">
                <button type="button" class="ba-btn ba-btn-secondary" id="clearFormBtn">
                    <i class="fas fa-eraser me-2"></i>Clear Form
                </button>
                <button type="submit" class="ba-btn ba-btn-primary" id="submitBtn">
                    <i class="fas fa-paper-plane me-2"></i>Submit Request
                </button>
            </div>

        </form>
    </div>

    <!-- Guidelines Card -->
    <div class="ba-guidelines-card">
        <h5><i class="fas fa-lightbulb"></i> Booking Guidelines</h5>
        <div class="row">
            <div class="col-md-6">
                <ul>
                    <li>Book at least <strong>24 hours in advance</strong></li>
                    <li>Be specific about your reason for consultation</li>
                    <li>Check your notifications for approval status</li>
                </ul>
            </div>
            <div class="col-md-6">
                <ul>
                    <li>Office hours: <strong>Monday-Friday, 8:00 AM - 5:00 PM</strong></li>
                    <li>For emergencies, contact the guidance office directly</li>
                    <li>You will receive a confirmation notification</li>
                </ul>
            </div>
        </div>
    </div>

</div>

<!-- Book Appointment JavaScript -->
<script src="script/book_appointment.js"></script>