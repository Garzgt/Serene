<?php
/**
 * Create New Active Case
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
    if (empty($_POST['student_id']) || empty($_POST['counselor_id']) || 
        empty($_POST['case_number']) || empty($_POST['case_title']) || 
        empty($_POST['case_type']) || empty($_POST['severity'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    // Check if case number already exists
    $stmt = $conn->prepare("SELECT case_id FROM tbl_active_cases WHERE case_number = ?");
    $stmt->execute([$_POST['case_number']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Case number already exists'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Insert case
    $sql = "INSERT INTO tbl_active_cases (
                student_id, 
                counselor_id, 
                case_number,
                case_title,
                case_type, 
                case_description,
                severity,
                progress,
                intervention_plan,
                goals,
                status,
                next_session_date,
                last_update
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $_POST['student_id'],
        $_POST['counselor_id'],
        $_POST['case_number'],
        $_POST['case_title'],
        $_POST['case_type'],
        $_POST['case_description'] ?? null,
        $_POST['severity'],
        $_POST['progress'] ?? null,
        $_POST['intervention_plan'] ?? null,
        $_POST['goals'] ?? null,
        $_POST['status'] ?? 'Active',
        $_POST['next_session_date'] ?? null
    ]);

    $case_id = $conn->lastInsertId();

    // Create notification for counselor
    $stmt = $conn->prepare("SELECT user_id FROM tbl_counselors WHERE counselor_id = ?");
    $stmt->execute([$_POST['counselor_id']]);
    $counselor_user_id = $stmt->fetch()['user_id'];

    // Get student name for notification
    $stmt = $conn->prepare("
        SELECT CONCAT(u.first_name, ' ', u.last_name) as student_name 
        FROM tbl_students s 
        JOIN tbl_users u ON s.user_id = u.user_id 
        WHERE s.student_id = ?
    ");
    $stmt->execute([$_POST['student_id']]);
    $student_name = $stmt->fetch()['student_name'];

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
    
    $priority = ($_POST['severity'] === 'Critical' || $_POST['severity'] === 'High') ? 'urgent' : 'normal';
    
    $stmtNotif->execute([
        $counselor_user_id,
        'New Case Assigned',
        "You have been assigned a new {$_POST['case_type']} case for {$student_name}. Severity: {$_POST['severity']}",
        'info',
        'case',
        $case_id,
        $priority
    ]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Case created successfully',
        'case_id' => $case_id
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create case: ' . $e->getMessage()
    ]);
}
?>