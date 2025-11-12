<?php
/**
 * Delete Single Notification - Student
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
    // Delete notification (verify ownership)
    $stmt = $conn->prepare("
        DELETE FROM tbl_notifications 
        WHERE notification_id = ? AND user_id = ?
    ");
    $stmt->execute([$notification_id, $user_id]);
    
    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Notification deleted successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>