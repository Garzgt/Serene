<?php
/**
 * Get Single Mental Health Assessment Details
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
    if (!isset($_GET['assessment_id'])) {
        echo json_encode(['success' => false, 'message' => 'Assessment ID required']);
        exit;
    }

    $assessment_id = $_GET['assessment_id'];

    // Get assessment details
    $sql = "SELECT 
                mha.*,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(mha.submitted_at, '%b %d, %Y at %h:%i %p') as submitted_at_formatted,
                DATE_FORMAT(mha.reviewed_at, '%b %d, %Y at %h:%i %p') as reviewed_at_formatted
            FROM tbl_mental_health_assessments mha
            JOIN tbl_students s ON mha.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            LEFT JOIN tbl_counselors c ON mha.reviewed_by_counselor = c.counselor_id
            LEFT JOIN tbl_users uc ON c.user_id = uc.user_id
            WHERE mha.assessment_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$assessment_id]);
    $assessment = $stmt->fetch();

    if (!$assessment) {
        echo json_encode(['success' => false, 'message' => 'Assessment not found']);
        exit;
    }

    // Format course display
    $assessment['course'] = $assessment['course'] . ' ' . $assessment['year_level'] . '-' . $assessment['section'];

    echo json_encode([
        'success' => true,
        'data' => $assessment
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>