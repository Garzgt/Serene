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

$assessment_id = $_POST['assessment_id'] ?? 0;
$status = $_POST['status'] ?? '';
$counselor_id = $_SESSION['counselor_id'] ?? 0;

if (empty($assessment_id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate status
$valid_statuses = ['pending', 'reviewed', 'forwarded'];
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE tbl_mental_health_assessments 
        SET status = ?,
            reviewed_by_counselor = ?,
            reviewed_at = NOW()
        WHERE assessment_id = ?
    ");

    $stmt->execute([$status, $counselor_id, $assessment_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Assessment status updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>