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

try {
    $stmt = $conn->query("
        SELECT 
            mha.assessment_id,
            mha.assessment_type,
            mha.total_score,
            mha.severity_level,
            mha.submitted_at,
            u.first_name,
            u.last_name,
            s.student_number
        FROM tbl_mental_health_assessments mha
        INNER JOIN tbl_students s ON mha.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE mha.severity_level IN ('Severe', 'Moderately Severe')
        AND mha.status = 'pending'
        ORDER BY mha.submitted_at DESC
        LIMIT 10
    ");

    $data = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>