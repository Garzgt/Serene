<?php
/**
 * Mark Notification as Read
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
    if (!isset($_POST['notification_id'])) {
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        exit;
    }

    $notification_id = $_POST['notification_id'];
    $user_id = $_SESSION['user_id'];

    // Update notification
    $sql = "UPDATE tbl_notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE notification_id = ? AND user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$notification_id, $user_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Notification not found or already read'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to mark as read: ' . $e->getMessage()
    ]);
}
?>