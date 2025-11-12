<?php
/**
 * Update Mental Health Assessment Status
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
    if (empty($_POST['assessment_id']) || empty($_POST['status'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Assessment ID and status are required'
        ]);
        exit;
    }

    $assessment_id = $_POST['assessment_id'];
    $new_status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? null;

    // Validate status value
    $valid_statuses = ['pending', 'reviewed', 'forwarded'];
    if (!in_array($new_status, $valid_statuses)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status value'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Update assessment status
    $sql = "UPDATE tbl_mental_health_assessments 
            SET status = ?";
    
    $params = [$new_status];

    // Add remarks if provided
    if ($remarks) {
        $sql .= ", counselor_remarks = ?";
        $params[] = $remarks;
    }

    // Add reviewed timestamp if status is reviewed
    if ($new_status === 'reviewed') {
        $sql .= ", reviewed_at = NOW()";
    }

    $sql .= " WHERE assessment_id = ?";
    $params[] = $assessment_id;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Assessment not found or no changes made'
        ]);
        exit;
    }

    // Get student info for notification (if status is forwarded)
    if ($new_status === 'forwarded') {
        $stmt = $conn->prepare("
            SELECT 
                s.student_id,
                u.user_id as student_user_id,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                mha.assessment_type
            FROM tbl_mental_health_assessments mha
            JOIN tbl_students s ON mha.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            WHERE mha.assessment_id = ?
        ");
        $stmt->execute([$assessment_id]);
        $assessment_info = $stmt->fetch();

        // Send notification to student
        $notifSql = "INSERT INTO tbl_notifications (
                        user_id, 
                        title, 
                        message, 
                        type, 
                        related_to, 
                        related_id
                     ) VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmtNotif = $conn->prepare($notifSql);
        
        $notif_title = 'Assessment Forwarded';
        $notif_message = "Your {$assessment_info['assessment_type']} assessment has been forwarded to an external professional for further evaluation.";

        $stmtNotif->execute([
            $assessment_info['student_user_id'],
            $notif_title,
            $notif_message,
            'info',
            'assessment',
            $assessment_id
        ]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Assessment status updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update status: ' . $e->getMessage()
    ]);
}
?>