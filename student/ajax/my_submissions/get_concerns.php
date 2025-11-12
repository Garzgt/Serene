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
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Get filters (no search parameter)
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $urgency = isset($_GET['urgency']) ? trim($_GET['urgency']) : '';
    
    // Build query
    $sql = "SELECT 
                sc.concern_id,
                sc.concern_type,
                sc.concern_title,
                sc.description,
                sc.urgency,
                sc.status,
                sc.submitted_at,
                DATE_FORMAT(sc.submitted_at, '%b %d, %Y') as submitted_date,
                CONCAT(u.first_name, ' ', u.last_name) as counselor_name
            FROM tbl_student_concerns sc
            LEFT JOIN tbl_counselors c ON sc.assigned_counselor_id = c.counselor_id
            LEFT JOIN tbl_users u ON c.user_id = u.user_id
            WHERE sc.student_id = ?";
    
    $params = [$student_id];
    
    // Add status filter
    if (!empty($status)) {
        $sql .= " AND sc.status = ?";
        $params[] = $status;
    }
    
    // Add urgency filter
    if (!empty($urgency)) {
        $sql .= " AND sc.urgency = ?";
        $params[] = $urgency;
    }
    
    // Order by most recent first
    $sql .= " ORDER BY sc.submitted_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $concerns = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $concerns
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get_concerns: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>