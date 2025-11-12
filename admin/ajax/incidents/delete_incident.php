<?php
/**
 * Delete Incident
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
    if (!isset($_POST['incident_id'])) {
        echo json_encode(['success' => false, 'message' => 'Incident ID required']);
        exit;
    }

    $incident_id = $_POST['incident_id'];

    $conn->beginTransaction();

    // Delete persons involved first (foreign key)
    $stmt = $conn->prepare("DELETE FROM tbl_incident_persons_involved WHERE incident_id = ?");
    $stmt->execute([$incident_id]);

    // Delete incident
    $stmt = $conn->prepare("DELETE FROM tbl_incidents WHERE incident_id = ?");
    $stmt->execute([$incident_id]);

    if ($stmt->rowCount() > 0) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Incident deleted successfully'
        ]);
    } else {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Incident not found'
        ]);
    }

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete incident: ' . $e->getMessage()
    ]);
}
?>