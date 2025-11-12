<?php
/**
 * Assign Counselor to Student Concern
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
    if (empty($_POST['concern_id']) || empty($_POST['counselor_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Concern ID and Counselor ID are required'
        ]);
        exit;
    }

    $concern_id = $_POST['concern_id'];
    $counselor_id = $_POST['counselor_id'];
    $notes = $_POST['notes'] ?? null;
    $notify_counselor = isset($_POST['notify_counselor']) && $_POST['notify_counselor'] === 'on';

    $conn->beginTransaction();

    // Update concern with counselor assignment
    $sql = "UPDATE tbl_student_concerns 
            SET assigned_counselor_id = ?,
                counselor_notes = ?,
                status = CASE 
                    WHEN status = 'Pending' THEN 'In Progress' 
                    ELSE status 
                END
            WHERE concern_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$counselor_id, $notes, $concern_id]);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Concern not found or no changes made'
        ]);
        exit;
    }

    // Get concern info for notification
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            sc.concern_type,
            sc.urgency,
            u2.user_id as student_user_id
        FROM tbl_student_concerns sc
        JOIN tbl_students s ON sc.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        JOIN tbl_users u2 ON s.user_id = u2.user_id
        WHERE sc.concern_id = ?
    ");
    $stmt->execute([$concern_id]);
    $concern_info = $stmt->fetch();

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
        
        $notif_title = 'Student Concern Assigned';
        $notif_message = "You have been assigned to address a {$concern_info['concern_type']} concern from {$concern_info['student_name']}. Urgency: {$concern_info['urgency']}";
        $priority = ($concern_info['urgency'] === 'High' || $concern_info['urgency'] === 'Critical') ? 'urgent' : 'normal';

        $stmtNotif->execute([
            $counselor_user_id,
            $notif_title,
            $notif_message,
            'info',
            'concern',
            $concern_id,
            $priority
        ]);

        // Also notify student that counselor has been assigned
        $stmtNotif->execute([
            $concern_info['student_user_id'],
            'Counselor Assigned to Your Concern',
            "A counselor has been assigned to address your {$concern_info['concern_type']} concern. They will reach out to you soon.",
            'success',
            'concern',
            $concern_id,
            'normal'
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