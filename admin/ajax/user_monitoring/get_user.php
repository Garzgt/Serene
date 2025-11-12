<?php
/**
 * Get Single User Details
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
    if (!isset($_GET['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }

    $user_id = $_GET['user_id'];

    // Get user details
    $sql = "SELECT 
                u.*,
                DATE_FORMAT(u.last_login, '%b %d, %Y %h:%i %p') as last_login_formatted,
                DATE_FORMAT(u.created_at, '%b %d, %Y %h:%i %p') as created_at_formatted,
                DATE_FORMAT(u.updated_at, '%b %d, %Y %h:%i %p') as updated_at_formatted
            FROM tbl_users u
            WHERE u.user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Get role-specific information
    if ($user['role'] === 'student') {
        $stmt = $conn->prepare("SELECT * FROM tbl_students WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user['student_info'] = $stmt->fetch();
    } elseif ($user['role'] === 'counselor') {
        $stmt = $conn->prepare("SELECT * FROM tbl_counselors WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user['counselor_info'] = $stmt->fetch();
    }

    // Don't send password hash to frontend
    unset($user['password']);

    echo json_encode([
        'success' => true,
        'data' => $user
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>