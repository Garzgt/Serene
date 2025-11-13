<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

$counselor_id = $_SESSION['counselor_id'] ?? 0;

try {
    $stmt = $conn->prepare("
        SELECT 
            sc.concern_id,
            sc.concern_type,
            sc.urgency,
            sc.status,
            sc.submitted_at,
            u.first_name,
            u.last_name,
            s.student_number
        FROM tbl_student_concerns sc
        INNER JOIN tbl_students s ON sc.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE sc.assigned_counselor_id = ?
        AND sc.status IN ('Pending', 'In Progress')
        ORDER BY sc.submitted_at DESC
        LIMIT 10
    ");
    
    $stmt->execute([$counselor_id]);
    $data = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>