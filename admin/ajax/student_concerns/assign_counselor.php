<?php
/**
 * Assign Counselor to Student Concern
 * SERENE System - Admin
 * Updated with complete notification system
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
$counselor_notes = $_POST['counselor_notes'] ?? null;
$student_notes = $_POST['student_notes'] ?? null;
$notify_counselor = isset($_POST['notify_counselor']) && $_POST['notify_counselor'] === 'on';

    $conn->beginTransaction();

// Update concern with counselor assignment
$sql = "UPDATE tbl_student_concerns 
        SET assigned_counselor_id = ?,
            counselor_notes = ?,
            student_notes = ?,
            status = CASE 
                WHEN status = 'Pending' THEN 'In Progress' 
                ELSE status 
            END,
            updated_at = CURRENT_TIMESTAMP
        WHERE concern_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$counselor_id, $counselor_notes, $student_notes, $concern_id]);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Concern not found or no changes made'
        ]);
        exit;
    }

    // ============================================
    // GET COMPLETE INFORMATION FOR NOTIFICATIONS
    // ============================================
    
    // Get comprehensive concern, student, and counselor info
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            s.user_id as student_user_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            sc.concern_type,
            sc.concern_title,
            sc.description,
            sc.urgency,
            sc.preferred_response,
            sc.submitted_at,
            sc.status as concern_status,
            c.user_id as counselor_user_id,
            CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
            c.specialization,
            c.office_location,
            c.employee_number,
            uc.contact_number as counselor_contact
        FROM tbl_student_concerns sc
        JOIN tbl_students s ON sc.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        JOIN tbl_counselors c ON c.counselor_id = ?
        JOIN tbl_users uc ON c.user_id = uc.user_id
        WHERE sc.concern_id = ?
    ");
    $stmt->execute([$counselor_id, $concern_id]);
    $info = $stmt->fetch();

    if (!$info) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch concern information'
        ]);
        exit;
    }

    // ============================================
    // NOTIFICATION 1: NOTIFY ASSIGNED COUNSELOR
    // ============================================
    
    // Determine notification type and priority based on urgency
    $counselor_notif_type = 'info';
    $counselor_priority = 'normal';
    
    if ($info['urgency'] === 'Critical') {
        $counselor_notif_type = 'danger';
        $counselor_priority = 'urgent';
    } elseif ($info['urgency'] === 'High') {
        $counselor_notif_type = 'warning';
        $counselor_priority = 'high';
    } elseif ($info['urgency'] === 'Medium') {
        $counselor_notif_type = 'info';
        $counselor_priority = 'normal';
    } else {
        $counselor_notif_type = 'info';
        $counselor_priority = 'normal';
    }
    
    // Create counselor notification
    $counselorNotifSql = "INSERT INTO tbl_notifications (
                            user_id, 
                            title, 
                            message, 
                            type, 
                            related_to, 
                            related_id,
                            priority,
                            action_url,
                            created_at
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmtCounselorNotif = $conn->prepare($counselorNotifSql);
    
    // Add urgency indicator for critical cases
    $urgency_prefix = ($info['urgency'] === 'Critical') ? '🚨 ' : 
                     (($info['urgency'] === 'High') ? '⚠️ ' : '');
    
    $counselor_title = $urgency_prefix . 'New Student Concern Assigned';
    
    $counselor_message = "You have been assigned to address a {$info['concern_type']} concern from {$info['student_name']} ({$info['student_number']}) - {$info['course']} {$info['year_level']}-{$info['section']}. ";
    
    if ($info['concern_title']) {
        $counselor_message .= "Title: \"{$info['concern_title']}\". ";
    }
    
    $counselor_message .= "Urgency: {$info['urgency']}. ";
    $counselor_message .= "Preferred Response: {$info['preferred_response']}. ";
    
    if ($info['urgency'] === 'Critical') {
        $counselor_message .= "IMMEDIATE ATTENTION REQUIRED. ";
    } elseif ($info['urgency'] === 'High') {
        $counselor_message .= "Please prioritize this concern. ";
    }
    
  if ($counselor_notes) {
    $counselor_message .= "Private notes: " . substr($counselor_notes, 0, 100) . (strlen($counselor_notes) > 100 ? '...' : '');
}

    $stmtCounselorNotif->execute([
        $info['counselor_user_id'],
        $counselor_title,
        $counselor_message,
        $counselor_notif_type,
        'concern',
        $concern_id,
        $counselor_priority,
        '#student-concerns'
    ]);

    // ============================================
    // NOTIFICATION 2: NOTIFY STUDENT
    // ============================================
    
    $studentNotifSql = "INSERT INTO tbl_notifications (
                            user_id, 
                            title, 
                            message, 
                            type, 
                            related_to, 
                            related_id,
                            priority,
                            action_url,
                            created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmtStudentNotif = $conn->prepare($studentNotifSql);
    
    $student_title = 'Counselor Assigned to Your Concern';
    
    $student_message = "Good news! {$info['counselor_name']} has been assigned to address your {$info['concern_type']} concern. ";
    
    if ($info['specialization']) {
        $student_message .= "Counselor Specialization: {$info['specialization']}. ";
    }
    
    // Add response method based on student preference
    switch($info['preferred_response']) {
        case 'Face-to-face':
            if ($info['office_location']) {
                $student_message .= "You may visit the counselor at {$info['office_location']}. ";
            } else {
                $student_message .= "The counselor will arrange a face-to-face meeting with you. ";
            }
            break;
        case 'Call':
            if ($info['counselor_contact']) {
                $student_message .= "The counselor will contact you via phone call soon. ";
            }
            break;
        case 'Chat':
            $student_message .= "The counselor will reach out to you via chat/message. ";
            break;
        case 'Email':
            $student_message .= "The counselor will contact you via email. ";
            break;
        default:
            $student_message .= "The counselor will reach out to you soon. ";
    }
    
   $student_message .= "Your concern status has been updated to 'In Progress'. ";

if ($student_notes) {
    $student_message .= "Message from admin: \"" . $student_notes . "\" ";
}

$student_message .= "You can now book an appointment with your counselor to discuss your concern further.";

    $stmtStudentNotif->execute([
        $info['student_user_id'],
        $student_title,
        $student_message,
        'success',
        'concern',
        $concern_id,
        'high',
        '#my-submissions'
    ]);

    // ============================================
    // NOTIFICATION 3: NOTIFY ALL OTHER ADMINS
    // ============================================
    
    // Get current admin's name who made the assignment
    $stmt = $conn->prepare("
        SELECT CONCAT(first_name, ' ', last_name) as admin_name 
        FROM tbl_users 
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $current_admin = $stmt->fetch();
    
    // Get all other active admins (exclude current admin)
    $stmt = $conn->prepare("
        SELECT user_id 
        FROM tbl_users 
        WHERE role = 'admin' 
        AND status = 'active' 
        AND user_id != ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $other_admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Notify other admins about the assignment
    foreach ($other_admins as $admin_id) {
        $adminNotifSql = "INSERT INTO tbl_notifications (
                            user_id, 
                            title, 
                            message, 
                            type, 
                            related_to, 
                            related_id,
                            priority,
                            action_url,
                            created_at
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmtAdminNotif = $conn->prepare($adminNotifSql);
        
        $admin_title = 'Counselor Assigned to Student Concern';
        $admin_message = "{$current_admin['admin_name']} assigned {$info['counselor_name']} to handle ";
        $admin_message .= "{$info['student_name']}'s {$info['concern_type']} concern ";
        $admin_message .= "(Urgency: {$info['urgency']}).";
        
        if ($info['concern_title']) {
            $admin_message .= " Title: \"{$info['concern_title']}\".";
        }
        
        $admin_priority = ($info['urgency'] === 'Critical' || $info['urgency'] === 'High') ? 'high' : 'normal';
        $admin_type = ($info['urgency'] === 'Critical') ? 'warning' : 'info';
        
        $stmtAdminNotif->execute([
            $admin_id,
            $admin_title,
            $admin_message,
            $admin_type,
            'concern',
            $concern_id,
            $admin_priority,
            '#student-concerns'
        ]);
    }

    // ============================================
    // NOTIFICATION 4: NOTIFY OTHER COUNSELORS (If Critical)
    // ============================================
    
    if ($info['urgency'] === 'Critical') {
        // Get all other active counselors for awareness
        $stmt = $conn->prepare("
            SELECT c.user_id 
            FROM tbl_counselors c
            JOIN tbl_users u ON c.user_id = u.user_id
            WHERE u.status = 'active' 
            AND c.counselor_id != ?
        ");
        $stmt->execute([$counselor_id]);
        $other_counselors = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($other_counselors as $other_counselor_id) {
            $otherCounselorNotifSql = "INSERT INTO tbl_notifications (
                                user_id, 
                                title, 
                                message, 
                                type, 
                                related_to, 
                                related_id,
                                priority,
                                action_url,
                                created_at
                             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmtOtherCounselorNotif = $conn->prepare($otherCounselorNotifSql);
            
            $stmtOtherCounselorNotif->execute([
                $other_counselor_id,
                '🚨 Critical Concern Alert',
                "FYI: {$info['counselor_name']} is handling a CRITICAL {$info['concern_type']} concern from {$info['student_name']}. Please be available for support if needed.",
                'warning',
                'concern',
                $concern_id,
                'normal',
                '#student-concerns'
            ]);
        }
    }

    // ============================================
    // AUDIT LOG
    // ============================================
    
    $auditSql = "INSERT INTO tbl_audit_logs (
                    user_id, 
                    action, 
                    action_type, 
                    table_affected,
                    record_id,
                    new_values,
                    ip_address, 
                    user_agent,
                    created_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmtAudit = $conn->prepare($auditSql);
    
    $audit_details = json_encode([
        'concern_id' => $concern_id,
        'counselor_id' => $counselor_id,
        'counselor_name' => $info['counselor_name'],
        'student_name' => $info['student_name'],
        'concern_type' => $info['concern_type'],
        'urgency' => $info['urgency'],
        'status_change' => 'Pending → In Progress'
    ]);
    
    $stmtAudit->execute([
        $_SESSION['user_id'],
        "Assigned counselor to student concern",
        'update',
        'tbl_student_concerns',
        $concern_id,
        $audit_details,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);

    // ============================================
    // COMMIT TRANSACTION
    // ============================================
    
    $conn->commit();

    // Log the successful assignment
    error_log("Student Concern Assignment - Concern ID: {$concern_id}, Counselor: {$info['counselor_name']}, Student: {$info['student_name']}, Urgency: {$info['urgency']}");
    
    $total_notifications = 2 + count($other_admins); // counselor + student + other admins
    if ($info['urgency'] === 'Critical') {
        $total_notifications += count($other_counselors ?? []);
    }
    
    error_log("Notifications sent - Total: {$total_notifications}");

    echo json_encode([
        'success' => true,
        'message' => 'Counselor assigned successfully',
        'details' => [
            'counselor_notified' => true,
            'student_notified' => true,
            'admins_notified' => count($other_admins),
            'urgency' => $info['urgency'],
            'is_critical' => ($info['urgency'] === 'Critical'),
            'total_notifications' => $total_notifications
        ]
    ]);

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Student Concern Assignment Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to assign counselor: ' . $e->getMessage()
    ]);
}
?>