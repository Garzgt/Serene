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

$notification_id = $_POST['notification_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$mark_as_read = $_POST['mark_as_read'] ?? true;

if (empty($notification_id)) {
    echo json_encode(['success' => false, 'message' => 'Notification ID required']);
    exit;
}

try {
    $is_read = $mark_as_read ? 1 : 0;
    $read_at = $mark_as_read ? 'NOW()' : 'NULL';

    $stmt = $conn->prepare("
        UPDATE tbl_notifications 
        SET is_read = ?,
            read_at = $read_at
        WHERE notification_id = ? AND user_id = ?
    ");
    
    $stmt->execute([$is_read, $notification_id, $user_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Notification updated'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>