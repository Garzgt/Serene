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

    // Update status if provided
    if (!empty($status)) {
        $stmt = $conn->prepare("
            UPDATE tbl_student_concerns 
            SET status = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE concern_id = ?
        ");
        $stmt->execute([$status, $concern_id]);

        // If resolved, set resolved_at timestamp
        if ($status === 'Resolved') {
            $stmt = $conn->prepare("
                UPDATE tbl_student_concerns 
                SET resolved_at = NOW()
                WHERE concern_id = ?
            ");
            $stmt->execute([$concern_id]);
        }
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

    echo json_encode([
        'success' => true,
        'message' => 'Concern updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>