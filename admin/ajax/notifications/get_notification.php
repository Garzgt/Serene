<?php
/**
 * Get Single Notification Details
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
    if (!isset($_GET['notification_id'])) {
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        exit;
    }

    $notification_id = $_GET['notification_id'];
    $user_id = $_SESSION['user_id'];

    // Get notification details
    $sql = "SELECT 
                *,
                DATE_FORMAT(created_at, '%b %d, %Y at %h:%i %p') as created_at_formatted,
                DATE_FORMAT(read_at, '%b %d, %Y at %h:%i %p') as read_at_formatted
            FROM tbl_notifications
            WHERE notification_id = ? AND user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch();

    if (!$notification) {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => $notification
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>