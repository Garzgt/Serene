<?php
/**
 * Create New Incident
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
    if (empty($_POST['student_id']) || empty($_POST['counselor_id']) || 
        empty($_POST['incident_type']) || empty($_POST['incident_category']) || 
        empty($_POST['incident_date']) || empty($_POST['description'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Get admin name for prepared_by
    $stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM tbl_users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $admin_name = $stmt->fetch()['name'];

    // Insert incident
    $sql = "INSERT INTO tbl_incidents (
                student_id, 
                counselor_id, 
                incident_type, 
                incident_category,
                description, 
                incident_date, 
                incident_time,
                incident_location,
                action_taken, 
                witnesses,
                remarks,
                prepared_by, 
                status,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $_POST['student_id'],
        $_POST['counselor_id'],
        $_POST['incident_type'],
        $_POST['incident_category'],
        $_POST['description'],
        $_POST['incident_date'],
        $_POST['incident_time'] ?? null,
        $_POST['incident_location'] ?? null,
        $_POST['action_taken'] ?? null,
        $_POST['witnesses'] ?? null,
        $_POST['remarks'] ?? null,
        $admin_name,
        $_POST['status'] ?? 'Submitted'
    ]);

    $incident_id = $conn->lastInsertId();

    // Insert persons involved (if any)
    $persons_involved_names = [];
    if (isset($_POST['person_name']) && is_array($_POST['person_name'])) {
        $sqlPerson = "INSERT INTO tbl_incident_persons_involved (
                        incident_id, 
                        person_type, 
                        person_name, 
                        year_section, 
                        role_in_incident
                      ) VALUES (?, ?, ?, ?, ?)";
        
        $stmtPerson = $conn->prepare($sqlPerson);

        foreach ($_POST['person_name'] as $index => $name) {
            if (!empty($name)) {
                $stmtPerson->execute([
                    $incident_id,
                    $_POST['person_type'][$index] ?? 'Other',
                    $name,
                    $_POST['person_year_section'][$index] ?? null,
                    $_POST['person_role'][$index] ?? 'Other'
                ]);
                $persons_involved_names[] = $name;
            }
        }
    }

    // ============================================
    // GET COMPLETE INFORMATION FOR NOTIFICATIONS
    // ============================================
    
    // Get student, counselor, and incident details
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            s.user_id as student_user_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            c.user_id as counselor_user_id,
            CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
            c.specialization,
            c.office_location,
            c.employee_number
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.user_id
        JOIN tbl_counselors c ON c.counselor_id = ?
        JOIN tbl_users uc ON c.user_id = uc.user_id
        WHERE s.student_id = ?
    ");
    $stmt->execute([$_POST['counselor_id'], $_POST['student_id']]);
    $info = $stmt->fetch();

    if (!$info) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch incident information'
        ]);
        exit;
    }

    // ============================================
    // NOTIFICATION 1: NOTIFY ASSIGNED COUNSELOR
    // ============================================
    
    // Determine notification type and priority based on incident category
    $counselor_notif_type = 'info';
    $counselor_priority = 'normal';
    
    if ($_POST['incident_category'] === 'Critical') {
        $counselor_notif_type = 'danger';
        $counselor_priority = 'urgent';
    } elseif ($_POST['incident_category'] === 'Major') {
        $counselor_notif_type = 'warning';
        $counselor_priority = 'high';
    } elseif ($_POST['incident_category'] === 'Moderate') {
        $counselor_notif_type = 'warning';
        $counselor_priority = 'normal';
    }
    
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
    $urgency_prefix = ($_POST['incident_category'] === 'Critical') ? '🚨 ' : 
                     (($_POST['incident_category'] === 'Major') ? '⚠️ ' : '');
    
    $counselor_title = $urgency_prefix . 'New Incident Report Assigned';
    
    $counselor_message = "You have been assigned to handle an incident involving {$info['student_name']} ({$info['student_number']}) from {$info['course']} {$info['year_level']}-{$info['section']}. ";
    $counselor_message .= "Type: {$_POST['incident_type']}. ";
    $counselor_message .= "Category: {$_POST['incident_category']}. ";
    $counselor_message .= "Date: " . date('F j, Y', strtotime($_POST['incident_date'])) . ". ";
    
    if ($_POST['incident_location']) {
        $counselor_message .= "Location: {$_POST['incident_location']}. ";
    }
    
    if ($_POST['incident_category'] === 'Critical') {
        $counselor_message .= "IMMEDIATE ATTENTION REQUIRED. ";
    } elseif ($_POST['incident_category'] === 'Major') {
        $counselor_message .= "Please prioritize this incident. ";
    }
    
    if (!empty($persons_involved_names)) {
        $counselor_message .= "Other persons involved: " . implode(', ', array_slice($persons_involved_names, 0, 3));
        if (count($persons_involved_names) > 3) {
            $counselor_message .= " and " . (count($persons_involved_names) - 3) . " others";
        }
        $counselor_message .= ". ";
    }
    
    $counselor_message .= "Created by: {$admin_name}.";

    $stmtCounselorNotif->execute([
        $info['counselor_user_id'],
        $counselor_title,
        $counselor_message,
        $counselor_notif_type,
        'incident',
        $incident_id,
        $counselor_priority,
        '#incident-reports'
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
    
    $student_title = 'Incident Report Filed';
    
    $student_message = "An incident report has been filed regarding an event on " . date('F j, Y', strtotime($_POST['incident_date'])) . ". ";
    $student_message .= "Type: {$_POST['incident_type']}. ";
    
    if ($_POST['action_taken']) {
        $student_message .= "Action taken: " . substr($_POST['action_taken'], 0, 100) . (strlen($_POST['action_taken']) > 100 ? '...' : '') . " ";
    }
    
    $student_message .= "{$info['counselor_name']} has been assigned to handle this matter. ";
    
    if ($info['office_location']) {
        $student_message .= "You may be contacted for follow-up or you can visit the counselor at {$info['office_location']}. ";
    } else {
        $student_message .= "You may be contacted for follow-up if needed. ";
    }
    
    $student_message .= "Please cooperate with any investigation or required procedures.";

    // Determine student notification type based on their role in incident
    $student_notif_type = 'info';
    $student_priority = 'high';
    
    // Check if student is victim (needs more support)
    $is_victim = false;
    if (isset($_POST['person_role']) && is_array($_POST['person_role'])) {
        foreach ($_POST['person_role'] as $role) {
            if ($role === 'Victim') {
                $is_victim = true;
                break;
            }
        }
    }
    
    if ($is_victim || $_POST['incident_category'] === 'Critical') {
        $student_notif_type = 'warning';
        $student_priority = 'urgent';
        $student_message = "Important: " . $student_message;
    }

    $stmtStudentNotif->execute([
        $info['student_user_id'],
        $student_title,
        $student_message,
        $student_notif_type,
        'incident',
        $incident_id,
        $student_priority,
        null // Students don't see incident details directly
    ]);

    // ============================================
    // NOTIFICATION 3: NOTIFY ALL OTHER ADMINS
    // ============================================
    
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
        
        $admin_urgency_prefix = ($_POST['incident_category'] === 'Critical') ? '🚨 ' : '';
        $admin_title = $admin_urgency_prefix . 'New Incident Report Created';
        
        $admin_message = "{$admin_name} created an incident report for {$info['student_name']} ({$info['student_number']}). ";
        $admin_message .= "Type: {$_POST['incident_type']}, Category: {$_POST['incident_category']}. ";
        $admin_message .= "Assigned to: {$info['counselor_name']}. ";
        $admin_message .= "Date: " . date('F j, Y', strtotime($_POST['incident_date'])) . ".";
        
        if (!empty($persons_involved_names)) {
            $admin_message .= " Persons involved: " . count($persons_involved_names) . ".";
        }
        
        $admin_priority = ($_POST['incident_category'] === 'Critical') ? 'urgent' : 
                         (($_POST['incident_category'] === 'Major') ? 'high' : 'normal');
        
        $admin_type = ($_POST['incident_category'] === 'Critical') ? 'danger' : 
                     (($_POST['incident_category'] === 'Major') ? 'warning' : 'info');
        
        $stmtAdminNotif->execute([
            $admin_id,
            $admin_title,
            $admin_message,
            $admin_type,
            'incident',
            $incident_id,
            $admin_priority,
            '#incidents'
        ]);
    }

    // ============================================
    // NOTIFICATION 4: NOTIFY OTHER PERSONS INVOLVED (If Students)
    // ============================================
    
    if (!empty($persons_involved_names)) {
        foreach ($_POST['person_name'] as $index => $person_name) {
            if (!empty($person_name) && !empty($_POST['person_type'][$index])) {
                // If person is a student, try to find and notify them
                if ($_POST['person_type'][$index] === 'Student') {
                    // Try to find student by name
                    $stmt = $conn->prepare("
                        SELECT u.user_id 
                        FROM tbl_users u
                        JOIN tbl_students s ON u.user_id = s.user_id
                        WHERE CONCAT(u.first_name, ' ', u.last_name) = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$person_name]);
                    $person_user = $stmt->fetch();
                    
                    if ($person_user) {
                        $personNotifSql = "INSERT INTO tbl_notifications (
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
                        
                        $stmtPersonNotif = $conn->prepare($personNotifSql);
                        
                        $person_role = $_POST['person_role'][$index] ?? 'Other';
                        $person_message = "You have been identified as a {$person_role} in an incident report dated " . date('F j, Y', strtotime($_POST['incident_date'])) . ". ";
                        $person_message .= "Incident type: {$_POST['incident_type']}. ";
                        $person_message .= "The guidance office may contact you for additional information. ";
                        $person_message .= "Please cooperate with any investigation procedures.";
                        
                        $stmtPersonNotif->execute([
                            $person_user['user_id'],
                            'Incident Report Notification',
                            $person_message,
                            'info',
                            'incident',
                            $incident_id,
                            'normal',
                            null
                        ]);
                    }
                }
            }
        }
    }

    // ============================================
    // NOTIFICATION 5: NOTIFY ALL COUNSELORS (If Critical)
    // ============================================
    
    if ($_POST['incident_category'] === 'Critical') {
        // Get all other active counselors for awareness
        $stmt = $conn->prepare("
            SELECT c.user_id 
            FROM tbl_counselors c
            JOIN tbl_users u ON c.user_id = u.user_id
            WHERE u.status = 'active' 
            AND c.counselor_id != ?
        ");
        $stmt->execute([$_POST['counselor_id']]);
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
                '🚨 Critical Incident Alert',
                "FYI: {$info['counselor_name']} is handling a CRITICAL {$_POST['incident_type']} incident involving {$info['student_name']}. Please be available for support if needed.",
                'warning',
                'incident',
                $incident_id,
                'high',
                '#incident-reports'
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
        'incident_id' => $incident_id,
        'student_name' => $info['student_name'],
        'counselor_name' => $info['counselor_name'],
        'incident_type' => $_POST['incident_type'],
        'incident_category' => $_POST['incident_category'],
        'incident_date' => $_POST['incident_date'],
        'persons_involved' => count($persons_involved_names)
    ]);
    
    $stmtAudit->execute([
        $_SESSION['user_id'],
        "Created incident report",
        'create',
        'tbl_incidents',
        $incident_id,
        $audit_details,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);

    // ============================================
    // COMMIT TRANSACTION
    // ============================================
    
    $conn->commit();

    // Calculate total notifications sent
    $total_notifications = 2 + count($other_admins); // counselor + student + other admins
    
    if ($_POST['incident_category'] === 'Critical' && isset($other_counselors)) {
        $total_notifications += count($other_counselors);
    }
    
    // Log the successful creation
    error_log("Incident Created - ID: {$incident_id}, Student: {$info['student_name']}, Type: {$_POST['incident_type']}, Category: {$_POST['incident_category']}");
    error_log("Notifications sent - Total: {$total_notifications}");

    echo json_encode([
        'success' => true,
        'message' => 'Incident created successfully',
        'incident_id' => $incident_id,
        'details' => [
            'counselor_notified' => true,
            'student_notified' => true,
            'admins_notified' => count($other_admins),
            'category' => $_POST['incident_category'],
            'is_critical' => ($_POST['incident_category'] === 'Critical'),
            'total_notifications' => $total_notifications,
            'persons_involved' => count($persons_involved_names)
        ]
    ]);

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Incident Creation Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create incident: ' . $e->getMessage()
    ]);
}
?>