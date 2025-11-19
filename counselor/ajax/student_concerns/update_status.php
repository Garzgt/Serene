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

$concern_id = $_POST['concern_id'] ?? 0;
$note = $_POST['note'] ?? '';
$status = $_POST['status'] ?? '';

if (empty($concern_id)) {
    echo json_encode(['success' => false, 'message' => 'Concern ID required']);
    exit;
}

try {
    $conn->beginTransaction();

    // ✅ DEBUG: Log what status we're trying to update
    error_log("UPDATE STATUS DEBUG: Concern ID: $concern_id, New Status: '$status'");

    // Update status if provided
    if (!empty($status)) {
        $stmt = $conn->prepare("
            UPDATE tbl_student_concerns 
            SET status = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE concern_id = ?
        ");
        $stmt->execute([$status, $concern_id]);
        
        // ✅ DEBUG: Check if update was successful
        $rowsAffected = $stmt->rowCount();
        error_log("UPDATE STATUS DEBUG: Rows affected: $rowsAffected");

        // If resolved, set resolved_at timestamp
        if ($status === 'Resolved') {
            $stmt = $conn->prepare("
                UPDATE tbl_student_concerns 
                SET resolved_at = NOW()
                WHERE concern_id = ?
            ");
            $stmt->execute([$concern_id]);
        }
        
        // ✅ DEBUG: Verify the status after update
        $verifyStmt = $conn->prepare("SELECT status FROM tbl_student_concerns WHERE concern_id = ?");
        $verifyStmt->execute([$concern_id]);
        $currentStatus = $verifyStmt->fetchColumn();
        error_log("UPDATE STATUS DEBUG: Status after update: '$currentStatus'");
    }

    // Add counselor note if provided
    if (!empty($note)) {
        // Get existing notes
        $stmt = $conn->prepare("SELECT counselor_notes FROM tbl_student_concerns WHERE concern_id = ?");
        $stmt->execute([$concern_id]);
        $existing_notes = $stmt->fetchColumn();

        // Append new note with timestamp
        $counselor_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
        $timestamp = date('Y-m-d H:i');
        $new_note_entry = "\n\n[{$timestamp}] {$counselor_name}:\n{$note}";
        $updated_notes = $existing_notes . $new_note_entry;

        // Update counselor notes
        $stmt = $conn->prepare("
            UPDATE tbl_student_concerns 
            SET counselor_notes = ?
            WHERE concern_id = ?
        ");
        $stmt->execute([$updated_notes, $concern_id]);
    }

    $conn->commit();

    // ✅ Return the actual status for debugging
    echo json_encode([
        'success' => true,
        'message' => 'Concern updated successfully',
        'debug_status' => $currentStatus ?? $status  // Add this for debugging
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    error_log("UPDATE STATUS ERROR: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>