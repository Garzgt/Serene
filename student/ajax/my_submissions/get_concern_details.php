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
$concern_id = $_GET['concern_id'] ?? 0;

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
    
    // Get concern details (ensure it belongs to this student)
$stmt = $conn->prepare("
    SELECT 
        sc.*,
        sc.student_notes,
        DATE_FORMAT(sc.submitted_at, '%b %d, %Y %h:%i %p') as submitted_at,
        DATE_FORMAT(sc.resolved_at, '%b %d, %Y %h:%i %p') as resolved_at,
        CONCAT(u.first_name, ' ', u.last_name) as counselor_name,
        c.specialization,
        c.office_location
    FROM tbl_student_concerns sc
    LEFT JOIN tbl_counselors c ON sc.assigned_counselor_id = c.counselor_id
    LEFT JOIN tbl_users u ON c.user_id = u.user_id
    WHERE sc.concern_id = ? AND sc.student_id = ?
");
    $stmt->execute([$concern_id, $student_id]);
    $concern = $stmt->fetch();
    
    if (!$concern) {
        echo json_encode(['success' => false, 'message' => 'Concern not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $concern
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get_concern_details: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>