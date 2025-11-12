<?php
/**
 * Add Session to Active Case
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
    if (empty($_POST['case_id']) || empty($_POST['session_date']) || 
        empty($_POST['session_type']) || empty($_POST['session_notes'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $case_id = $_POST['case_id'];

    $conn->beginTransaction();

    // Get the next session number
    $stmt = $conn->prepare("SELECT COALESCE(MAX(session_number), 0) + 1 as next_number 
                            FROM tbl_case_sessions WHERE case_id = ?");
    $stmt->execute([$case_id]);
    $session_number = $stmt->fetch()['next_number'];

    // Insert session
    $sql = "INSERT INTO tbl_case_sessions (
                case_id,
                session_number,
                session_date,
                session_time,
                duration_minutes,
                session_type,
                attendance_status,
                session_notes,
                student_mood,
                progress_rating,
                homework_assigned,
                next_session_plan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $case_id,
        $session_number,
        $_POST['session_date'],
        $_POST['session_time'] ?? null,
        $_POST['duration_minutes'] ?? null,
        $_POST['session_type'],
        $_POST['attendance_status'] ?? 'Present',
        $_POST['session_notes'],
        $_POST['student_mood'] ?? null,
        $_POST['progress_rating'] ?? null,
        $_POST['homework_assigned'] ?? null,
        $_POST['next_session_plan'] ?? null
    ]);

    // Update case sessions count and last update
    $stmt = $conn->prepare("UPDATE tbl_active_cases 
                            SET sessions_count = sessions_count + 1,
                                last_update = NOW()
                            WHERE case_id = ?");
    $stmt->execute([$case_id]);

    // Get student info for notification
    $stmt = $conn->prepare("
        SELECT 
            u.user_id as student_user_id,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            ac.case_title
        FROM tbl_active_cases ac
        JOIN tbl_students s ON ac.student_id = s.student_id
        JOIN tbl_users u ON s.user_id = u.user_id
        WHERE ac.case_id = ?
    ");
    $stmt->execute([$case_id]);
    $case_info = $stmt->fetch();

    // Send notification to student about new session
    if ($case_info) {
        $notifSql = "INSERT INTO tbl_notifications (
                        user_id, 
                        title, 
                        message, 
                        type, 
                        related_to, 
                        related_id
                     ) VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmtNotif = $conn->prepare($notifSql);
        $stmtNotif->execute([
            $case_info['student_user_id'],
            'New Session Added',
            "A new session has been recorded for your case: {$case_info['case_title']}",
            'info',
            'case',
            $case_id
        ]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Session added successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add session: ' . $e->getMessage()
    ]);
}
?>