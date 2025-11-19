<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// ============================================
// SECURITY CHECK
// ============================================
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

// ============================================
// GET INPUT DATA
// ============================================
$case_id = $_POST['case_id'] ?? 0;
$status = $_POST['status'] ?? '';
$closure_reason = $_POST['closure_reason'] ?? '';

// ============================================
// VALIDATE INPUT
// ============================================
if (empty($case_id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Get counselor information
$counselor_id = $_SESSION['counselor_id'] ?? 0;
$counselor_name = ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '');

try {
    // ============================================
    // GET CASE DETAILS (for notifications)
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            ac.case_number,
            ac.case_title,
            ac.student_id,
            s.user_id as student_user_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_active_cases ac
        JOIN tbl_students s ON ac.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        WHERE ac.case_id = ?
    ");
    $stmt->execute([$case_id]);
    $case_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case_info) {
        echo json_encode(['success' => false, 'message' => 'Case not found']);
        exit;
    }

    // ============================================
    // UPDATE CASE STATUS
    // ============================================
    
    // ✅ For "Resolved" status
    if ($status === 'Resolved') {
        $update_sql = "
            UPDATE tbl_active_cases 
            SET status = 'Resolved',
                closed_at = NOW(),
                closure_reason = ?,
                last_update = NOW()
            WHERE case_id = ?
        ";
        $params = [$closure_reason, $case_id];
    }
    // ✅ For "Closed" status
    elseif ($status === 'Closed') {
        $update_sql = "
            UPDATE tbl_active_cases 
            SET status = 'Closed',
                closed_at = NOW(),
                closure_reason = ?,
                last_update = NOW()
            WHERE case_id = ?
        ";
        $params = [$closure_reason, $case_id];
    }
    // For other statuses (Active, On-hold, etc.)
    else {
        $update_sql = "
            UPDATE tbl_active_cases 
            SET status = ?,
                last_update = NOW()
            WHERE case_id = ?
        ";
        $params = [$status, $case_id];
    }

    $stmt = $conn->prepare($update_sql);
    $stmt->execute($params);

    // ============================================
    // SEND NOTIFICATIONS
    // ============================================
    
    // ✅ FOR "RESOLVED" STATUS - Notify BOTH Admin & Student
    if ($status === 'Resolved') {
        
        // NOTIFICATION TO ADMIN
        $admin_stmt = $conn->prepare("
            SELECT user_id FROM tbl_users WHERE role = 'admin' AND status = 'active'
        ");
        $admin_stmt->execute();
        $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($admins as $admin) {
            $admin_message = "Case #{$case_info['case_number']}: \"{$case_info['case_title']}\" has been marked as Resolved by Counselor {$counselor_name}. Student: {$case_info['student_name']}";
            
            $notify_stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $notify_stmt->execute([
                $admin['user_id'],
                'Case Resolved',
                $admin_message,
                'success',
                'case',
                $case_id,
                'normal'
            ]);
        }

        // NOTIFICATION TO STUDENT
        $student_message = "Good news! Your case \"{$case_info['case_title']}\" has been resolved by Counselor {$counselor_name}. Thank you for your cooperation.";
        
        $student_notify_stmt = $conn->prepare("
            INSERT INTO tbl_notifications 
            (user_id, title, message, type, related_to, related_id, priority, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $student_notify_stmt->execute([
            $case_info['student_user_id'],
            'Your Case Has Been Resolved',
            $student_message,
            'success',
            'case',
            $case_id,
            'high'
        ]);
    }
    
    // ✅ FOR "CLOSED" STATUS - Notify ONLY Admin (NO student notification)
    elseif ($status === 'Closed') {
        
        // NOTIFICATION TO ADMIN ONLY
        $admin_stmt = $conn->prepare("
            SELECT user_id FROM tbl_users WHERE role = 'admin' AND status = 'active'
        ");
        $admin_stmt->execute();
        $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($admins as $admin) {
            $admin_message = "Case #{$case_info['case_number']}: \"{$case_info['case_title']}\" has been closed by Counselor {$counselor_name}. Reason: {$closure_reason}. Student: {$case_info['student_name']}";
            
            $notify_stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $notify_stmt->execute([
                $admin['user_id'],
                'Case Closed',
                $admin_message,
                'warning',
                'case',
                $case_id,
                'normal'
            ]);
        }
        
        // ❌ NO NOTIFICATION TO STUDENT FOR CLOSED STATUS
    }

    // ============================================
    // RETURN SUCCESS
    // ============================================
    echo json_encode([
        'success' => true,
        'message' => 'Case status updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>