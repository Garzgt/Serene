<?php
/**
 * Update Active Case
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
    // Validate required fields
    if (empty($_POST['case_id']) || empty($_POST['student_id']) || 
        empty($_POST['counselor_id']) || empty($_POST['case_number']) || 
        empty($_POST['case_title']) || empty($_POST['case_type']) || 
        empty($_POST['severity'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Check if status is being changed to closed
    $closed_at_sql = "";
    $closure_reason_sql = "";
    
    if ($_POST['status'] === 'Closed') {
        $closed_at_sql = ", closed_at = NOW()";
        if (!empty($_POST['closure_reason'])) {
            $closure_reason_sql = ", closure_reason = ?";
        }
    }

    // Update case
    $sql = "UPDATE tbl_active_cases SET
                student_id = ?,
                counselor_id = ?,
                case_number = ?,
                case_title = ?,
                case_type = ?,
                case_description = ?,
                severity = ?,
                progress = ?,
                intervention_plan = ?,
                goals = ?,
                status = ?,
                next_session_date = ?,
                last_update = NOW()
                {$closed_at_sql}
                {$closure_reason_sql}
            WHERE case_id = ?";

    $params = [
        $_POST['student_id'],
        $_POST['counselor_id'],
        $_POST['case_number'],
        $_POST['case_title'],
        $_POST['case_type'],
        $_POST['case_description'] ?? null,
        $_POST['severity'],
        $_POST['progress'] ?? null,
        $_POST['intervention_plan'] ?? null,
        $_POST['goals'] ?? null,
        $_POST['status'],
        $_POST['next_session_date'] ?? null
    ];

    if (!empty($_POST['closure_reason']) && $_POST['status'] === 'Closed') {
        $params[] = $_POST['closure_reason'];
    }

    $params[] = $_POST['case_id'];

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Case updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update case: ' . $e->getMessage()
    ]);
}
?>