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

$user_id = $_SESSION['user_id'] ?? 0;

try {
    $stmt = $conn->prepare("
        UPDATE tbl_notifications 
        SET is_read = 1,
            read_at = NOW()
        WHERE user_id = ? AND is_read = 0
    ");
    
    $stmt->execute([$user_id]);
    $count = $stmt->rowCount();

    echo json_encode([
        'success' => true,
        'message' => 'All notifications marked as read',
        'count' => $count
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>