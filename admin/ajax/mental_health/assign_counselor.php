<?php
/**
 * Assign Counselor to Mental Health Assessment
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
                status = 'reviewed',
                reviewed_at = NOW()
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

    // ============================================
    // GET COMPLETE INFORMATION FOR NOTIFICATIONS
    // ============================================
    
    // Get assessment, student, and counselor info
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            s.user_id as student_user_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            mha.assessment_type,
            mha.total_score,
            mha.severity_level,
            mha.submitted_at,
            c.user_id as counselor_user_id,
            CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
            c.specialization,
            c.office_location
        FROM tbl_mental_health_assessments mha
        JOIN tbl_students s ON mha.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        JOIN tbl_counselors c ON c.counselor_id = ?
        JOIN tbl_users uc ON c.user_id = uc.user_id
        WHERE mha.assessment_id = ?
    ");
    $stmt->execute([$counselor_id, $assessment_id]);
    $info = $stmt->fetch();

    if (!$info) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch assessment information'
        ]);
        exit;
    }

    // ============================================
    // NOTIFICATION 1: NOTIFY ASSIGNED COUNSELOR
    // ============================================
    
    // Determine notification type and priority based on severity
    $counselor_notif_type = 'warning';
    $counselor_priority = 'high';
    
    if ($info['severity_level'] === 'Severe') {
        $counselor_notif_type = 'danger';
        $counselor_priority = 'urgent';
    } elseif ($info['severity_level'] === 'Moderately Severe') {
        $counselor_notif_type = 'danger';
        $counselor_priority = 'urgent';
    } elseif ($info['severity_level'] === 'Moderate') {
        $counselor_notif_type = 'warning';
        $counselor_priority = 'high';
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
    $urgency_prefix = ($info['severity_level'] === 'Severe' || $info['severity_level'] === 'Moderately Severe') ? '🚨 ' : '';
    
    $counselor_title = $urgency_prefix . 'New Mental Health Case Assigned';
    $counselor_message = "You have been assigned to review a {$info['assessment_type']} assessment for {$info['student_name']} ({$info['student_number']}) from {$info['course']} {$info['year_level']}-{$info['section']}. ";
    $counselor_message .= "Severity: {$info['severity_level']} (Score: {$info['total_score']}/";
    $counselor_message .= ($info['assessment_type'] === 'PHQ-9' ? '27' : '21') . "). ";
    
    if ($info['severity_level'] === 'Severe' || $info['severity_level'] === 'Moderately Severe') {
        $counselor_message .= "IMMEDIATE ATTENTION REQUIRED.";
    } elseif ($remarks) {
        $counselor_message .= "Admin notes: " . substr($remarks, 0, 100) . (strlen($remarks) > 100 ? '...' : '');
    }

    $stmtCounselorNotif->execute([
        $info['counselor_user_id'],
        $counselor_title,
        $counselor_message,
        $counselor_notif_type,
        'assessment',
        $assessment_id,
        $counselor_priority,
        '#mental-health-reports'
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
    
    $student_title = 'Counselor Assigned to Your Assessment';
    $student_message = "Good news! {$info['counselor_name']} has been assigned to review your {$info['assessment_type']} assessment. ";
    
    if ($info['specialization']) {
        $student_message .= "Specialization: {$info['specialization']}. ";
    }
    
    if ($info['office_location']) {
        $student_message .= "You may visit at {$info['office_location']} if needed. ";
    }
    
    $student_message .= "The counselor will review your assessment and may contact you for follow-up if necessary.";

    $stmtStudentNotif->execute([
        $info['student_user_id'],
        $student_title,
        $student_message,
        'info',
        'assessment',
        $assessment_id,
        'high',
        '#my-assessments'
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
        
        $admin_title = 'Mental Health Case Assigned';
        $admin_message = "{$current_admin['admin_name']} assigned {$info['counselor_name']} to handle ";
        $admin_message .= "{$info['student_name']}'s {$info['assessment_type']} assessment ";
        $admin_message .= "({$info['severity_level']}, Score: {$info['total_score']}).";
        
        $admin_priority = ($info['severity_level'] === 'Severe' || $info['severity_level'] === 'Moderately Severe') ? 'high' : 'normal';
        
        $stmtAdminNotif->execute([
            $admin_id,
            $admin_title,
            $admin_message,
            'info',
            'assessment',
            $assessment_id,
            $admin_priority,
            '#mental-health'
        ]);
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
        'assessment_id' => $assessment_id,
        'counselor_id' => $counselor_id,
        'counselor_name' => $info['counselor_name'],
        'student_name' => $info['student_name'],
        'severity' => $info['severity_level'],
        'score' => $info['total_score']
    ]);
    
    $stmtAudit->execute([
        $_SESSION['user_id'],
        "Assigned counselor to mental health assessment",
        'update',
        'tbl_mental_health_assessments',
        $assessment_id,
        $audit_details,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);

    // ============================================
    // COMMIT TRANSACTION
    // ============================================
    
    $conn->commit();

    // Log the successful assignment
    error_log("Mental Health Assignment - Assessment ID: {$assessment_id}, Counselor: {$info['counselor_name']}, Student: {$info['student_name']}, Severity: {$info['severity_level']}");
    error_log("Notifications sent - Counselor: 1, Student: 1, Other Admins: " . count($other_admins));

    echo json_encode([
        'success' => true,
        'message' => 'Counselor assigned successfully',
        'details' => [
            'counselor_notified' => true,
            'student_notified' => true,
            'admins_notified' => count($other_admins),
            'severity_level' => $info['severity_level'],
            'is_critical' => ($info['severity_level'] === 'Severe' || $info['severity_level'] === 'Moderately Severe')
        ]
    ]);

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Mental Health Assignment Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to assign counselor: ' . $e->getMessage()
    ]);
}
?>