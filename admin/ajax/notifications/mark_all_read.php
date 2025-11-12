<?php
/**
 * Mark All Notifications as Read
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
    $user_id = $_SESSION['user_id'];

    // Update all unread notifications
    $sql = "UPDATE tbl_notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);

    $affected = $stmt->rowCount();

    echo json_encode([
        'success' => true,
        'message' => "{$affected} notification(s) marked as read",
        'count' => $affected
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to mark all as read: ' . $e->getMessage()
    ]);
}
?>