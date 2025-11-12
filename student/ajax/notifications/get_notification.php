<?php
/**
 * Get Single Notification Details - Student
 */

require_once '../../../config/db.php';
session_start();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Validate input
if (!isset($_POST['notification_id'])) {
    echo json_encode(['success' => false, 'message' => 'Notification ID required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$notification_id = filter_var($_POST['notification_id'], FILTER_VALIDATE_INT);

if (!$notification_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
    exit;
}

try {
    // Get notification details
    $stmt = $conn->prepare("
        SELECT 
            notification_id,
            title,
            message,
            type,
            is_read,
            related_to,
            related_id,
            action_url,
            priority,
            created_at,
            read_at
        FROM tbl_notifications
        WHERE notification_id = ? AND user_id = ?
    ");
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch();
    
    if (!$notification) {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'notification' => $notification
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>