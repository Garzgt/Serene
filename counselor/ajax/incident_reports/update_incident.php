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

$incident_id = $_POST['incident_id'] ?? 0;
$status = $_POST['status'] ?? '';

if (empty($incident_id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE tbl_incidents 
        SET status = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE incident_id = ?
    ");
    
    $stmt->execute([$status, $incident_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Incident status updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>