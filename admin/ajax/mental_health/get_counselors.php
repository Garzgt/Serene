<?php
/**
 * Get Counselors for Dropdown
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
                c.counselor_id,
                c.employee_number,
                CONCAT(u.first_name, ' ', u.last_name) as name,
                c.position,
                c.specialization,
                c.availability_status
            FROM tbl_counselors c
            JOIN tbl_users u ON c.user_id = u.user_id
            WHERE u.status = 'active'
            ORDER BY u.first_name, u.last_name";

    $stmt = $conn->query($sql);
    $counselors = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $counselors
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>