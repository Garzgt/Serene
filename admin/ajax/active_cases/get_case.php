<?php
/**
 * Get Single Case Details with Sessions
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
    if (!isset($_GET['case_id'])) {
        echo json_encode(['success' => false, 'message' => 'Case ID required']);
        exit;
    }

    $case_id = $_GET['case_id'];

    // Get case details
    $sql = "SELECT 
                ac.*,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(ac.created_at, '%b %d, %Y at %h:%i %p') as created_at_formatted,
                DATE_FORMAT(ac.last_update, '%b %d, %Y at %h:%i %p') as last_update_formatted,
                DATE_FORMAT(ac.next_session_date, '%b %d, %Y') as next_session_date_formatted,
                DATE_FORMAT(ac.closed_at, '%b %d, %Y at %h:%i %p') as closed_at_formatted
            FROM tbl_active_cases ac
            JOIN tbl_students s ON ac.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            JOIN tbl_counselors c ON ac.counselor_id = c.counselor_id
            JOIN tbl_users uc ON c.user_id = uc.user_id
            WHERE ac.case_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$case_id]);
    $case = $stmt->fetch();

    if (!$case) {
        echo json_encode(['success' => false, 'message' => 'Case not found']);
        exit;
    }

    // Format course display
    $case['course'] = $case['course'] . ' ' . $case['year_level'] . '-' . $case['section'];

    // Get sessions for this case
    $sqlSessions = "SELECT 
                        cs.*,
                        DATE_FORMAT(cs.session_date, '%b %d, %Y') as session_date_formatted,
                        DATE_FORMAT(cs.session_time, '%h:%i %p') as session_time_formatted
                    FROM tbl_case_sessions cs
                    WHERE cs.case_id = ?
                    ORDER BY cs.session_number DESC";

    $stmtSessions = $conn->prepare($sqlSessions);
    $stmtSessions->execute([$case_id]);
    $sessions = $stmtSessions->fetchAll();

    $case['sessions'] = $sessions;

    echo json_encode([
        'success' => true,
        'data' => $case
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>