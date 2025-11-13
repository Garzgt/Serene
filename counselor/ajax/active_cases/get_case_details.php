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

$case_id = $_POST['case_id'] ?? 0;

if (empty($case_id)) {
    echo json_encode(['success' => false, 'message' => 'Case ID required']);
    exit;
}

try {
    // Get case details
    $stmt = $conn->prepare("
        SELECT 
            ac.*,
            u.first_name,
            u.last_name,
            u.email,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_active_cases ac
        INNER JOIN tbl_students s ON ac.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE ac.case_id = ?
    ");

    $stmt->execute([$case_id]);
    $data = $stmt->fetch();

    if ($data) {
        // Get session history
        $sessionStmt = $conn->prepare("
            SELECT * FROM tbl_case_sessions
            WHERE case_id = ?
            ORDER BY session_date DESC
        ");
        $sessionStmt->execute([$case_id]);
        $sessions = $sessionStmt->fetchAll();
        
        $data['sessions'] = $sessions;

        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Case not found'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>