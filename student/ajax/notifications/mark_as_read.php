<?php
/**
 * Mark Notification as Read - Student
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
    // Verify ownership
    $stmt = $conn->prepare("SELECT user_id FROM tbl_notifications WHERE notification_id = ?");
    $stmt->execute([$notification_id]);
    $notif = $stmt->fetch();
    
    if (!$notif || $notif['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
        exit;
    }
    
    // Mark as read
    $stmt = $conn->prepare("
        UPDATE tbl_notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE notification_id = ?
    ");
    $stmt->execute([$notification_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Notification marked as read'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>