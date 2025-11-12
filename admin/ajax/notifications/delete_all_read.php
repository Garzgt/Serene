<?php
/**
 * Delete All Read Notifications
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

    // Delete all read notifications
    $stmt = $conn->prepare("DELETE FROM tbl_notifications WHERE user_id = ? AND is_read = 1");
    $stmt->execute([$user_id]);

    $affected = $stmt->rowCount();

    echo json_encode([
        'success' => true,
        'message' => "{$affected} read notification(s) deleted",
        'count' => $affected
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete notifications: ' . $e->getMessage()
    ]);
}
?>