<?php
session_start();
require_once '../../../config/db.php';

header('Content-Type: application/json');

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
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Get assessment history
    $stmt = $conn->prepare("
        SELECT 
            assessment_id,
            assessment_type,
            total_score,
            severity_level,
            sent_to_counselor,
            DATE_FORMAT(submitted_at, '%b %d, %Y %h:%i %p') as date
        FROM tbl_mental_health_assessments
        WHERE student_id = ?
        ORDER BY submitted_at DESC
        LIMIT 20
    ");
    $stmt->execute([$student_id]);
    $history = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $history
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>