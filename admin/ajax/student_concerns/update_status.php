<?php
/**
 * Update Student Concern Status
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
    if (empty($_POST['concern_id']) || empty($_POST['status'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Concern ID and status are required'
        ]);
        exit;
    }

    $concern_id = $_POST['concern_id'];
    $new_status = $_POST['status'];
    $resolution_notes = $_POST['resolution_notes'] ?? null;
    $notify_student = isset($_POST['notify_student']) && $_POST['notify_student'] === 'on';

    // Validate status value
    $valid_statuses = ['Pending', 'In Progress', 'Resolved', 'Closed', 'Cancelled'];
    if (!in_array($new_status, $valid_statuses)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status value'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Update concern status
    $sql = "UPDATE tbl_student_concerns 
            SET status = ?";
    
    $params = [$new_status];

    // Add resolution notes if provided
    if ($resolution_notes) {
        $sql .= ", resolution_notes = ?";
        $params[] = $resolution_notes;
    }

    // Add resolved timestamp if status is resolved
    if ($new_status === 'Resolved') {
        $sql .= ", resolved_at = NOW()";
    }

    $sql .= " WHERE concern_id = ?";
    $params[] = $concern_id;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Concern not found or no changes made'
        ]);
        exit;
    }

    // Get student info for notification
    if ($notify_student) {
        $stmt = $conn->prepare("
            SELECT 
                u.user_id as student_user_id,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                sc.concern_type
            FROM tbl_student_concerns sc
            JOIN tbl_students s ON sc.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            WHERE sc.concern_id = ?
        ");
        $stmt->execute([$concern_id]);
        $concern_info = $stmt->fetch();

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
        
        $notif_title = 'Concern Status Updated';
        $notif_message = "Your {$concern_info['concern_type']} concern status has been updated to: {$new_status}";
        
        $notif_type = ($new_status === 'Resolved') ? 'success' : 'info';

        $stmtNotif->execute([
            $concern_info['student_user_id'],
            $notif_title,
            $notif_message,
            $notif_type,
            'concern',
            $concern_id
        ]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Concern status updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update status: ' . $e->getMessage()
    ]);
}
?>