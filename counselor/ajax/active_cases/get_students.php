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

try {
    $stmt = $conn->query("
        SELECT 
            s.student_id,
            s.student_number,
            u.first_name,
            u.last_name
        FROM tbl_students s
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE u.status = 'active'
        ORDER BY u.last_name, u.first_name
    ");
    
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