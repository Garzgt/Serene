<?php
session_start();
require_once '../../../config/db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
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
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Get upcoming appointments (next 5, not completed/cancelled)
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id,
            a.appointment_type,
            a.reason,
            a.status,
            DATE_FORMAT(a.appointment_date, '%b %d, %Y') as date,
            TIME_FORMAT(a.appointment_time, '%h:%i %p') as time,
            CONCAT(u.first_name, ' ', u.last_name) as counselor_name
        FROM tbl_appointments a
        LEFT JOIN tbl_counselors c ON a.counselor_id = c.counselor_id
        LEFT JOIN tbl_users u ON c.user_id = u.user_id
        WHERE a.student_id = ?
        AND a.status NOT IN ('Completed', 'Cancelled')
        AND a.appointment_date >= CURDATE()
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 5
    ");
    $stmt->execute([$student_id]);
    $appointments = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $appointments
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>