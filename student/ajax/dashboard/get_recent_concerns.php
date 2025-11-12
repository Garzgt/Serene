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
    
    // Get recent concerns (last 5)
    $stmt = $conn->prepare("
        SELECT 
            concern_id,
            concern_type,
            description,
            urgency,
            status,
            DATE_FORMAT(submitted_at, '%b %d, %Y') as date
        FROM tbl_student_concerns
        WHERE student_id = ?
        ORDER BY submitted_at DESC
        LIMIT 5
    ");
    $stmt->execute([$student_id]);
    $concerns = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $concerns
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>