<?php
/**
 * Get Students for Dropdown
 * SERENE System - Admin
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

try {
    $sql = "SELECT 
                s.student_id,
                s.student_number,
                CONCAT(u.first_name, ' ', u.last_name) as name,
                s.course,
                s.year_level,
                s.section
            FROM tbl_students s
            JOIN tbl_users u ON s.user_id = u.user_id
            WHERE u.status = 'active'
            ORDER BY u.first_name, u.last_name";

    $stmt = $conn->query($sql);
    $students = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $students
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>