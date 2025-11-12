<?php
/**
 * Get Single Appointment Details
 */

session_start();
header('Content-Type: application/json');

require_once '../../../config/db.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

// Validate input
if (!isset($_POST['appointment_id']) || empty($_POST['appointment_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Appointment ID is required'
    ]);
    exit;
}

$appointment_id = filter_var($_POST['appointment_id'], FILTER_VALIDATE_INT);

if (!$appointment_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid appointment ID'
    ]);
    exit;
}

try {
    // Get student_id
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student_data = $stmt->fetch();
    
    if (!$student_data) {
        echo json_encode([
            'success' => false,
            'message' => 'Student record not found'
        ]);
        exit;
    }
    
    $student_id = $student_data['student_id'];
    
    // Fetch appointment details
    $stmt = $conn->prepare("
        SELECT 
            a.*,
            CONCAT(u.first_name, ' ', u.last_name) as counselor_name,
            c.specialization,
            c.office_location
        FROM tbl_appointments a
        LEFT JOIN tbl_counselors c ON a.counselor_id = c.counselor_id
        LEFT JOIN tbl_users u ON c.user_id = u.user_id
        WHERE a.appointment_id = ? AND a.student_id = ?
    ");
    
    $stmt->execute([$appointment_id, $student_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        echo json_encode([
            'success' => false,
            'message' => 'Appointment not found'
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'appointment' => $appointment
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>