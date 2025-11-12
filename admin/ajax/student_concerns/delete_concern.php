<?php
/**
 * Delete Student Concern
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
    if (!isset($_POST['concern_id'])) {
        echo json_encode(['success' => false, 'message' => 'Concern ID required']);
        exit;
    }

    $concern_id = $_POST['concern_id'];

    $conn->beginTransaction();

    // Delete related notifications first
    $stmt = $conn->prepare("DELETE FROM tbl_notifications WHERE related_to = 'concern' AND related_id = ?");
    $stmt->execute([$concern_id]);

    // Delete concern
    $stmt = $conn->prepare("DELETE FROM tbl_student_concerns WHERE concern_id = ?");
    $stmt->execute([$concern_id]);

    if ($stmt->rowCount() > 0) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Concern deleted successfully'
        ]);
    } else {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Concern not found'
        ]);
    }

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete concern: ' . $e->getMessage()
    ]);
}
?>