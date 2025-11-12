<?php
/**
 * Get Student Appointments
 * Returns all appointments for logged-in student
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
    
    // Fetch appointments
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.appointment_type,
            a.meeting_mode,
            a.reason,
            a.status,
            a.counselor_remarks,
            a.created_at,
            CONCAT(u.first_name, ' ', u.last_name) as counselor_name,
            c.specialization
        FROM tbl_appointments a
        LEFT JOIN tbl_counselors c ON a.counselor_id = c.counselor_id
        LEFT JOIN tbl_users u ON c.user_id = u.user_id
        WHERE a.student_id = ?
        ORDER BY 
            CASE 
                WHEN a.status = 'Pending' THEN 1
                WHEN a.status = 'Approved' THEN 2
                WHEN a.status = 'Completed' THEN 3
                WHEN a.status = 'Rejected' THEN 4
                ELSE 5
            END,
            a.appointment_date DESC,
            a.appointment_time DESC
    ");
    
    $stmt->execute([$student_id]);
    $appointments = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'appointments' => $appointments,
        'count' => count($appointments)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>