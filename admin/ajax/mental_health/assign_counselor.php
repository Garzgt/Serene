<?php
/**
 * Assign Counselor to Mental Health Assessment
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
    if (empty($_POST['assessment_id']) || empty($_POST['counselor_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Assessment ID and Counselor ID are required'
        ]);
        exit;
    }

    $assessment_id = $_POST['assessment_id'];
    $counselor_id = $_POST['counselor_id'];
    $remarks = $_POST['remarks'] ?? null;
    $notify_counselor = isset($_POST['notify_counselor']) && $_POST['notify_counselor'] === 'on';

    $conn->beginTransaction();

    // Update assessment with counselor assignment
    $sql = "UPDATE tbl_mental_health_assessments 
            SET reviewed_by_counselor = ?,
                counselor_remarks = ?,
                status = 'reviewed'
            WHERE assessment_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$counselor_id, $remarks, $assessment_id]);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Assessment not found or no changes made'
        ]);
        exit;
    }

    // Get student info for notification
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            mha.assessment_type,
            mha.total_score,
            mha.severity_level
        FROM tbl_mental_health_assessments mha
        JOIN tbl_students s ON mha.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        WHERE mha.assessment_id = ?
    ");
    $stmt->execute([$assessment_id]);
    $assessment_info = $stmt->fetch();

    // Send notification to counselor if requested
    if ($notify_counselor) {
        // Get counselor user_id
        $stmt = $conn->prepare("SELECT user_id FROM tbl_counselors WHERE counselor_id = ?");
        $stmt->execute([$counselor_id]);
        $counselor_user_id = $stmt->fetch()['user_id'];

        $notifSql = "INSERT INTO tbl_notifications (
                        user_id, 
                        title, 
                        message, 
                        type, 
                        related_to, 
                        related_id,
                        priority
                     ) VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmtNotif = $conn->prepare($notifSql);
        
        $notif_title = 'Mental Health Assessment Assigned';
        $notif_message = "You have been assigned to review a {$assessment_info['assessment_type']} assessment for {$assessment_info['student_name']}. Severity: {$assessment_info['severity_level']} (Score: {$assessment_info['total_score']})";
        $priority = ($assessment_info['severity_level'] === 'Severe' || $assessment_info['severity_level'] === 'Moderately Severe') ? 'urgent' : 'high';

        $stmtNotif->execute([
            $counselor_user_id,
            $notif_title,
            $notif_message,
            'warning',
            'assessment',
            $assessment_id,
            $priority
        ]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Counselor assigned successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to assign counselor: ' . $e->getMessage()
    ]);
}
?>