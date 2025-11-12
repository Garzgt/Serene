<?php
/**
 * Delete All Read Notifications - Student
 */

require_once '../../../config/db.php';
session_start();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Delete all read notifications
    $stmt = $conn->prepare("
        DELETE FROM tbl_notifications 
        WHERE user_id = ? AND is_read = 1
    ");
    $stmt->execute([$user_id]);
    
    $deleted = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => "Deleted $deleted notification(s)",
        'deleted_count' => $deleted
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>