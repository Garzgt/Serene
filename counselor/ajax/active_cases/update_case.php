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

$case_id = $_POST['case_id'] ?? 0;
$status = $_POST['status'] ?? '';

if (empty($case_id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE tbl_active_cases 
        SET status = ?,
            last_update = NOW()
        WHERE case_id = ?
    ");
    
    $stmt->execute([$status, $case_id]);

    // If closing case, set closed_at timestamp
    if ($status === 'Closed') {
        $stmt = $conn->prepare("
            UPDATE tbl_active_cases 
            SET closed_at = NOW()
            WHERE case_id = ?
        ");
        $stmt->execute([$case_id]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Case status updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>