<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

// Get form data
$case_id = $_POST['case_id'] ?? 0;
$session_date = $_POST['session_date'] ?? '';
$session_type = $_POST['session_type'] ?? '';
$session_notes = $_POST['session_notes'] ?? '';
$student_mood = $_POST['student_mood'] ?? '';
$progress_rating = $_POST['progress_rating'] ?? null;

if (empty($case_id) || empty($session_date) || empty($session_notes)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $conn->beginTransaction();

    // Get current session count
    $stmt = $conn->prepare("SELECT sessions_count FROM tbl_active_cases WHERE case_id = ?");
    $stmt->execute([$case_id]);
    $current_count = $stmt->fetchColumn();
    $new_session_number = $current_count + 1;

    // Insert new session
    $stmt = $conn->prepare("
        INSERT INTO tbl_case_sessions (
            case_id,
            session_number,
            session_date,
            session_type,
            session_notes,
            student_mood,
            progress_rating,
            attendance_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Present')
    ");
    
    $stmt->execute([
        $case_id,
        $new_session_number,
        $session_date,
        $session_type,
        $session_notes,
        $student_mood,
        $progress_rating
    ]);

    // Update case session count and last update
    $stmt = $conn->prepare("
        UPDATE tbl_active_cases 
        SET sessions_count = sessions_count + 1,
            last_update = NOW()
        WHERE case_id = ?
    ");
    $stmt->execute([$case_id]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Session added successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>