<?php
session_start();
require_once '../../../config/db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get student_id
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student record not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Get and validate POST data
    $appointment_type = $_POST['appointment_type'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $meeting_mode = $_POST['meeting_mode'] ?? '';
    $counselor_id = !empty($_POST['counselor_id']) ? $_POST['counselor_id'] : null;
    $reason = $_POST['reason'] ?? '';
    
    // Validation
    if (empty($appointment_type) || empty($appointment_date) || empty($appointment_time) || empty($meeting_mode) || empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    if (strlen($reason) < 20) {
        echo json_encode(['success' => false, 'message' => 'Reason must be at least 20 characters']);
        exit;
    }
    
    // Validate date (must be at least tomorrow)
    $selectedDate = new DateTime($appointment_date);
    $tomorrow = new DateTime('tomorrow');
    
    if ($selectedDate < $tomorrow) {
        echo json_encode(['success' => false, 'message' => 'Please select a date at least 24 hours from now']);
        exit;
    }
    
    // Validate appointment type
    $valid_types = ['Initial Consultation', 'Follow-up', 'Crisis Intervention', 'Academic Advising', 'Career Counseling', 'Others'];
    if (!in_array($appointment_type, $valid_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid appointment type']);
        exit;
    }
    
    // Validate meeting mode
    $valid_modes = ['Face-to-face', 'Online', 'Phone Call'];
    if (!in_array($meeting_mode, $valid_modes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid meeting mode']);
        exit;
    }
    
    // Check for duplicate appointment (same date and time for this student)
    $stmt = $conn->prepare("
        SELECT appointment_id FROM tbl_appointments 
        WHERE student_id = ? 
        AND appointment_date = ? 
        AND appointment_time = ? 
        AND status NOT IN ('Cancelled', 'No Show')
    ");
    $stmt->execute([$student_id, $appointment_date, $appointment_time]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You already have an appointment at this date and time']);
        exit;
    }
    
    // Insert appointment
    $sql = "INSERT INTO tbl_appointments 
            (student_id, counselor_id, appointment_date, appointment_time, appointment_type, 
             reason, meeting_mode, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $student_id,
        $counselor_id,
        $appointment_date,
        $appointment_time,
        $appointment_type,
        $reason,
        $meeting_mode
    ]);
    
    $appointment_id = $conn->lastInsertId();
    
    // Create notification for student
    $stmt = $conn->prepare("
        INSERT INTO tbl_notifications 
        (user_id, title, message, type, related_to, related_id, priority) 
        VALUES (?, ?, ?, 'success', 'appointment', ?, 'normal')
    ");
    $stmt->execute([
        $user_id,
        'Appointment Request Submitted',
        "Your appointment request for {$appointment_date} has been submitted successfully. Reference #: {$appointment_id}",
        $appointment_id
    ]);
    
    // Create notification for admins
    $stmt = $conn->query("SELECT user_id FROM tbl_users WHERE role = 'admin'");
    $admins = $stmt->fetchAll();
    
    // Get student name
    $stmt = $conn->prepare("SELECT CONCAT(u.first_name, ' ', u.last_name) as name, s.student_number 
                            FROM tbl_users u 
                            JOIN tbl_students s ON u.user_id = s.user_id 
                            WHERE u.user_id = ?");
    $stmt->execute([$user_id]);
    $student_info = $stmt->fetch();
    
    foreach ($admins as $admin) {
        $stmt = $conn->prepare("
            INSERT INTO tbl_notifications 
            (user_id, title, message, type, related_to, related_id, priority) 
            VALUES (?, ?, ?, 'primary', 'appointment', ?, 'normal')
        ");
        $stmt->execute([
            $admin['user_id'],
            'New Appointment Request',
            "{$student_info['name']} ({$student_info['student_number']}) requested a {$appointment_type} appointment for {$appointment_date}",
            $appointment_id
        ]);
    }
    
    // If counselor is selected, notify them too
    if ($counselor_id) {
        $stmt = $conn->prepare("SELECT user_id FROM tbl_counselors WHERE counselor_id = ?");
        $stmt->execute([$counselor_id]);
        $counselor = $stmt->fetch();
        
        if ($counselor) {
            $stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority) 
                VALUES (?, ?, ?, 'primary', 'appointment', ?, 'high')
            ");
            $stmt->execute([
                $counselor['user_id'],
                'New Appointment Request',
                "{$student_info['name']} ({$student_info['student_number']}) has requested an appointment with you on {$appointment_date}",
                $appointment_id
            ]);
        }
    }
    
    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Your appointment request has been submitted successfully!',
        'appointment_id' => $appointment_id
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in book_appointment: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred. Please try again later.'
    ]);
}
?>