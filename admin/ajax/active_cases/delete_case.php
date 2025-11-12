<?php
/**
 * Delete Active Case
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
    if (!isset($_POST['case_id'])) {
        echo json_encode(['success' => false, 'message' => 'Case ID required']);
        exit;
    }

    $case_id = $_POST['case_id'];

    $conn->beginTransaction();

    // Delete related sessions first
    $stmt = $conn->prepare("DELETE FROM tbl_case_sessions WHERE case_id = ?");
    $stmt->execute([$case_id]);

    // Delete related notifications
    $stmt = $conn->prepare("DELETE FROM tbl_notifications WHERE related_to = 'case' AND related_id = ?");
    $stmt->execute([$case_id]);

    // Delete case
    $stmt = $conn->prepare("DELETE FROM tbl_active_cases WHERE case_id = ?");
    $stmt->execute([$case_id]);

    if ($stmt->rowCount() > 0) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Case deleted successfully'
        ]);
    } else {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Case not found'
        ]);
    }

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete case: ' . $e->getMessage()
    ]);
}
?>