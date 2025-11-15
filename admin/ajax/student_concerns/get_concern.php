<?php
/**
 * Get Single Student Concern Details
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
    if (!isset($_GET['concern_id'])) {
        echo json_encode(['success' => false, 'message' => 'Concern ID required']);
        exit;
    }

    $concern_id = $_GET['concern_id'];

    // Get concern details
    $sql = "SELECT 
            sc.*,
            sc.student_notes,
            sc.counselor_notes,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                u.contact_number,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(sc.submitted_at, '%b %d, %Y at %h:%i %p') as submitted_at_formatted,
                DATE_FORMAT(sc.resolved_at, '%b %d, %Y at %h:%i %p') as resolved_at_formatted
            FROM tbl_student_concerns sc
            JOIN tbl_students s ON sc.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            LEFT JOIN tbl_counselors c ON sc.assigned_counselor_id = c.counselor_id
            LEFT JOIN tbl_users uc ON c.user_id = uc.user_id
            WHERE sc.concern_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$concern_id]);
    $concern = $stmt->fetch();

    if (!$concern) {
        echo json_encode(['success' => false, 'message' => 'Concern not found']);
        exit;
    }

    // Format course display
    $concern['course'] = $concern['course'] . ' ' . $concern['year_level'] . '-' . $concern['section'];

    echo json_encode([
        'success' => true,
        'data' => $concern
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>